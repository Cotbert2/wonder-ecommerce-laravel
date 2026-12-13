<?php

namespace App\Services;

use App\Events\ProductoCreado;
use App\Models\Producto;
use RuntimeException;

class ProductoService
{
    public function crear(string $nombre, string $descripcion, float $precio, int $stock): void
    {
        if (trim($nombre) === '') {
            throw new RuntimeException('El nombre no puede estar vacío');
        }

        if (trim($descripcion) === '') {
            throw new RuntimeException('La descripción no puede estar vacía');
        }

        if ($precio <= 0) {
            throw new RuntimeException('El precio debe ser mayor que cero');
        }

        if ($stock < 0) {
            throw new RuntimeException('El stock no puede ser negativo');
        }

        $producto = new Producto;
        $producto->nombre = $nombre;
        $producto->descripcion = $descripcion;
        $producto->precio = $precio;
        $producto->stock = $stock;
        $producto->save();

        ProductoCreado::dispatch($producto->id, $producto->nombre);
    }
}
