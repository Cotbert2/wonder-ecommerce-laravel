<?php

namespace App\Services;

use App\Enums\TipoMovimiento;
use App\Events\StockAjustado;
use App\Exceptions\CantidadInvalidaException;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\RetiroExcedeStockException;
use App\Exceptions\StockMaximoExcedidoException;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventarioService
{
    public const STOCK_MAXIMO = 2147483647;

    public function __construct(private AlertaStockService $alertas) {}

    public function reponer(Producto $producto, User $responsable, int $cantidad, string $motivo): MovimientoStock
    {
        return $this->ajustar($producto, $responsable, TipoMovimiento::Reposicion, $cantidad, $motivo);
    }

    public function retirar(Producto $producto, User $responsable, int $cantidad, string $motivo): MovimientoStock
    {
        return $this->ajustar($producto, $responsable, TipoMovimiento::Retiro, $cantidad, $motivo);
    }

    private function ajustar(Producto $producto, User $responsable, TipoMovimiento $tipo, int $cantidad, string $motivo): MovimientoStock
    {
        $datos = ['producto' => $producto->getKey(), 'tipo' => $tipo->value, 'cantidad' => $cantidad];

        if ($cantidad <= 0) {
            Log::channel('tienda')->warning('Ajuste de stock rechazado: cantidad inválida', $datos);

            throw new CantidadInvalidaException;
        }

        if (trim($motivo) === '') {
            Log::channel('tienda')->warning('Ajuste de stock rechazado: motivo vacío', $datos);

            throw new DatoObligatorioException('motivo');
        }

        // The row lock makes concurrent adjustments wait, so none of them overwrites the stock another one just saved.
        $movimiento = DB::transaction(function () use ($producto, $responsable, $tipo, $cantidad, $motivo, $datos): MovimientoStock {
            $productoBloqueado = Producto::query()->lockForUpdate()->findOrFail($producto->getKey());

            if ($tipo === TipoMovimiento::Retiro && $cantidad > $productoBloqueado->stock) {
                Log::channel('tienda')->warning('Ajuste de stock rechazado: retiro mayor al stock', $datos + ['stock_disponible' => $productoBloqueado->stock]);

                throw new RetiroExcedeStockException($productoBloqueado->stock);
            }

            if ($tipo === TipoMovimiento::Reposicion && $productoBloqueado->stock + $cantidad > self::STOCK_MAXIMO) {
                Log::channel('tienda')->warning('Ajuste de stock rechazado: stock máximo excedido', $datos + ['stock_disponible' => $productoBloqueado->stock]);

                throw new StockMaximoExcedidoException(self::STOCK_MAXIMO);
            }

            $productoBloqueado->stock = $tipo === TipoMovimiento::Reposicion
                ? $productoBloqueado->stock + $cantidad
                : $productoBloqueado->stock - $cantidad;
            $productoBloqueado->save();

            $movimiento = new MovimientoStock;
            $movimiento->producto_id = $productoBloqueado->id;
            $movimiento->user_id = $responsable->getKey();
            $movimiento->tipo = $tipo;
            $movimiento->cantidad = $cantidad;
            $movimiento->stock_resultante = $productoBloqueado->stock;
            $movimiento->motivo = trim($motivo);
            $movimiento->save();

            return $movimiento;
        });

        Log::channel('tienda')->info($tipo === TipoMovimiento::Reposicion ? 'Stock repuesto' : 'Stock retirado', $datos + [
            'movimiento' => $movimiento->id,
            'stock_resultante' => $movimiento->stock_resultante,
        ]);

        if ($tipo === TipoMovimiento::Retiro) {
            $this->alertas->revisar($producto, $movimiento->stock_resultante + $cantidad, $movimiento->stock_resultante);
        }

        try {
            StockAjustado::dispatch($movimiento->producto_id, $movimiento->stock_resultante);
        } catch (BroadcastException $e) {
            Log::warning('No se pudo notificar el ajuste de stock en tiempo real', ['movimiento' => $movimiento->id, 'error' => $e->getMessage()]);
        }

        return $movimiento;
    }
}
