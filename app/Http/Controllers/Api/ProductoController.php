<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TiendaException;
use App\Http\Controllers\Controller;
use App\Models\Producto;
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
            'imagenes' => ['sometimes', 'array', 'max:'.ProductoService::MAXIMO_IMAGENES],
            'imagenes.*' => ['required', 'string', 'max:2048', 'url:http,https'],
        ], [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.string' => 'El nombre del producto debe ser un texto.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.string' => 'La descripción debe ser un texto.',
            'precio.*' => 'El precio debe estar entre $0.01 y $999999.99, con un máximo de dos decimales.',
            'stock.*' => 'El stock debe ser un número entero entre 0 y 2147483647.',
            'imagenes.array' => 'Las imágenes deben enviarse como una lista de URLs.',
            'imagenes.max' => 'Un producto admite como máximo '.ProductoService::MAXIMO_IMAGENES.' imágenes.',
            'imagenes.*.max' => 'Cada URL de imagen puede tener como máximo 2048 caracteres.',
            'imagenes.*' => 'Cada imagen debe ser una URL que empiece con http:// o https://.',
        ]);

        try {
            $producto = $servicio->crear(trim($datos['nombre']), trim($datos['descripcion']), (float) $datos['precio'], (int) $datos['stock'], array_map('trim', $datos['imagenes'] ?? []));
        } catch (TiendaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Producto registrado.', 'producto' => $this->datosDe($producto)], 201);
    }

    public function show(Producto $producto, ProductoService $servicio): JsonResponse
    {
        return response()->json(['producto' => $this->datosDe($servicio->detalle($producto))]);
    }

    private function datosDe(Producto $producto): array
    {
        return [
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'descripcion' => $producto->descripcion,
            'precio' => number_format((float) $producto->precio, 2, '.', ''),
            'stock' => $producto->stock,
            'imagenes' => $producto->imagenes->pluck('url'),
        ];
    }
}
