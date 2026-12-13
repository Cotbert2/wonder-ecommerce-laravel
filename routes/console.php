<?php

use App\Models\Producto;
use App\Services\CompraService;
use App\Services\ProductoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('productos:crear {nombre} {descripcion} {precio} {stock}', function (ProductoService $servicio, string $nombre, string $descripcion, float $precio, int $stock) {
    $servicio->crear($nombre, $descripcion, $precio, $stock);
    $this->info('Producto registrado');
});

Artisan::command('comprar {producto} {comprador} {cantidad} {direccion}', function (CompraService $servicio, int $producto, string $comprador, int $cantidad, string $direccion) {
    $servicio->comprar(Producto::findOrFail($producto), $comprador, $cantidad, $direccion);
    $this->info('Compra registrada');
});
