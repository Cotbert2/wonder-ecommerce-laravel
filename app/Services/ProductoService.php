<?php

namespace App\Services;

use App\Events\ProductoCreado;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\PrecioInvalidoException;
use App\Exceptions\StockInvalidoException;
use App\Models\Producto;

class ProductoService
{
    public function crear(string $nombre, string $descripcion, float $precio, int $stock): void
    {
        if (trim($nombre) === '') {
            throw new DatoObligatorioException('nombre');
        }

        if (trim($descripcion) === '') {
            throw new DatoObligatorioException('descripción');
        }

        if ($precio <= 0) {
            throw new PrecioInvalidoException;
        }

        if ($stock < 0) {
            throw new StockInvalidoException;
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
