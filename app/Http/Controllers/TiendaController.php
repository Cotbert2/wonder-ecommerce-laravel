<?php

namespace App\Http\Controllers;

use App\Exceptions\TiendaException;
use App\Models\Compra;
use App\Models\Producto;
use App\Services\CompraService;
use App\Services\ProductoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function index(): View
    {
        return view('tienda.index', [
            'productos' => Producto::orderBy('id')->get(),
            'compras' => Compra::orderBy('id')->get(),
        ]);
    }

    public function crearProducto(Request $request, ProductoService $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ], [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'descripcion.required' => 'La descripción es obligatoria.',
            'precio.*' => 'El precio debe estar entre $0.01 y $999999.99, con un máximo de dos decimales.',
            'stock.*' => 'El stock debe ser un número entero entre 0 y 2147483647.',
        ]);

        $nombre = trim($datos['nombre']);
        $descripcion = trim($datos['descripcion']);
        $precio = (float) $datos['precio'];
        $stock = (int) $datos['stock'];

        try {
            $servicio->crear($nombre, $descripcion, $precio, $stock);
        } catch (TiendaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back();
    }

    public function comprar(Request $request, Producto $producto, CompraService $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'comprador' => ['required', 'string', 'max:255'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'direccion' => ['required', 'string', 'max:255'],
        ], [
            'comprador.required' => 'El nombre del comprador es obligatorio.',
            'comprador.max' => 'El nombre del comprador no puede superar los 255 caracteres.',
            'cantidad.*' => 'La cantidad debe ser un número entero entre 1 y 2147483647.',
            'direccion.required' => 'La dirección es obligatoria.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
        ]);

        $comprador = trim($datos['comprador']);
        $cantidad = (int) $datos['cantidad'];
        $direccion = trim($datos['direccion']);

        try {
            $servicio->comprar($producto, $comprador, $cantidad, $direccion);
        } catch (TiendaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back();
    }
}
