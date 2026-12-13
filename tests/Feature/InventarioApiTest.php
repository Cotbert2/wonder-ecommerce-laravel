<?php

namespace Tests\Feature;

use App\Events\StockAjustado;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InventarioApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([StockAjustado::class]);
    }

    public function test_warehouse_staff_restock_and_withdraw_through_the_api(): void
    {
        $bodeguero = User::factory()->bodeguero()->create();
        $producto = $this->crearProducto(5);

        $this->actingAs($bodeguero, 'api')
            ->postJson('/api/productos/'.$producto->id.'/reposiciones', ['cantidad' => 4, 'motivo' => 'Llegada de proveedor'])
            ->assertCreated()
            ->assertJsonPath('movimiento.tipo', 'reposicion')
            ->assertJsonPath('stock', 9);

        $this->actingAs($bodeguero, 'api')
            ->postJson('/api/productos/'.$producto->id.'/retiros', ['cantidad' => 2, 'motivo' => 'Unidad dañada'])
            ->assertCreated()
            ->assertJsonPath('movimiento.tipo', 'retiro')
            ->assertJsonPath('stock', 7);

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 7]);
        $this->assertDatabaseCount('movimientos_stock', 2);
    }

    public function test_a_withdrawal_above_the_stock_returns_422_with_its_message(): void
    {
        $producto = $this->crearProducto(3);

        $this->actingAs(User::factory()->bodeguero()->create(), 'api')
            ->postJson('/api/productos/'.$producto->id.'/retiros', ['cantidad' => 4, 'motivo' => 'Unidad dañada'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No se puede retirar más de lo disponible, quedan 3 unidades');

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);
    }

    public function test_invalid_adjustments_are_rejected_with_422(): void
    {
        $bodeguero = User::factory()->bodeguero()->create();
        $producto = $this->crearProducto(5);

        foreach ([
            ['cantidad' => 0, 'motivo' => 'Llegada de proveedor'],
            ['cantidad' => '1.5', 'motivo' => 'Llegada de proveedor'],
            ['cantidad' => 1, 'motivo' => '   '],
            ['cantidad' => 1, 'motivo' => str_repeat('a', 256)],
        ] as $datos) {
            $this->actingAs($bodeguero, 'api')
                ->postJson('/api/productos/'.$producto->id.'/reposiciones', $datos)
                ->assertUnprocessable();
        }

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_only_warehouse_staff_can_adjust_stock(): void
    {
        $producto = $this->crearProducto(5);

        $this->postJson('/api/productos/'.$producto->id.'/reposiciones', ['cantidad' => 1, 'motivo' => 'x'])->assertUnauthorized();

        foreach ([User::factory()->create(), User::factory()->administrador()->create()] as $usuario) {
            $this->actingAs($usuario, 'api')
                ->postJson('/api/productos/'.$producto->id.'/retiros', ['cantidad' => 1, 'motivo' => 'Unidad dañada'])
                ->assertForbidden();
        }

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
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
