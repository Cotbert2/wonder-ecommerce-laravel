<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoStock;
use App\Services\HistorialInventarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MovimientoController extends Controller
{
    public function index(Request $request, HistorialInventarioService $historial): JsonResponse
    {
        $movimientos = $historial->consultar($this->validarFiltros($request));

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
            'limite' => HistorialInventarioService::LIMITE,
        ]);
    }

    public function exportar(Request $request, HistorialInventarioService $historial): StreamedResponse
    {
        $filtros = $this->validarFiltros($request);
        $archivo = 'movimientos-stock-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($historial, $filtros): void {
            $salida = fopen('php://output', 'w');
            $historial->exportar($filtros, $salida);
            fclose($salida);
        }, $archivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
