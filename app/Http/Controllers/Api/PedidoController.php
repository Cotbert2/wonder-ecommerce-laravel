<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\LineaRechazadaException;
use App\Exceptions\ProductoSinStockException;
use App\Exceptions\StockInsuficienteException;
use App\Exceptions\TiendaException;
use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Services\CompraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    public function store(Request $request, CompraService $servicio): JsonResponse
    {
        $datos = $request->validate([
            'direccion' => ['required', 'string', 'max:255'],
            'productos' => ['required', 'array', 'min:1', 'max:20'],
            'productos.*.id' => ['required', 'integer', 'distinct', 'exists:productos,id'],
            'productos.*.cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'direccion.required' => 'La dirección es obligatoria.',
            'direccion.string' => 'La dirección debe ser un texto.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
            'productos.required' => 'El carrito está vacío.',
            'productos.array' => 'El carrito está vacío.',
            'productos.min' => 'El carrito está vacío.',
            'productos.max' => 'Un pedido admite como máximo 20 productos distintos.',
            'productos.*.id.distinct' => 'Un producto aparece dos veces en el carrito.',
            'productos.*.id.exists' => 'Uno de los productos del carrito ya no existe.',
            'productos.*.id' => 'Cada producto del carrito debe indicar su número.',
            'productos.*.cantidad' => 'La cantidad debe ser un número entero entre 1 y 2147483647.',
        ]);

        $lineas = [];

        foreach ($datos['productos'] as $linea) {
            $lineas[(int) $linea['id']] = (int) $linea['cantidad'];
        }

        try {
            $pedido = $servicio->confirmarPedido(auth('api')->user(), $lineas, trim($datos['direccion']));
        } catch (TiendaException $e) {
            $respuesta = ['message' => $e->getMessage()];
            if ($e instanceof LineaRechazadaException && ($e->getPrevious() instanceof ProductoSinStockException || $e->getPrevious() instanceof StockInsuficienteException)) {
                $respuesta['stock'] = (object) [$e->producto->id => $e->producto->stock];
            }

            return response()->json($respuesta, 422);
        }

        return response()->json([
            'message' => 'Pedido registrado.',
            'pedido' => [
                'id' => $pedido->numero,
                'fecha' => $pedido->created_at->format('Y-m-d H:i'),
                'direccion' => $pedido->direccion,
                'total' => $pedido->total(),
                'lineas' => $pedido->lineas->map(fn (Compra $linea) => [
                    'compra' => $linea->id,
                    'producto_id' => $linea->producto_id,
                    'producto' => $linea->nombre_producto,
                    'cantidad' => $linea->cantidad,
                    'precio_unitario' => $linea->precio_unitario,
                    'total' => $linea->total,
                ]),
            ],
            'stock' => $pedido->lineas->mapWithKeys(fn (Compra $linea) => [$linea->producto_id => $linea->producto->stock]),
        ], 201);
    }
}
