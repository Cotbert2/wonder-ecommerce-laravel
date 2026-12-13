<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\CapturaLogs;
use Tests\TestCase;

class ContextoDeRegistroTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
        $this->capturarLogs();
    }

    public function test_every_log_of_a_request_carries_its_request_id_and_user(): void
    {
        $cliente = User::factory()->create();
        $producto = $this->crearProducto();

        $respuesta = $this->withToken(auth('api')->login($cliente))
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertCreated()
            ->assertHeader('X-Request-Id');

        $registro = $this->registro('Compra realizada');
        $this->assertSame($respuesta->headers->get('X-Request-Id'), $registro->context['request_id']);
        $this->assertSame($cliente->id, $registro->context['usuario']);
    }

    public function test_a_server_error_response_still_returns_the_request_id(): void
    {
        config(['app.debug' => false]);
        $producto = $this->crearProducto();
        Event::listen('eloquent.updating: '.Producto::class, function (): void {
            throw new RuntimeException('Falla simulada');
        });

        $this->withToken(auth('api')->login(User::factory()->create()))
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertServerError()
            ->assertHeader('X-Request-Id');
    }

    public function test_a_client_cannot_choose_its_request_id(): void
    {
        $respuesta = $this->withHeader('X-Request-Id', 'falso')->get('/tienda');

        $this->assertNotSame('falso', $respuesta->headers->get('X-Request-Id'));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $respuesta->headers->get('X-Request-Id'));
    }

    private function crearProducto(): Producto
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 100;
        $producto->stock = 5;
        $producto->save();

        return $producto;
    }
}
