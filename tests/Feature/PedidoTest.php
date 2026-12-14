<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidoTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_order_groups_its_purchases_and_belongs_to_its_buyer(): void
    {
        $cliente = User::factory()->create();
        $pedido = $this->crearPedido($cliente);
        $mouse = $this->crearCompra($cliente, 'Mouse', $pedido);
        $this->crearCompra($cliente, 'Teclado', $pedido);

        $this->assertSame(['Mouse', 'Teclado'], $pedido->lineas()->pluck('nombre_producto')->all());
        $this->assertTrue($pedido->usuario->is($cliente));
        $this->assertTrue($mouse->pedido->is($pedido));
    }

    public function test_an_order_with_purchases_cannot_be_deleted(): void
    {
        $cliente = User::factory()->create();
        $pedido = $this->crearPedido($cliente);
        $this->crearCompra($cliente, 'Mouse', $pedido);

        $this->expectException(QueryException::class);

        $pedido->delete();
    }

    public function test_a_single_purchase_does_not_need_an_order(): void
    {
        $compra = $this->crearCompra(User::factory()->create(), 'Mouse');

        $this->assertNull($compra->fresh()->pedido);
    }

    private function crearPedido(User $cliente): Pedido
    {
        $pedido = new Pedido;
        $pedido->user_id = $cliente->id;
        $pedido->numero = 1;
        $pedido->direccion = 'Quito';
        $pedido->save();

        return $pedido;
    }

    private function crearCompra(User $cliente, string $nombre, ?Pedido $pedido = null): Compra
    {
        $producto = new Producto;
        $producto->nombre = $nombre;
        $producto->descripcion = 'Equipo de prueba';
        $producto->precio = 20;
        $producto->stock = 5;
        $producto->save();

        $compra = new Compra;
        $compra->producto_id = $producto->id;
        $compra->user_id = $cliente->id;
        $compra->pedido_id = $pedido?->id;
        $compra->nombre_producto = $nombre;
        $compra->comprador = $cliente->name;
        $compra->cantidad = 1;
        $compra->precio_unitario = 20;
        $compra->total = 20;
        $compra->direccion = 'Quito';
        $compra->save();

        return $compra;
    }
}
