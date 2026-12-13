<?php

namespace App\Services;

use App\Enums\Rol;
use App\Mail\AlertaStockBajo;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AlertaStockService
{
    public const UMBRAL = 3;

    public function revisar(Producto $producto, int $stockAnterior, int $stockNuevo): void
    {
        // Only the crossing alerts; later sales below the threshold would otherwise flood the warehouse inbox.
        if ($stockAnterior <= self::UMBRAL || $stockNuevo > self::UMBRAL) {
            return;
        }

        Log::channel('tienda')->warning('Stock bajo', ['producto' => $producto->id, 'stock' => $stockNuevo]);

        try {
            User::query()->where('rol', Rol::Bodeguero)->each(function (User $bodeguero) use ($producto, $stockNuevo): void {
                Mail::to($bodeguero)->queue(new AlertaStockBajo($producto, $stockNuevo));
            });
        } catch (Throwable $e) {
            Log::error('No se pudo poner en cola la alerta de stock bajo', ['producto' => $producto->id, 'error' => $e->getMessage()]);
        }
    }
}
