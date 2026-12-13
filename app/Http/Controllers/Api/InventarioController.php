<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TiendaException;
use App\Http\Controllers\Controller;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Services\InventarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    public function reponer(Request $request, Producto $producto, InventarioService $inventario): JsonResponse
    {
        $datos = $this->validarAjuste($request);

        try {
            $movimiento = $inventario->reponer($producto, auth('api')->user(), (int) $datos['cantidad'], trim($datos['motivo']));
        } catch (TiendaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->respuestaDeAjuste($movimiento, $producto);
    }

    public function retirar(Request $request, Producto $producto, InventarioService $inventario): JsonResponse
    {
        $datos = $this->validarAjuste($request);

        try {
            $movimiento = $inventario->retirar($producto, auth('api')->user(), (int) $datos['cantidad'], trim($datos['motivo']));
        } catch (TiendaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->respuestaDeAjuste($movimiento, $producto);
    }

    private function validarAjuste(Request $request): array
    {
        return $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'motivo' => ['required', 'string', 'max:255'],
        ], [
            'cantidad.*' => 'La cantidad debe ser un número entero entre 1 y 2147483647.',
            'motivo.required' => 'El motivo es obligatorio.',
            'motivo.string' => 'El motivo debe ser un texto.',
            'motivo.max' => 'El motivo no puede superar los 255 caracteres.',
        ]);
    }

    private function respuestaDeAjuste(MovimientoStock $movimiento, Producto $producto): JsonResponse
    {
        return response()->json([
            'message' => 'Stock actualizado.',
            'movimiento' => [
                'id' => $movimiento->id,
                'producto_id' => $producto->id,
                'producto' => $producto->nombre,
                'tipo' => $movimiento->tipo->value,
                'cantidad' => $movimiento->cantidad,
                'motivo' => $movimiento->motivo,
            ],
            'stock' => $movimiento->stock_resultante,
        ], 201);
    }
}
