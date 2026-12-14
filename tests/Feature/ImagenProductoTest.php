<?php

namespace Tests\Feature;

use App\Models\ImagenProducto;
use App\Models\Producto;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImagenProductoTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_lists_its_images_by_position(): void
    {
        $producto = $this->crearProducto();
        $this->crearImagen($producto, 'https://ejemplo.test/lateral.jpg', 1);
        $this->crearImagen($producto, 'https://ejemplo.test/frente.jpg', 0);

        $this->assertSame(
            ['https://ejemplo.test/frente.jpg', 'https://ejemplo.test/lateral.jpg'],
            $producto->imagenes()->pluck('url')->all(),
        );
        $this->assertTrue($producto->imagenes()->first()->producto->is($producto));
    }

    public function test_two_images_of_a_product_cannot_share_a_position(): void
    {
        $producto = $this->crearProducto();
        $this->crearImagen($producto, 'https://ejemplo.test/frente.jpg', 0);

        $this->expectException(QueryException::class);

        $this->crearImagen($producto, 'https://ejemplo.test/otra.jpg', 0);
    }

    public function test_deleting_a_product_deletes_its_images(): void
    {
        $producto = $this->crearProducto();
        $this->crearImagen($producto, 'https://ejemplo.test/frente.jpg', 0);

        $producto->delete();

        $this->assertDatabaseCount('imagenes_producto', 0);
    }

    private function crearProducto(): Producto
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 100;
        $producto->stock = 5;
        $producto->save();

        return $producto;
    }

    private function crearImagen(Producto $producto, string $url, int $orden): void
    {
        $imagen = new ImagenProducto;
        $imagen->producto_id = $producto->id;
        $imagen->url = $url;
        $imagen->orden = $orden;
        $imagen->save();
    }
}
