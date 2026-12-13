<?php

namespace App\Services;

use App\Events\CompraRealizada;
use App\Exceptions\CantidadInvalidaException;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\ProductoSinStockException;
use App\Exceptions\StockInsuficienteException;
use App\Exceptions\TotalExcedidoException;
use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompraService
{
    public const TOTAL_MAXIMO = 999999.99;

    public function comprar(Producto $producto, string $comprador, int $cantidad, string $direccion): void
    {
        $datos = ['producto' => $producto->getKey(), 'comprador' => $comprador, 'cantidad' => $cantidad];

        if (trim($comprador) === '') {
            Log::channel('tienda')->warning('Compra rechazada: comprador vacío', $datos);

            throw new DatoObligatorioException('comprador');
        }

        if ($cantidad <= 0) {
            Log::channel('tienda')->warning('Compra rechazada: cantidad inválida', $datos);

            throw new CantidadInvalidaException;
        }

        if (trim($direccion) === '') {
            Log::channel('tienda')->warning('Compra rechazada: dirección vacía', $datos);

            throw new DatoObligatorioException('dirección');
        }

        [$compra, $productoComprado] = DB::transaction(function () use ($producto, $comprador, $cantidad, $direccion, $datos): array {
            $productoBloqueado = Producto::query()->lockForUpdate()->findOrFail($producto->getKey());

            if ($productoBloqueado->stock <= 0) {
                Log::channel('tienda')->warning('Compra rechazada: producto sin stock', $datos);

                throw new ProductoSinStockException;
            }

            if ($cantidad > $productoBloqueado->stock) {
                Log::channel('tienda')->warning('Compra rechazada: stock insuficiente', $datos + ['stock_disponible' => $productoBloqueado->stock]);

                throw new StockInsuficienteException($productoBloqueado->stock);
            }

            $total = $productoBloqueado->precio * $cantidad;

            if ($total > self::TOTAL_MAXIMO) {
                Log::channel('tienda')->warning('Compra rechazada: total excedido', $datos + ['total' => $total]);

                throw new TotalExcedidoException(self::TOTAL_MAXIMO);
            }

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

            return [$compra, $productoBloqueado];
        });

        // Logged after the commit so a rolled back purchase is never reported as done.
        Log::channel('tienda')->info('Compra realizada', $datos + [
            'compra' => $compra->id,
            'total' => $compra->total,
            'stock_restante' => $productoComprado->stock,
        ]);

        try {
            CompraRealizada::dispatch($productoComprado->id, $cantidad, $productoComprado->stock);
        } catch (BroadcastException $e) {
            Log::warning('No se pudo notificar la compra en tiempo real', ['compra' => $compra->id, 'error' => $e->getMessage()]);
        }
    }
}
