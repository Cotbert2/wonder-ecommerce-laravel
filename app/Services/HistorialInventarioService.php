<?php

namespace App\Services;

use App\Models\MovimientoStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class HistorialInventarioService
{
    public const LIMITE = 500;

    public function consultar(array $filtros): Collection
    {
        return MovimientoStock::query()
            ->with(['producto', 'usuario'])
            ->filtrar($filtros)
            ->limit(self::LIMITE)
            ->get();
    }

    public function exportar(array $filtros, $salida): int
    {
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

        Log::channel('tienda')->info('Historial de inventario exportado', $filtros + ['filas' => $filas]);

        return $filas;
    }

    private function celdaSegura(string $valor): string
    {
        // A cell starting with these characters is run as a formula by spreadsheet programs.
        return preg_match('/^[=+\-@\t\r]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
