<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Events\ProductoCreado;
use App\Exceptions\ProductoSinStockException;
use App\Models\Producto;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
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

    public function test_a_purchase_stores_the_address_and_updates_stock(): void
    {
        $producto = $this->crearProducto();

        $this->from('/tienda')->post('/productos/'.$producto->id.'/comprar', [
            'comprador' => '  Diany  ',
            'cantidad' => 2,
            'direccion' => '  Calle Principal 123  ',
        ])->assertRedirect('/tienda')->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertDatabaseHas('compras', [
            'producto_id' => $producto->id,
            'comprador' => 'Diany',
            'cantidad' => 2,
            'direccion' => 'Calle Principal 123',
            'precio_unitario' => 100,
            'total' => 200,
        ]);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);
        Event::assertDispatched(CompraRealizada::class, function (CompraRealizada $evento) use ($producto): bool {
            return $evento->productoId === $producto->id && $evento->cantidad === 2 && $evento->stock === 3;
        });
        Event::assertDispatchedTimes(CompraRealizada::class, 1);

        $this->get('/tienda')->assertOk()->assertSee('Calle Principal 123');
    }

    public function test_invalid_purchase_data_does_not_create_a_purchase(): void
    {
        $producto = $this->crearProducto();
        $datosValidos = ['comprador' => 'Diany', 'cantidad' => 1, 'direccion' => 'Calle Principal 123'];

        foreach ([
            ['cantidad' => '1.9'],
            ['cantidad' => 0],
            ['cantidad' => -1],
            ['cantidad' => 'texto'],
            ['comprador' => '   '],
            ['comprador' => str_repeat('a', 256)],
            ['direccion' => '   '],
            ['direccion' => str_repeat('a', 256)],
            ['direccion' => ['Calle Principal']],
        ] as $datosInvalidos) {
            $this->from('/tienda')
                ->post('/productos/'.$producto->id.'/comprar', array_replace($datosValidos, $datosInvalidos))
                ->assertRedirect('/tienda')
                ->assertSessionHasErrors(array_keys($datosInvalidos));
        }

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
        Event::assertNotDispatched(CompraRealizada::class);
        $this->from('/tienda')
            ->followingRedirects()
            ->post('/productos/'.$producto->id.'/comprar', array_replace($datosValidos, ['cantidad' => 0]))
            ->assertOk()
            ->assertSee('Revisa los datos del formulario.');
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

    public function test_a_purchase_cannot_exceed_the_available_stock(): void
    {
        $producto = $this->crearProducto(1);

        $this->from('/tienda')->post('/productos/'.$producto->id.'/comprar', [
            'comprador' => 'Diany',
            'cantidad' => 2,
            'direccion' => 'Calle Principal 123',
        ])->assertRedirect('/tienda')->assertSessionHas('error', 'No hay suficiente stock, queda 1 unidad');

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 1]);
        Event::assertNotDispatched(CompraRealizada::class);
    }

    public function test_the_service_reads_current_stock_even_when_given_an_outdated_product(): void
    {
        $producto = $this->crearProducto(1);
        $servicio = $this->app->make(CompraService::class);
        $servicio->comprar($producto, 'Diany', 1, 'Calle Principal 123');

        try {
            $servicio->comprar($producto, 'Andrea', 1, 'Calle Secundaria 456');
            $this->fail('La segunda compra no debe usar el stock anterior.');
        } catch (ProductoSinStockException $exception) {
            $this->assertSame('El producto no tiene stock disponible', $exception->getMessage());
        }

        $this->assertDatabaseCount('compras', 1);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 0]);
        Event::assertDispatchedTimes(CompraRealizada::class, 1);
    }

    public function test_a_failed_stock_update_rolls_back_the_purchase(): void
    {
        $producto = $this->crearProducto();
        Event::listen('eloquent.updating: '.Producto::class, function (Producto $producto): void {
            throw new RuntimeException('No se pudo guardar el stock');
        });

        $this->from('/tienda')->post('/productos/'.$producto->id.'/comprar', [
            'comprador' => 'Diany',
            'cantidad' => 1,
            'direccion' => 'Calle Principal 123',
        ])->assertRedirect('/tienda')->assertSessionHas('error', 'No se pudo guardar el stock');

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
        Event::assertNotDispatched(CompraRealizada::class);
    }

    public function test_the_history_supports_purchases_without_an_address(): void
    {
        $producto = $this->crearProducto();
        $this->app->make(CompraService::class)->comprar($producto, 'Diany', 1, 'Calle Principal 123');
        DB::table('compras')->update(['direccion' => null]);

        $this->get('/tienda')->assertOk()->assertSee('Sin dirección registrada');
    }

    public function test_the_empty_history_spans_all_six_columns(): void
    {
        $this->get('/tienda')->assertOk()->assertSee('colspan="6"', false);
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
