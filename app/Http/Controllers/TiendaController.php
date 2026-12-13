<?php

namespace App\Http\Controllers;

use App\Services\AlertaStockService;
use App\Services\ProductoService;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function index(ProductoService $productos): View
    {
        return view('tienda.index', [
            'productos' => $productos->catalogo(),
            'umbralStock' => AlertaStockService::UMBRAL,
        ]);
    }
}
