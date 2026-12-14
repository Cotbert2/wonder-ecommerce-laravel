<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\CapturaLogs;
use Tests\TestCase;

class PedidoApiTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([CompraRealizada::class]);
    }

    public function test_a_customer_confirms_the_cart_as_one_order_and_the_buyer_comes_from_the_token(): void
    {
        Mail::fake();
        $cliente = User::factory()->create(['name' => 'Ana Torres']);
        $teclado = $this->crearProducto('Teclado', 45, 10);
        $mouse = $this->crearProducto('Mouse', 25, 8);

        $respuesta = $this->actingAs($cliente, 'api')->postJson('/api/pedidos', [
            'direccion' => ' Quito ',
            'productos' => [['id' => $mouse->id, 'cantidad' => 2], ['id' => $teclado->id, 'cantidad' => 1]],
            'user_id' => 999,
        ])->assertCreated();

        $pedido = Pedido::query()->sole();
        $lineas = $pedido->lineas;
        $respuesta->assertExactJson([
            'message' => 'Pedido registrado.',
            'pedido' => [
                'id' => $pedido->numero,
                'fecha' => $pedido->created_at->format('Y-m-d H:i'),
                'direccion' => 'Quito',
                'total' => '95.00',
                'lineas' => [
                    ['compra' => $lineas[0]->id, 'producto_id' => $teclado->id, 'producto' => 'Teclado', 'cantidad' => 1, 'precio_unitario' => '45.00', 'total' => '45.00'],
                    ['compra' => $lineas[1]->id, 'producto_id' => $mouse->id, 'producto' => 'Mouse', 'cantidad' => 2, 'precio_unitario' => '25.00', 'total' => '50.00'],
                ],
            ],
            'stock' => [(string) $teclado->id => 9, (string) $mouse->id => 6],
        ]);
        $this->assertSame($cliente->id, $pedido->user_id);
        $this->assertSame([$cliente->id], $lineas->pluck('user_id')->unique()->values()->all());
    }

    public function test_a_rejected_line_returns_422_naming_the_product_and_saves_nothing(): void
    {
        Mail::fake();
        $teclado = $this->crearProducto('Teclado', 45, 10);
        $monitor = $this->crearProducto('Monitor', 150, 1);

        $this->actingAs(User::factory()->create(), 'api')->postJson('/api/pedidos', [
            'direccion' => 'Quito',
            'productos' => [['id' => $teclado->id, 'cantidad' => 2], ['id' => $monitor->id, 'cantidad' => 3]],
        ])->assertStatus(422)->assertExactJson([
            'message' => 'Monitor: No hay suficiente stock, queda 1 unidad',
            'stock' => [$monitor->id => 1],
        ]);

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('compras', 0);
        $this->assertSame(10, $teclado->fresh()->stock);
        Mail::assertNothingQueued();
    }

    public function test_invalid_carts_are_rejected_with_422(): void
    {
        $mouse = $this->crearProducto('Mouse', 25, 8);
        $casos = [
            [['direccion' => 'Quito', 'productos' => []], 'productos', 'El carrito está vacío.'],
            [['direccion' => 'Quito', 'productos' => [['id' => $mouse->id, 'cantidad' => 1], ['id' => $mouse->id, 'cantidad' => 2]]], 'productos.0.id', 'Un producto aparece dos veces en el carrito.'],
            [['direccion' => 'Quito', 'productos' => [['id' => 999, 'cantidad' => 1]]], 'productos.0.id', 'Uno de los productos del carrito ya no existe.'],
            [['direccion' => 'Quito', 'productos' => [['id' => $mouse->id, 'cantidad' => 0]]], 'productos.0.cantidad', 'La cantidad debe ser un número entero entre 1 y 2147483647.'],
            [['productos' => [['id' => $mouse->id, 'cantidad' => 1]]], 'direccion', 'La dirección es obligatoria.'],
        ];

        foreach ($casos as [$cuerpo, $campo, $mensaje]) {
            $errores = $this->actingAs(User::factory()->create(), 'api')->postJson('/api/pedidos', $cuerpo)
                ->assertStatus(422)
                ->json('errors');

            $this->assertSame($mensaje, $errores[$campo][0] ?? null, $campo);
        }

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_order_numbers_are_consecutive_per_customer_even_after_a_rejection(): void
    {
        Mail::fake();
        $ana = User::factory()->create();
        $luis = User::factory()->create();
        $mouse = $this->crearProducto('Mouse', 25, 3);
        $cuerpo = ['direccion' => 'Quito', 'productos' => [['id' => $mouse->id, 'cantidad' => 1]]];

        $this->actingAs($ana, 'api')->postJson('/api/pedidos', $cuerpo)->assertCreated()->assertJsonPath('pedido.id', 1);
        $this->actingAs($luis, 'api')->postJson('/api/pedidos', $cuerpo)->assertCreated()->assertJsonPath('pedido.id', 1);
        $this->actingAs($ana, 'api')->postJson('/api/pedidos', [
            'direccion' => 'Quito',
            'productos' => [['id' => $mouse->id, 'cantidad' => 2]],
        ])->assertUnprocessable()->assertJsonPath('stock.'.$mouse->id, 1);
        $this->actingAs($ana, 'api')->postJson('/api/pedidos', $cuerpo)->assertCreated()->assertJsonPath('pedido.id', 2);
        $this->actingAs($luis, 'api')->postJson('/api/pedidos', $cuerpo)
            ->assertUnprocessable()->assertJsonPath('stock.'.$mouse->id, 0);
        $this->actingAs($ana, 'api')->getJson('/api/mis-compras')->assertOk()
            ->assertJsonPath('compras.0.pedido', 2)->assertJsonPath('compras.1.pedido', 1);
    }

    public function test_only_customers_can_confirm_an_order(): void
    {
        $mouse = $this->crearProducto('Mouse', 25, 8);
        $cuerpo = ['direccion' => 'Quito', 'productos' => [['id' => $mouse->id, 'cantidad' => 1]]];

        $this->postJson('/api/pedidos', $cuerpo)->assertUnauthorized();

        foreach ([User::factory()->administrador()->create(), User::factory()->bodeguero()->create()] as $usuario) {
            $this->actingAs($usuario, 'api')->postJson('/api/pedidos', $cuerpo)->assertForbidden();
        }

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertSame(8, $mouse->fresh()->stock);
    }

    public function test_the_order_survives_when_its_receipt_cannot_be_queued(): void
    {
        $this->capturarLogs();
        config(['queue.default' => 'database']);
        Schema::drop('jobs');
        $mouse = $this->crearProducto('Mouse', 25, 8);

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/pedidos', ['direccion' => 'Quito', 'productos' => [['id' => $mouse->id, 'cantidad' => 1]]])
            ->assertCreated();

        $this->assertDatabaseCount('pedidos', 1);
        $this->assertSame('error', $this->registro('No se pudo poner en cola el comprobante del pedido')->level);
    }

    private function crearProducto(string $nombre, float $precio, int $stock): Producto
    {
        $producto = new Producto;
        $producto->nombre = $nombre;
        $producto->descripcion = 'Equipo de prueba';
        $producto->precio = $precio;
        $producto->stock = $stock;
        $producto->save();

        return $producto;
    }
}
