<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class CompraApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
    }

    public function test_a_customer_buys_and_the_buyer_comes_from_the_token(): void
    {
        $cliente = User::factory()->create(['name' => 'Ana Torres']);
        $producto = $this->crearProducto(5);

        $this->actingAs($cliente, 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', [
                'comprador' => 'Otra persona',
                'cantidad' => 2,
                'direccion' => '  Calle Principal 123  ',
            ])
            ->assertCreated()
            ->assertJsonPath('compra.producto', 'Monitor')
            ->assertJsonPath('compra.total', '200.00')
            ->assertJsonPath('stock', 3);

        $this->assertDatabaseHas('compras', [
            'producto_id' => $producto->id,
            'user_id' => $cliente->id,
            'comprador' => 'Ana Torres',
            'cantidad' => 2,
            'direccion' => 'Calle Principal 123',
            'precio_unitario' => 100,
            'total' => 200,
        ]);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);
        $this->assertDatabaseHas('movimientos_stock', [
            'producto_id' => $producto->id,
            'user_id' => $cliente->id,
            'tipo' => 'venta',
            'cantidad' => 2,
            'stock_resultante' => 3,
        ]);
        Event::assertDispatched(CompraRealizada::class, function (CompraRealizada $evento) use ($producto): bool {
            return $evento->productoId === $producto->id && $evento->cantidad === 2 && $evento->stock === 3;
        });
    }

    public function test_a_failed_sale_movement_rolls_back_the_whole_purchase(): void
    {
        $producto = $this->crearProducto(5);
        Event::listen('eloquent.creating: '.MovimientoStock::class, function (): void {
            throw new RuntimeException('Falla simulada');
        });

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertServerError();

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
    }

    public function test_a_guest_cannot_buy(): void
    {
        $producto = $this->crearProducto(5);

        $this->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('compras', 0);
    }

    public function test_staff_roles_cannot_buy(): void
    {
        $producto = $this->crearProducto(5);

        foreach ([User::factory()->administrador()->create(), User::factory()->bodeguero()->create()] as $usuario) {
            $this->actingAs($usuario, 'api')
                ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
    }

    public function test_invalid_purchase_data_is_rejected_with_422(): void
    {
        $cliente = User::factory()->create();
        $producto = $this->crearProducto(5);
        $datosValidos = ['cantidad' => 1, 'direccion' => 'Calle Principal 123'];

        foreach ([
            ['cantidad' => '1.9'],
            ['cantidad' => 0],
            ['cantidad' => -1],
            ['cantidad' => 'texto'],
            ['direccion' => '   '],
            ['direccion' => str_repeat('a', 256)],
            ['direccion' => ['Calle Principal']],
        ] as $datosInvalidos) {
            $this->actingAs($cliente, 'api')
                ->postJson('/api/productos/'.$producto->id.'/compras', array_replace($datosValidos, $datosInvalidos))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(array_keys($datosInvalidos));
        }

        $this->actingAs($cliente, 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', array_replace($datosValidos, ['direccion' => ['Calle Principal']]))
            ->assertJsonPath('errors.direccion.0', 'La dirección debe ser un texto.');
        $this->assertDatabaseCount('compras', 0);
        Event::assertNotDispatched(CompraRealizada::class);
    }

    public function test_a_business_rule_violation_returns_422_with_its_message(): void
    {
        $producto = $this->crearProducto(1);

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 2, 'direccion' => 'Calle Principal 123'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No hay suficiente stock, queda 1 unidad');

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 1]);
    }

    public function test_a_technical_failure_rolls_back_and_hides_the_details(): void
    {
        config(['app.debug' => false]);
        $producto = $this->crearProducto(5);
        Event::listen('eloquent.updating: '.Producto::class, function (): void {
            throw new RuntimeException('No se pudo guardar el stock');
        });

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertServerError()
            ->assertJsonPath('message', 'Server Error')
            ->assertDontSee('No se pudo guardar el stock');

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
        Event::assertNotDispatched(CompraRealizada::class);
    }

    public function test_an_unknown_product_returns_404(): void
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/productos/999/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertNotFound();
    }

    public function test_the_old_web_purchase_route_no_longer_exists(): void
    {
        $producto = $this->crearProducto(5);

        $this->post('/productos/'.$producto->id.'/comprar', ['comprador' => 'Ana', 'cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertNotFound();

        $this->assertDatabaseCount('compras', 0);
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
