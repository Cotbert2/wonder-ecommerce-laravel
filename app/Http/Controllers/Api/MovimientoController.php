<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
