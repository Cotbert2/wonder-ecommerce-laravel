<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Exceptions\TotalExcedidoException;
use App\Models\Compra;
use App\Models\Producto;
use App\Models\User;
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
        app(CompraService::class)->comprar($producto, User::factory()->create(), 1, 'Calle Principal 123');

        $this->expectException(QueryException::class);

        $producto->delete();
    }

    public function test_a_purchase_belongs_to_its_product_and_buyer(): void
    {
        $usuario = User::factory()->create();
        $producto = $this->crearProducto(5);
        $compra = new Compra;
        $compra->producto_id = $producto->id;
        $compra->user_id = $usuario->id;
        $compra->nombre_producto = $producto->nombre;
        $compra->comprador = $usuario->name;
        $compra->cantidad = 1;
        $compra->precio_unitario = 100;
        $compra->total = 100;
        $compra->save();

        $this->assertTrue($compra->producto->is($producto));
        $this->assertTrue($compra->usuario->is($usuario));
    }

    public function test_a_purchase_whose_total_exceeds_the_maximum_is_rejected_without_changes(): void
    {
        $producto = $this->crearProducto(3, 600000);

        try {
            app(CompraService::class)->comprar($producto, User::factory()->create(), 2, 'Calle Principal 123');
            $this->fail('Una compra de $1,200,000.00 debe rechazarse.');
        } catch (TotalExcedidoException $e) {
            $this->assertSame('El total de la compra no puede superar $999,999.99', $e->getMessage());
        }

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);
    }

    private function crearProducto(int $stock, float $precio = 100): Producto
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = $precio;
        $producto->stock = $stock;
        $producto->save();

        return $producto;
    }
}
