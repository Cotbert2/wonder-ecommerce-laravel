<?php

namespace App\Services;

use App\Events\ProductoCreado;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\DemasiadasImagenesException;
use App\Exceptions\PrecioInvalidoException;
use App\Exceptions\StockInvalidoException;
use App\Models\ImagenProducto;
use App\Models\Producto;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductoService
{
    public const MAXIMO_IMAGENES = 8;

    public function catalogo(): Collection
    {
        return Producto::query()->with('imagenes')->orderBy('id')->get();
    }

    public function detalle(Producto $producto): Producto
    {
        return $producto->load('imagenes');
    }

    public function crear(string $nombre, string $descripcion, float $precio, int $stock, array $imagenes = []): Producto
    {
        $datos = ['nombre' => $nombre, 'precio' => $precio, 'stock' => $stock];

        if (trim($nombre) === '') {
            Log::channel('tienda')->warning('Producto rechazado: nombre vacío', $datos);

            throw new DatoObligatorioException('nombre');
        }

        if (trim($descripcion) === '') {
            Log::channel('tienda')->warning('Producto rechazado: descripción vacía', $datos);

            throw new DatoObligatorioException('descripción');
        }

        if ($precio <= 0) {
            Log::channel('tienda')->warning('Producto rechazado: precio inválido', $datos);

            throw new PrecioInvalidoException;
        }

        if ($stock < 0) {
            Log::channel('tienda')->warning('Producto rechazado: stock negativo', $datos);

            throw new StockInvalidoException;
        }

        if (count($imagenes) > self::MAXIMO_IMAGENES) {
            Log::channel('tienda')->warning('Producto rechazado: demasiadas imágenes', $datos + ['imagenes' => count($imagenes)]);

            throw new DemasiadasImagenesException(self::MAXIMO_IMAGENES);
        }

        // The product and its images are saved together, so a failed image never leaves a product without its gallery.
        $producto = DB::transaction(function () use ($nombre, $descripcion, $precio, $stock, $imagenes): Producto {
            $producto = new Producto;
            $producto->nombre = $nombre;
            $producto->descripcion = $descripcion;
            $producto->precio = $precio;
            $producto->stock = $stock;
            $producto->save();

            foreach (array_values($imagenes) as $orden => $url) {
                $imagen = new ImagenProducto;
                $imagen->producto_id = $producto->id;
                $imagen->url = $url;
                $imagen->orden = $orden;
                $imagen->save();
            }

            return $producto;
        });

        Log::channel('tienda')->info('Producto registrado', ['producto' => $producto->id] + $datos + ['imagenes' => count($imagenes)]);

        try {
            ProductoCreado::dispatch($producto->id, $producto->nombre);
        } catch (BroadcastException $e) {
            Log::warning('No se pudo notificar el producto en tiempo real', ['producto' => $producto->id, 'error' => $e->getMessage()]);
        }

        return $producto->load('imagenes');
    }
}
