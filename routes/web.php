<?php

use App\Http\Controllers\TiendaController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $nodo = gethostname();

    try {
        $version = DB::scalar('select version()');
        $estadoDb = 'Funcionando... '.$version;
    } catch (Throwable $e) {
        Log::error('La base de datos no responde', ['error' => $e->getMessage()]);
        $estadoDb = 'Caído';
    }

    return "Servidor web (app): Funcionando en nodo: $nodo <br><br>Base de datos (db): $estadoDb";
});

Route::get('/tienda', [TiendaController::class, 'index']);
