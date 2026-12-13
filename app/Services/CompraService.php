<?php

namespace App\Services;

use App\Events\CompraRealizada;
use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompraService
{
    public function comprar(Producto $producto, string $comprador, int $cantidad, string $direccion): void
    {
        if (trim($comprador) === '') {
            throw new RuntimeException('El nombre del comprador no puede estar vacío');
        }

        if ($cantidad <= 0) {
            throw new RuntimeException('La cantidad debe ser mayor que cero');
        }

        if (trim($direccion) === '') {
            throw new RuntimeException('La dirección no puede estar vacía');
        }

        $productoComprado = DB::transaction(function () use ($producto, $comprador, $cantidad, $direccion): Producto {
            $productoBloqueado = Producto::query()->lockForUpdate()->findOrFail($producto->getKey());

            if ($productoBloqueado->stock <= 0) {
                throw new RuntimeException('El producto no tiene stock disponible');
            }

            if ($cantidad > $productoBloqueado->stock) {
                throw new RuntimeException('No hay suficiente stock');
            }

            $total = $productoBloqueado->precio * $cantidad;

            $compra = new Compra;
            $compra->producto_id = $productoBloqueado->id;
            $compra->nombre_producto = $productoBloqueado->nombre;
            $compra->comprador = trim($comprador);
            $compra->cantidad = $cantidad;
            $compra->precio_unitario = $productoBloqueado->precio;
            $compra->total = $total;
            $compra->direccion = trim($direccion);
            $compra->save();

            $productoBloqueado->stock = $productoBloqueado->stock - $cantidad;
            $productoBloqueado->save();

            return $productoBloqueado;
        });

        CompraRealizada::dispatch($productoComprado->id, $cantidad, $productoComprado->stock);
    }
}
