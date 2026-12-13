<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Events\ProductoCreado;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ComandosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class, ProductoCreado::class]);
    }

    public function test_the_comprar_command_registers_a_purchase_with_its_address(): void
    {
        $producto = $this->crearProducto(5);
        $cliente = User::factory()->create(['email' => 'ana@nexo.test', 'name' => 'Ana Torres']);

        $this->artisan('comprar', [
            'producto' => $producto->id,
            'email' => 'ana@nexo.test',
            'cantidad' => 2,
            'direccion' => 'Calle Principal 123',
        ])->expectsOutput('Compra registrada')->assertExitCode(0);

        $this->assertDatabaseHas('compras', ['producto_id' => $producto->id, 'user_id' => $cliente->id, 'comprador' => 'Ana Torres', 'cantidad' => 2, 'direccion' => 'Calle Principal 123']);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);
    }

    public function test_the_comprar_command_shows_business_errors_and_fails(): void
    {
        $producto = $this->crearProducto(1);
        User::factory()->create(['email' => 'ana@nexo.test']);

        $this->artisan('comprar', [
            'producto' => $producto->id,
            'email' => 'ana@nexo.test',
            'cantidad' => 5,
            'direccion' => 'Calle Principal 123',
        ])->expectsOutput('No hay suficiente stock, queda 1 unidad')->assertExitCode(1);

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 1]);
    }

    public function test_the_productos_crear_command_shows_business_errors_and_fails(): void
    {
        $this->artisan('productos:crear', [
            'nombre' => 'Monitor',
            'descripcion' => 'Monitor de escritorio',
            'precio' => 0,
            'stock' => 3,
        ])->expectsOutput('El precio debe ser mayor que cero')->assertExitCode(1);

        $this->assertDatabaseCount('productos', 0);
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
