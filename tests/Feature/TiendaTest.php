<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Events\ProductoCreado;
use App\Exceptions\ProductoSinStockException;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class, ProductoCreado::class]);
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_invalid_product_data_is_rejected_before_conversion(): void
    {
        $datosValidos = ['nombre' => 'Monitor', 'descripcion' => 'Monitor de escritorio', 'precio' => 100, 'stock' => 5];

        foreach ([
            ['precio' => 0],
            ['precio' => -1],
            ['precio' => 'texto'],
            ['precio' => '10.999'],
            ['precio' => '1000000.00'],
            ['stock' => '1.9'],
            ['stock' => -1],
            ['nombre' => str_repeat('a', 256)],
        ] as $datosInvalidos) {
            $this->from('/tienda')
                ->post('/productos/crear', array_replace($datosValidos, $datosInvalidos))
                ->assertRedirect('/tienda')
                ->assertSessionHasErrors(array_keys($datosInvalidos));
        }

        $this->assertDatabaseCount('productos', 0);
        Event::assertNotDispatched(ProductoCreado::class);
    }

    public function test_the_service_reads_current_stock_even_when_given_an_outdated_product(): void
    {
        $producto = $this->crearProducto(1);
        $servicio = $this->app->make(CompraService::class);
        $servicio->comprar($producto, User::factory()->create(), 1, 'Calle Principal 123');

        try {
            $servicio->comprar($producto, User::factory()->create(), 1, 'Calle Secundaria 456');
            $this->fail('La segunda compra no debe usar el stock anterior.');
        } catch (ProductoSinStockException $exception) {
            $this->assertSame('El producto no tiene stock disponible', $exception->getMessage());
        }

        $this->assertDatabaseCount('compras', 1);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 0]);
        Event::assertDispatchedTimes(CompraRealizada::class, 1);
    }

    public function test_the_store_offers_sign_in_from_the_side_panel(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('id="form-login"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('id="cerrar-sesion"', false);
    }

    public function test_the_purchase_form_does_not_ask_for_the_buyer_name(): void
    {
        $this->crearProducto();

        $this->get('/tienda')->assertOk()
            ->assertSee('data-rol="cliente"', false)
            ->assertDontSee('name="comprador"', false);
    }

    public function test_the_public_store_does_not_expose_buyers_or_addresses(): void
    {
        $producto = $this->crearProducto();
        $this->app->make(CompraService::class)->comprar($producto, User::factory()->create(['name' => 'Diany']), 1, 'Avenida Secreta 742');

        $this->get('/tienda')->assertOk()->assertDontSee('Diany')->assertDontSee('Avenida Secreta 742');
    }

    private function crearProducto(int $stock = 5): Producto
    {
        $this->from('/tienda')->post('/productos/crear', [
            'nombre' => 'Monitor',
            'descripcion' => 'Monitor de escritorio',
            'precio' => 100,
            'stock' => $stock,
        ])->assertRedirect('/tienda')->assertSessionHasNoErrors()->assertSessionMissing('error');

        return Producto::query()->sole();
    }
}
