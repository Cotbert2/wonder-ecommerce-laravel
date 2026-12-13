<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Exceptions\StockInsuficienteException;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\CapturaLogs;
use Tests\TestCase;

class LogsCompraTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
        $this->capturarLogs();
    }

    public function test_a_purchase_is_logged_after_it_is_saved(): void
    {
        $producto = $this->crearProducto(5);
        $cliente = User::factory()->create();

        app(CompraService::class)->comprar($producto, $cliente, 2, 'Calle Principal 123');

        $registro = $this->registro('Compra realizada');
        $this->assertNotNull($registro);
        $this->assertSame('info', $registro->level);
        $this->assertSame($producto->id, $registro->context['producto']);
        $this->assertSame($cliente->id, $registro->context['usuario']);
        $this->assertSame(2, $registro->context['cantidad']);
        $this->assertSame(3, $registro->context['stock_restante']);
    }

    public function test_a_purchase_above_the_stock_is_logged_as_a_warning(): void
    {
        $producto = $this->crearProducto(1);

        try {
            app(CompraService::class)->comprar($producto, User::factory()->create(), 3, 'Calle Principal 123');
            $this->fail('La compra debe rechazarse por falta de stock.');
        } catch (StockInsuficienteException) {
        }

        $registro = $this->registro('Compra rechazada: stock insuficiente');
        $this->assertNotNull($registro);
        $this->assertSame('warning', $registro->level);
        $this->assertSame(1, $registro->context['stock_disponible']);
        $this->assertNull($this->registro('Compra realizada'));
    }

    public function test_a_rolled_back_purchase_is_never_logged_as_done(): void
    {
        $producto = $this->crearProducto(5);
        Event::listen('eloquent.updating: '.Producto::class, function (): void {
            throw new RuntimeException('Falla simulada');
        });

        try {
            app(CompraService::class)->comprar($producto, User::factory()->create(), 1, 'Calle Principal 123');
            $this->fail('La falla simulada debe interrumpir la compra.');
        } catch (RuntimeException) {
        }

        $this->assertNull($this->registro('Compra realizada'));
        $this->assertDatabaseCount('compras', 0);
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
