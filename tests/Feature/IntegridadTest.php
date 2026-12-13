<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Models\Producto;
use App\Services\CompraService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class IntegridadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
    }

    public function test_a_product_with_purchases_cannot_be_deleted(): void
    {
        $producto = $this->crearProducto(5);
        app(CompraService::class)->comprar($producto, 'Ana', 1, 'Calle Principal 123');

        $this->expectException(QueryException::class);

        $producto->delete();
    }

    private function crearProducto(int $stock): Producto
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 100;
        $producto->stock = $stock;
        $producto->save();

        return $producto;
    }
}
