<?php

namespace App\Services;

use App\Events\CompraRealizada;
use App\Exceptions\CantidadInvalidaException;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\ProductoSinStockException;
use App\Exceptions\StockInsuficienteException;
use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class CompraService
{
    public function comprar(Producto $producto, string $comprador, int $cantidad, string $direccion): void
    {
        if (trim($comprador) === '') {
            throw new DatoObligatorioException('comprador');
        }

        if ($cantidad <= 0) {
            throw new CantidadInvalidaException;
        }

        if (trim($direccion) === '') {
            throw new DatoObligatorioException('dirección');
        }

        $productoComprado = DB::transaction(function () use ($producto, $comprador, $cantidad, $direccion): Producto {
            $productoBloqueado = Producto::query()->lockForUpdate()->findOrFail($producto->getKey());

            if ($productoBloqueado->stock <= 0) {
                throw new ProductoSinStockException;
            }

            if ($cantidad > $productoBloqueado->stock) {
                throw new StockInsuficienteException($productoBloqueado->stock);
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
