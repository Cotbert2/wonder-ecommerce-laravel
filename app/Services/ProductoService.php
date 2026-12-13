<?php

namespace App\Services;

use App\Events\ProductoCreado;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\PrecioInvalidoException;
use App\Exceptions\StockInvalidoException;
use App\Models\Producto;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ProductoService
{
    public function catalogo(): Collection
    {
        return Producto::query()->orderBy('id')->get();
    }

    public function crear(string $nombre, string $descripcion, float $precio, int $stock): Producto
    {
        $datos = ['nombre' => $nombre, 'precio' => $precio, 'stock' => $stock];

        if (trim($nombre) === '') {
            Log::channel('tienda')->warning('Producto rechazado: nombre vacío', $datos);

            throw new DatoObligatorioException('nombre');
        }

        if (trim($descripcion) === '') {
            Log::channel('tienda')->warning('Producto rechazado: descripción vacía', $datos);

            throw new DatoObligatorioException('descripción');
        }

        if ($precio <= 0) {
            Log::channel('tienda')->warning('Producto rechazado: precio inválido', $datos);

            throw new PrecioInvalidoException;
        }

        if ($stock < 0) {
            Log::channel('tienda')->warning('Producto rechazado: stock negativo', $datos);

            throw new StockInvalidoException;
        }

        $producto = new Producto;
        $producto->nombre = $nombre;
        $producto->descripcion = $descripcion;
        $producto->precio = $precio;
        $producto->stock = $stock;
        $producto->save();

        Log::channel('tienda')->info('Producto registrado', ['producto' => $producto->id] + $datos);

        try {
            ProductoCreado::dispatch($producto->id, $producto->nombre);
        } catch (BroadcastException $e) {
            Log::warning('No se pudo notificar el producto en tiempo real', ['producto' => $producto->id, 'error' => $e->getMessage()]);
        }

        return $producto;
    }
}
