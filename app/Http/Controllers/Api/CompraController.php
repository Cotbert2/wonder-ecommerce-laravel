<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TiendaException;
use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\Producto;
use App\Services\CompraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    public function index(CompraService $servicio): JsonResponse
    {
        $compras = $servicio->historialDe(auth('api')->user());

        return response()->json(['compras' => $compras->map(fn (Compra $compra) => $this->datosDe($compra))]);
    }

    public function show(Compra $compra): JsonResponse
    {
        return response()->json($this->datosDe($compra));
    }

    public function store(Request $request, Producto $producto, CompraService $servicio): JsonResponse
    {
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'direccion' => ['required', 'string', 'max:255'],
        ], [
            'cantidad.*' => 'La cantidad debe ser un número entero entre 1 y 2147483647.',
            'direccion.required' => 'La dirección es obligatoria.',
            'direccion.string' => 'La dirección debe ser un texto.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
        ]);

        try {
            $compra = $servicio->comprar($producto, auth('api')->user(), (int) $datos['cantidad'], trim($datos['direccion']));
        } catch (TiendaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Compra registrada.',
            'compra' => $this->datosDe($compra),
            'stock' => $producto->refresh()->stock,
        ], 201);
    }

    private function datosDe(Compra $compra): array
    {
        return [
            'id' => $compra->id,
            'pedido' => $compra->pedido?->numero,
            'fecha' => $compra->created_at->format('Y-m-d H:i'),
            'producto_id' => $compra->producto_id,
            'producto' => $compra->nombre_producto,
            'cantidad' => $compra->cantidad,
            'precio_unitario' => $compra->precio_unitario,
            'total' => $compra->total,
            'direccion' => $compra->direccion,
        ];
    }
}
