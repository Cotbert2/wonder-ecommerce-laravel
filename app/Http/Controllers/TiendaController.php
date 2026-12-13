<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function index(): View
    {
        return view('tienda.index', [
            'productos' => Producto::orderBy('id')->get(),
        ]);
    }
}
