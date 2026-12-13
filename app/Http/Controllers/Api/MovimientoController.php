<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MovimientoController extends Controller
{
    public const LIMITE = 500;

    public function index(Request $request): JsonResponse
    {
        $movimientos = MovimientoStock::query()
            ->with(['producto', 'usuario'])
            ->filtrar($this->validarFiltros($request))
            ->limit(self::LIMITE)
            ->get();

        return response()->json([
            'movimientos' => $movimientos->map(fn (MovimientoStock $movimiento) => [
                'id' => $movimiento->id,
                'fecha' => $movimiento->created_at->format('Y-m-d H:i'),
                'producto' => $movimiento->producto->nombre,
                'tipo' => $movimiento->tipo->value,
                'tipo_etiqueta' => $movimiento->tipo->etiqueta(),
                'cantidad' => $movimiento->cantidad,
                'stock_resultante' => $movimiento->stock_resultante,
                'motivo' => $movimiento->motivo,
                'responsable' => $movimiento->usuario->name,
            ]),
            'limite' => self::LIMITE,
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $this->validarFiltros($request);
        $archivo = 'movimientos-stock-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filtros): void {
            $salida = fopen('php://output', 'w');
            // The BOM tells Excel the file is UTF-8, otherwise accents come out garbled.
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Fecha', 'Producto', 'Tipo', 'Cantidad', 'Stock resultante', 'Motivo', 'Responsable'], ',', '"', '');
            $filas = 0;

            MovimientoStock::query()->with(['producto', 'usuario'])->filtrar($filtros)->lazy(500)->each(function (MovimientoStock $movimiento) use ($salida, &$filas): void {
                fputcsv($salida, [
                    $movimiento->created_at->format('Y-m-d H:i:s'),
                    $this->celdaSegura($movimiento->producto->nombre),
                    $movimiento->tipo->etiqueta(),
                    $movimiento->cantidad,
                    $movimiento->stock_resultante,
                    $this->celdaSegura($movimiento->motivo),
                    $this->celdaSegura($movimiento->usuario->name),
                ], ',', '"', '');
                $filas++;
            });

            fclose($salida);
            Log::channel('tienda')->info('Historial de inventario exportado', $filtros + ['filas' => $filas]);
        }, $archivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function celdaSegura(string $valor): string
    {
        // A cell starting with these characters is run as a formula by spreadsheet programs.
        return preg_match('/^[=+\-@\t\r]/', $valor) === 1 ? "'".$valor : $valor;
    }

    protected function validarFiltros(Request $request): array
    {
        return $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'orden' => ['nullable', 'in:recientes,antiguos'],
        ], [
            'desde.date_format' => 'La fecha inicial debe tener el formato AAAA-MM-DD.',
            'hasta.date_format' => 'La fecha final debe tener el formato AAAA-MM-DD.',
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
            'producto_id.*' => 'El producto seleccionado no existe.',
            'orden.in' => 'El orden debe ser recientes o antiguos.',
        ]);
    }
}
