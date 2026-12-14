<?php

namespace App\Services;

use App\Enums\TipoMovimiento;
use App\Events\CompraRealizada;
use App\Exceptions\CantidadInvalidaException;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\LineaRechazadaException;
use App\Exceptions\ProductoSinStockException;
use App\Exceptions\StockInsuficienteException;
use App\Exceptions\TiendaException;
use App\Exceptions\TotalExcedidoException;
use App\Mail\ComprobanteCompra;
use App\Mail\ComprobantePedido;
use App\Models\Compra;
use App\Models\MovimientoStock;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CompraService
{
    public const TOTAL_MAXIMO = 999999.99;

    public function __construct(private AlertaStockService $alertas) {}

    public function historialDe(User $usuario): Collection
    {
        return Compra::query()->with('pedido')->where('user_id', $usuario->getKey())->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    public function comprar(Producto $producto, User $comprador, int $cantidad, string $direccion): Compra
    {
        $datos = ['producto' => $producto->getKey(), 'usuario' => $comprador->getKey(), 'cantidad' => $cantidad];

        $this->validarCantidad($cantidad, $datos);

        if (trim($direccion) === '') {
            Log::channel('tienda')->warning('Compra rechazada: dirección vacía', $datos);

            throw new DatoObligatorioException('dirección');
        }

        $compra = DB::transaction(function () use ($producto, $comprador, $cantidad, $direccion, $datos): Compra {
            $productoBloqueado = Producto::query()->lockForUpdate()->findOrFail($producto->getKey());

            return $this->registrarLinea($productoBloqueado, $comprador, $cantidad, $direccion, $datos);
        });
        $productoComprado = $compra->producto;

        // Logged after the commit so a rolled back purchase is never reported as done.
        Log::channel('tienda')->info('Compra realizada', $datos + [
            'compra' => $compra->id,
            'total' => $compra->total,
            'stock_restante' => $productoComprado->stock,
        ]);

        $this->alertas->revisar($productoComprado, $productoComprado->stock + $cantidad, $productoComprado->stock);

        try {
            Mail::to($comprador)->queue(new ComprobanteCompra($compra));
        } catch (Throwable $e) {
            // The purchase is already committed; a missing receipt must not turn it into an error for the buyer.
            Log::error('No se pudo poner en cola el comprobante de compra', ['compra' => $compra->id, 'error' => $e->getMessage()]);
        }

        try {
            CompraRealizada::dispatch($productoComprado->id, $cantidad, $productoComprado->stock);
        } catch (BroadcastException $e) {
            Log::warning('No se pudo notificar la compra en tiempo real', ['compra' => $compra->id, 'error' => $e->getMessage()]);
        }

        return $compra;
    }

    public function confirmarPedido(User $comprador, array $lineas, string $direccion): Pedido
    {
        if ($lineas === []) {
            throw new DatoObligatorioException('productos');
        }

        if (trim($direccion) === '') {
            throw new DatoObligatorioException('dirección');
        }

        $pedido = DB::transaction(function () use ($comprador, $lineas, $direccion): Pedido {
            User::query()->lock('for no key update')->findOrFail($comprador->getKey());
            // Locking in id order means two carts with the same products always wait for each other instead of deadlocking.
            $productos = Producto::query()->whereKey(array_keys($lineas))->orderBy('id')->lockForUpdate()->get();

            if ($productos->count() !== count($lineas)) {
                throw (new ModelNotFoundException)->setModel(Producto::class, array_values(array_diff(array_keys($lineas), $productos->modelKeys())));
            }

            $pedido = new Pedido;
            $pedido->user_id = $comprador->getKey();
            $pedido->numero = Pedido::query()->whereBelongsTo($comprador, 'usuario')->max('numero') + 1;
            $pedido->direccion = trim($direccion);
            $pedido->save();

            $compras = $productos->map(function (Producto $productoBloqueado) use ($comprador, $lineas, $direccion, $pedido): Compra {
                $cantidad = $lineas[$productoBloqueado->id];
                $datos = ['producto' => $productoBloqueado->id, 'usuario' => $comprador->getKey(), 'cantidad' => $cantidad];

                try {
                    $this->validarCantidad($cantidad, $datos);

                    return $this->registrarLinea($productoBloqueado, $comprador, $cantidad, $direccion, $datos, $pedido);
                } catch (TiendaException $e) {
                    throw new LineaRechazadaException($productoBloqueado, $e);
                }
            });

            return $pedido->setRelation('lineas', $compras->values());
        });

        Log::channel('tienda')->info('Pedido realizado', [
            'pedido' => $pedido->id,
            'usuario' => $comprador->getKey(),
            'lineas' => $pedido->lineas->count(),
            'unidades' => $pedido->lineas->sum('cantidad'),
            'total' => $pedido->total(),
        ]);

        try {
            Mail::to($comprador)->queue(new ComprobantePedido($pedido));
        } catch (Throwable $e) {
            // The order is already committed; a missing receipt must not turn it into an error for the buyer.
            Log::error('No se pudo poner en cola el comprobante del pedido', ['pedido' => $pedido->id, 'error' => $e->getMessage()]);
        }

        foreach ($pedido->lineas as $linea) {
            $producto = $linea->producto;
            $this->alertas->revisar($producto, $producto->stock + $linea->cantidad, $producto->stock);

            try {
                CompraRealizada::dispatch($producto->id, $linea->cantidad, $producto->stock);
            } catch (BroadcastException $e) {
                Log::warning('No se pudo notificar la compra en tiempo real', ['compra' => $linea->id, 'error' => $e->getMessage()]);
            }
        }

        return $pedido;
    }

    // Every line goes through these rules, whether it is bought alone or inside an order.
    private function validarCantidad(int $cantidad, array $datos): void
    {
        if ($cantidad <= 0) {
            Log::channel('tienda')->warning('Compra rechazada: cantidad inválida', $datos);

            throw new CantidadInvalidaException;
        }
    }

    // The caller must have locked the product row inside the open transaction.
    private function registrarLinea(Producto $productoBloqueado, User $comprador, int $cantidad, string $direccion, array $datos, ?Pedido $pedido = null): Compra
    {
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
        $compra->user_id = $comprador->getKey();
        $compra->pedido_id = $pedido?->getKey();
        $compra->nombre_producto = $productoBloqueado->nombre;
        $compra->comprador = $comprador->name;
        $compra->cantidad = $cantidad;
        $compra->precio_unitario = $productoBloqueado->precio;
        $compra->total = $total;
        $compra->direccion = trim($direccion);
        $compra->save();

        $productoBloqueado->stock = $productoBloqueado->stock - $cantidad;
        $productoBloqueado->save();

        $movimiento = new MovimientoStock;
        $movimiento->producto_id = $productoBloqueado->id;
        $movimiento->user_id = $comprador->getKey();
        $movimiento->compra_id = $compra->id;
        $movimiento->tipo = TipoMovimiento::Venta;
        $movimiento->cantidad = $cantidad;
        $movimiento->stock_resultante = $productoBloqueado->stock;
        $movimiento->motivo = 'Compra #'.$compra->id;
        $movimiento->save();

        return $compra->setRelation('producto', $productoBloqueado);
    }
}
