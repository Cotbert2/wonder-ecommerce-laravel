<?php

namespace Tests\Feature;

use App\Events\ProductoCreado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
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
