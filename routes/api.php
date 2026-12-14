<?php

use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\MovimientoController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\VentaController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/productos/{producto}', [ProductoController::class, 'show']);

Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/productos', [ProductoController::class, 'store'])->middleware('can:registrar-productos');
    Route::post('/productos/{producto}/reposiciones', [InventarioController::class, 'reponer'])->middleware('can:ajustar-stock');
    Route::post('/productos/{producto}/retiros', [InventarioController::class, 'retirar'])->middleware('can:ajustar-stock');
    Route::get('/movimientos', [MovimientoController::class, 'index'])->middleware('can:consultar-inventario');
    Route::get('/movimientos/exportar', [MovimientoController::class, 'exportar'])->middleware('can:consultar-inventario');
    Route::get('/ventas/resumen', [VentaController::class, 'resumen'])->middleware('can:ver-ventas');
    Route::get('/mis-compras', [CompraController::class, 'index'])->middleware('can:comprar');
    Route::get('/compras/{compra}', [CompraController::class, 'show'])->middleware('can:view,compra');
    Route::post('/productos/{producto}/compras', [CompraController::class, 'store'])->middleware('can:comprar');
    Route::post('/pedidos', [PedidoController::class, 'store'])->middleware('can:comprar');
});
