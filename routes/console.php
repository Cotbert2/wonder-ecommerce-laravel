<?php

use App\Exceptions\TiendaException;
use App\Models\Producto;
use App\Services\CompraService;
use App\Services\ProductoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('productos:crear {nombre} {descripcion} {precio} {stock}', function (ProductoService $servicio, string $nombre, string $descripcion, float $precio, int $stock) {
    try {
        $servicio->crear($nombre, $descripcion, $precio, $stock);
    } catch (TiendaException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info('Producto registrado');
});

Artisan::command('comprar {producto} {comprador} {cantidad} {direccion}', function (CompraService $servicio, int $producto, string $comprador, int $cantidad, string $direccion) {
    try {
        $servicio->comprar(Producto::findOrFail($producto), $comprador, $cantidad, $direccion);
    } catch (TiendaException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info('Compra registrada');
});
