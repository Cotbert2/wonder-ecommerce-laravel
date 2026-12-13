<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TiendaException;
use App\Http\Controllers\Controller;
use App\Services\ProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function store(Request $request, ProductoService $servicio): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ], [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.string' => 'El nombre del producto debe ser un texto.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.string' => 'La descripción debe ser un texto.',
            'precio.*' => 'El precio debe estar entre $0.01 y $999999.99, con un máximo de dos decimales.',
            'stock.*' => 'El stock debe ser un número entero entre 0 y 2147483647.',
        ]);

        try {
            $producto = $servicio->crear(trim($datos['nombre']), trim($datos['descripcion']), (float) $datos['precio'], (int) $datos['stock']);
        } catch (TiendaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Producto registrado.',
            'producto' => [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'descripcion' => $producto->descripcion,
                'precio' => number_format((float) $producto->precio, 2, '.', ''),
                'stock' => $producto->stock,
            ],
        ], 201);
    }
}
