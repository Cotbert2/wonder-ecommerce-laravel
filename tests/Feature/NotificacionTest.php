<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use App\Services\ProductoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CapturaLogs;
use Tests\TestCase;

class NotificacionTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'clave',
            'broadcasting.connections.reverb.secret' => 'secreto',
            'broadcasting.connections.reverb.app_id' => 'nexo',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);
        $this->capturarLogs();
    }

    public function test_a_purchase_succeeds_when_the_realtime_server_is_down(): void
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 100;
        $producto->stock = 5;
        $producto->save();

        app(CompraService::class)->comprar($producto, User::factory()->create(), 1, 'Calle Principal 123');

        $this->assertDatabaseCount('compras', 1);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 4]);
        $this->assertNotNull($this->registro('No se pudo notificar la compra en tiempo real'));
    }

    public function test_a_product_is_registered_when_the_realtime_server_is_down(): void
    {
        app(ProductoService::class)->crear('Monitor', 'Monitor de escritorio', 100.0, 5);

        $this->assertDatabaseCount('productos', 1);
        $this->assertNotNull($this->registro('No se pudo notificar el producto en tiempo real'));
    }
}
