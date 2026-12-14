<?php

namespace Tests\Feature;

use App\Events\ProductoCreado;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Models\User;
use App\Services\ProductoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class ProductoApiTest extends TestCase
{
    use RefreshDatabase;

    private array $datosValidos = ['nombre' => 'Monitor', 'descripcion' => 'Monitor de escritorio', 'precio' => 150.5, 'stock' => 4];

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ProductoCreado::class]);
    }

    public function test_an_administrator_registers_a_product(): void
    {
        $this->actingAs(User::factory()->administrador()->create(), 'api')
            ->postJson('/api/productos', array_replace($this->datosValidos, ['nombre' => '  Monitor  ']))
            ->assertCreated()
            ->assertJsonPath('producto.nombre', 'Monitor')
            ->assertJsonPath('producto.precio', '150.50');

        $this->assertDatabaseHas('productos', ['nombre' => 'Monitor', 'precio' => 150.5, 'stock' => 4]);
        Event::assertDispatched(ProductoCreado::class, fn (ProductoCreado $evento) => $evento->nombre === 'Monitor');
    }

    public function test_an_administrator_registers_a_product_with_its_images_in_order(): void
    {
        $imagenes = ['https://ejemplo.test/frente.jpg', 'http://ejemplo.test/lateral.jpg'];

        $respuesta = $this->actingAs(User::factory()->administrador()->create(), 'api')
            ->postJson('/api/productos', $this->datosValidos + ['imagenes' => $imagenes])
            ->assertCreated()
            ->assertJsonPath('producto.imagenes', $imagenes);

        $this->assertSame($imagenes, Producto::findOrFail($respuesta->json('producto.id'))->imagenes()->pluck('url')->all());
    }

    public function test_image_urls_must_be_web_addresses_and_at_most_eight(): void
    {
        $administrador = User::factory()->administrador()->create();

        $this->actingAs($administrador, 'api')
            ->postJson('/api/productos', $this->datosValidos + ['imagenes' => ['javascript:alert(1)']])
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['imagenes.0' => ['Cada imagen debe ser una URL que empiece con http:// o https://.']]);

        $this->actingAs($administrador, 'api')
            ->postJson('/api/productos', $this->datosValidos + ['imagenes' => array_fill(0, 9, 'https://ejemplo.test/foto.jpg')])
            ->assertUnprocessable()
            ->assertJsonPath('errors.imagenes', ['Un producto admite como máximo 8 imágenes.']);

        $this->assertDatabaseCount('productos', 0);
    }

    public function test_a_failed_image_rolls_back_the_new_product(): void
    {
        Event::listen('eloquent.creating: '.ImagenProducto::class, function (): void {
            throw new RuntimeException('Falla simulada');
        });

        $this->actingAs(User::factory()->administrador()->create(), 'api')
            ->postJson('/api/productos', $this->datosValidos + ['imagenes' => ['https://ejemplo.test/frente.jpg']])
            ->assertServerError();

        $this->assertDatabaseCount('productos', 0);
        $this->assertDatabaseCount('imagenes_producto', 0);
        Event::assertNotDispatched(ProductoCreado::class);
    }

    public function test_anyone_can_see_a_product_with_its_images(): void
    {
        $producto = app(ProductoService::class)->crear('Monitor', 'Monitor de escritorio', 150.5, 4, ['https://ejemplo.test/frente.jpg', 'https://ejemplo.test/lateral.jpg']);

        $this->getJson('/api/productos/'.$producto->id)
            ->assertOk()
            ->assertExactJson(['producto' => [
                'id' => $producto->id,
                'nombre' => 'Monitor',
                'descripcion' => 'Monitor de escritorio',
                'precio' => '150.50',
                'stock' => 4,
                'imagenes' => ['https://ejemplo.test/frente.jpg', 'https://ejemplo.test/lateral.jpg'],
            ]]);
    }

    public function test_an_unknown_product_returns_404(): void
    {
        $this->getJson('/api/productos/999')->assertNotFound();
    }

    public function test_a_guest_cannot_register_products(): void
    {
        $this->postJson('/api/productos', $this->datosValidos)->assertUnauthorized();

        $this->assertDatabaseCount('productos', 0);
    }

    public function test_customers_and_warehouse_staff_cannot_register_products(): void
    {
        foreach ([User::factory()->create(), User::factory()->bodeguero()->create()] as $usuario) {
            $this->actingAs($usuario, 'api')->postJson('/api/productos', $this->datosValidos)->assertForbidden();
        }

        $this->assertDatabaseCount('productos', 0);
        Event::assertNotDispatched(ProductoCreado::class);
    }

    public function test_invalid_product_data_is_rejected_with_422(): void
    {
        $administrador = User::factory()->administrador()->create();

        foreach ([
            ['precio' => 0],
            ['precio' => -1],
            ['precio' => 'texto'],
            ['precio' => '10.999'],
            ['precio' => '1000000.00'],
            ['stock' => '1.9'],
            ['stock' => -1],
            ['nombre' => '   '],
            ['nombre' => str_repeat('a', 256)],
            ['descripcion' => ['lista']],
        ] as $datosInvalidos) {
            $this->actingAs($administrador, 'api')
                ->postJson('/api/productos', array_replace($this->datosValidos, $datosInvalidos))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(array_keys($datosInvalidos));
        }

        $this->assertDatabaseCount('productos', 0);
        Event::assertNotDispatched(ProductoCreado::class);
    }

    public function test_the_old_web_registration_route_no_longer_exists(): void
    {
        $this->post('/productos/crear', $this->datosValidos)->assertNotFound();

        $this->assertDatabaseCount('productos', 0);
    }
}
