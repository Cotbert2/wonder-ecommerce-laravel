<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MisComprasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
        Mail::fake();
    }

    public function test_a_customer_only_sees_their_own_purchases_newest_first(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();
        $producto = $this->crearProducto();
        $servicio = app(CompraService::class);
        $this->travelTo('2026-12-01 10:00:00');
        $servicio->comprar($producto, $ana, 1, 'Calle de Ana 1');
        $this->travelTo('2026-12-02 10:00:00');
        $servicio->comprar($producto, $luis, 1, 'Calle de Luis 2');
        $this->travelTo('2026-12-03 10:00:00');
        $servicio->comprar($producto, $ana, 2, 'Calle de Ana 3');
        $this->travelBack();

        $this->actingAs($ana, 'api')->getJson('/api/mis-compras')
            ->assertOk()
            ->assertJsonCount(2, 'compras')
            ->assertJsonPath('compras.0.direccion', 'Calle de Ana 3')
            ->assertJsonPath('compras.0.fecha', '2026-12-03 10:00')
            ->assertJsonPath('compras.1.direccion', 'Calle de Ana 1')
            ->assertDontSee('Calle de Luis 2');
    }

    public function test_each_purchase_shows_the_order_it_belongs_to(): void
    {
        $ana = User::factory()->create();
        $servicio = app(CompraService::class);
        $pedido = $servicio->confirmarPedido($ana, [$this->crearProducto()->id => 1, $this->crearProducto()->id => 2], 'Calle de Ana 1');
        $suelta = $servicio->comprar($this->crearProducto(), $ana, 1, 'Calle de Ana 1');

        $compras = collect($this->actingAs($ana, 'api')->getJson('/api/mis-compras')->assertOk()->json('compras'))->keyBy('id');

        $this->assertSame([$pedido->id, $pedido->id], $pedido->lineas->map(fn ($linea) => $compras[$linea->id]['pedido'])->all());
        $this->assertNull($compras[$suelta->id]['pedido']);
        $this->actingAs($ana, 'api')->getJson('/api/compras/'.$pedido->lineas[0]->id)->assertOk()->assertJsonPath('pedido', $pedido->id);
    }

    public function test_only_the_owner_can_open_a_purchase(): void
    {
        $ana = User::factory()->create();
        $compra = app(CompraService::class)->comprar($this->crearProducto(), $ana, 1, 'Calle de Ana 1');

        $this->actingAs($ana, 'api')->getJson('/api/compras/'.$compra->id)
            ->assertOk()
            ->assertJsonPath('total', '100.00');

        foreach ([User::factory()->create(), User::factory()->administrador()->create(), User::factory()->bodeguero()->create()] as $otro) {
            $this->actingAs($otro, 'api')->getJson('/api/compras/'.$compra->id)->assertForbidden();
        }
    }

    public function test_staff_has_no_purchase_list_and_guests_are_rejected(): void
    {
        $this->actingAs(User::factory()->administrador()->create(), 'api')->getJson('/api/mis-compras')->assertForbidden();
        auth('api')->forgetUser();
        $this->getJson('/api/mis-compras')->assertUnauthorized();
        $this->getJson('/api/compras/1')->assertUnauthorized();
    }

    private function crearProducto(): Producto
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 100;
        $producto->stock = 10;
        $producto->save();

        return $producto;
    }
}
