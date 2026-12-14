<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Events\ProductoCreado;
use App\Exceptions\ProductoSinStockException;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Models\User;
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

    public function test_the_status_page_hides_database_error_details(): void
    {
        DB::shouldReceive('scalar')->once()->andThrow(new RuntimeException('could not connect to server at db:5432'));

        $this->get('/')->assertOk()->assertSee('Caído')->assertDontSee('db:5432');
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

    public function test_each_navigation_link_opens_its_own_view(): void
    {
        $html = $this->get('/tienda')->assertOk()->getContent();
        preg_match('/<nav[^>]*>.*?<\/nav>/s', $html, $menu);
        preg_match_all('/href="#\/([a-z-]+)"/', $menu[0], $rutas);

        $this->assertSame(['catalogo', 'ventas', 'productos', 'inventario', 'mis-compras'], $rutas[1]);
        $this->assertMatchesRegularExpression('/data-vista="catalogo">/', $html);

        foreach (array_slice($rutas[1], 1) as $vista) {
            $this->assertMatchesRegularExpression('/data-vista="'.$vista.'" hidden>/', $html);
        }
    }

    public function test_the_navigation_starts_with_the_catalog_marked_as_current(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('<a href="#/catalogo" aria-current="page">Catálogo</a>', false)
            ->assertSee('<a href="#/ventas" data-rol="administrador" hidden>Ventas</a>', false);
    }

    public function test_sign_in_has_its_own_view_and_the_session_lives_in_the_header(): void
    {
        $html = $this->get('/tienda')->assertOk()
            ->assertSee('href="#/ingresar"', false)
            ->assertSeeInOrder(['data-vista="ingresar" hidden', 'id="form-login"', 'autocomplete="current-password"'], false)
            ->assertDontSee('class="side-column"', false)
            ->getContent();

        preg_match('/<header.*?<\/header>/s', $html, $encabezado);
        $this->assertStringContainsString('id="cerrar-sesion"', $encabezado[0]);
    }

    public function test_cards_add_products_to_the_cart_instead_of_asking_for_an_address(): void
    {
        $disponible = $this->crearProducto();
        $agotado = $this->crearProducto(0);

        $html = $this->get('/tienda')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<div class="card-actions" data-sin-rol="administrador bodeguero">\\s*<button[^>]*data-agregar="'.$disponible->id.'" data-nombre="Monitor" data-precio="100.00"\\s*>Agregar al carrito/', $html);
        $this->assertMatchesRegularExpression('/data-agregar="'.$agotado->id.'"[^>]*disabled>/', $html);
        $this->assertStringNotContainsString('name="comprador"', $html);
        $this->assertStringNotContainsString('id="direccion-'.$disponible->id.'"', $html);
    }

    public function test_the_cart_has_its_own_view_and_only_customers_can_confirm_it(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('<a id="enlace-carrito" class="cart-link" href="#/carrito" data-sin-rol="administrador bodeguero">', false)
            ->assertSee('id="carrito-cantidad"', false)
            ->assertSeeInOrder(['data-vista="carrito" hidden', 'id="carrito-lineas"', 'id="carrito-total"', 'id="form-pedido" class="checkout-form" data-rol="cliente" hidden', 'name="direccion"', 'Confirmar compra', 'href="#/ingresar"'], false);
    }

    public function test_the_registration_panel_is_reserved_for_administrators(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('id="form-producto"', false)
            ->assertSee('data-rol="administrador" hidden', false)
            ->assertSeeInOrder(['data-vista="productos"', 'id="registro"'], false)
            ->assertDontSee('/productos/crear', false);
    }

    public function test_the_stock_adjustment_panel_lists_products_alphabetically_for_warehouse_staff(): void
    {
        $this->crearProducto()->forceFill(['nombre' => 'teclado'])->save();
        $this->crearProducto()->forceFill(['nombre' => 'Audífonos'])->save();

        $this->get('/tienda')->assertOk()
            ->assertSee('id="ajuste" class="account-card" aria-labelledby="adjust-title" data-rol="bodeguero" hidden', false)
            ->assertSeeInOrder(['data-vista="inventario"', 'id="ajuste"', 'id="historial"'], false)
            ->assertSeeInOrder(['<option value="2">Audífonos</option>', '<option value="1">teclado</option>'], false);
    }

    public function test_the_stock_history_is_reserved_for_staff_and_starts_empty(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('id="historial" class="purchases-section" aria-labelledby="history-title" data-rol="bodeguero administrador" hidden', false)
            ->assertSee('id="descargar-csv"', false)
            ->assertSee('Elige un rango de fechas');
    }

    public function test_my_purchases_section_is_reserved_for_customers(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('id="mis-compras" class="purchases-section" aria-labelledby="my-purchases-title" data-rol="cliente" hidden', false)
            ->assertSee('id="mis-compras-buscar"', false)
            ->assertSee('<thead><tr><th scope="col">Pedido</th><th scope="col">Fecha</th><th scope="col">Producto</th>', false);
    }

    public function test_the_sales_dashboard_is_reserved_for_administrators(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSee('id="panel-ventas" class="purchases-section" aria-labelledby="sales-title" data-rol="administrador" hidden', false)
            ->assertSee('Ver como tabla');
    }

    public function test_cards_flag_low_and_exhausted_stock(): void
    {
        $this->crearProducto(10);
        $this->crearProducto(1);
        $this->crearProducto(0);

        $html = $this->get('/tienda')->assertOk()
            ->assertSee('data-umbral-stock="3"', false)
            ->assertSee('<span data-unidades="2">unidad</span>', false)
            ->assertSeeInOrder(['data-insignia="2"', '⚠ Pocas unidades', 'data-insignia="3"', '✕ Agotado'], false)
            ->assertSee('id="buscar-producto"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/data-insignia="1"\s+hidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-insignia="2"\s+hidden/', $html);
    }

    public function test_cards_show_the_main_photo_only_when_the_product_has_one(): void
    {
        $conFoto = $this->crearProducto();
        $this->crearProducto();

        foreach (['https://ejemplo.test/lateral.jpg', 'https://ejemplo.test/frente.jpg'] as $orden => $url) {
            $imagen = new ImagenProducto;
            $imagen->producto_id = $conFoto->id;
            $imagen->url = $url;
            $imagen->orden = 1 - $orden;
            $imagen->save();
        }

        $html = $this->get('/tienda')->assertOk()->getContent();

        $this->assertStringContainsString('<img class="product-photo" src="https://ejemplo.test/frente.jpg"', $html);
        $this->assertSame(1, substr_count($html, 'class="product-photo"'));
    }

    public function test_each_card_opens_the_product_view_with_its_photo_slider(): void
    {
        $producto = $this->crearProducto();

        $this->get('/tienda')->assertOk()
            ->assertSee('<a href="#/producto/'.$producto->id.'">Monitor</a>', false)
            ->assertSeeInOrder(['data-vista="producto" hidden', 'id="slider-anterior"', 'id="slider-siguiente"', 'id="slider-miniaturas"', 'id="detalle-carrito"'], false);
    }

    public function test_the_product_form_accepts_up_to_eight_photo_urls(): void
    {
        $this->get('/tienda')->assertOk()
            ->assertSeeInOrder(['id="form-producto"', 'id="lista-imagenes" data-maximo="8"', 'type="url" name="imagenes[]"', 'id="agregar-imagen"', 'Registrar producto'], false);
    }

    public function test_the_public_store_does_not_expose_buyers_or_addresses(): void
    {
        $producto = $this->crearProducto();
        $this->app->make(CompraService::class)->comprar($producto, User::factory()->create(['name' => 'Diany']), 1, 'Avenida Secreta 742');

        $this->get('/tienda')->assertOk()->assertDontSee('Diany')->assertDontSee('Avenida Secreta 742');
    }

    private function crearProducto(int $stock = 5): Producto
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
