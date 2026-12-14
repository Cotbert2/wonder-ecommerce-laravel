<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\LineaRechazadaException;
use App\Mail\ComprobantePedido;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\CapturaLogs;
use Tests\TestCase;

class PedidoServiceTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    private User $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([CompraRealizada::class]);
        Mail::fake();
        $this->capturarLogs();
        $this->cliente = User::factory()->create(['name' => 'Ana Torres']);
    }

    public function test_an_order_saves_every_line_with_its_stock_and_sale_movement(): void
    {
        $teclado = $this->crearProducto('Teclado', 45, 10);
        $mouse = $this->crearProducto('Mouse', 25, 8);

        $pedido = app(CompraService::class)->confirmarPedido($this->cliente, [$mouse->id => 2, $teclado->id => 1], ' Quito ');

        $this->assertSame([['Teclado', 1, '45.00'], ['Mouse', 2, '50.00']], $pedido->lineas->map(fn ($linea) => [$linea->nombre_producto, $linea->cantidad, $linea->total])->all());
        $this->assertSame('95.00', $pedido->total());
        $this->assertSame('Quito', $pedido->fresh()->direccion);
        $this->assertSame(9, $teclado->fresh()->stock);
        $this->assertSame(6, $mouse->fresh()->stock);
        $this->assertSame(2, MovimientoStock::query()->where('tipo', 'venta')->whereIn('compra_id', $pedido->lineas->pluck('id'))->count());
        $this->assertSame(['Teclado', 'Mouse'], $pedido->fresh()->lineas->pluck('nombre_producto')->all());
        Event::assertDispatchedTimes(CompraRealizada::class, 2);

        $registro = $this->registro('Pedido realizado');
        $this->assertSame('info', $registro?->level);
        $this->assertSame(['pedido' => $pedido->id, 'usuario' => $this->cliente->id, 'lineas' => 2, 'unidades' => 3, 'total' => '95.00'], $registro->context);
    }

    public function test_an_order_queues_one_receipt_to_its_buyer(): void
    {
        $teclado = $this->crearProducto('Teclado', 45, 10);
        $mouse = $this->crearProducto('Mouse', 25, 8);

        $pedido = app(CompraService::class)->confirmarPedido($this->cliente, [$teclado->id => 1, $mouse->id => 2], 'Quito');

        Mail::assertQueued(ComprobantePedido::class, fn (ComprobantePedido $correo) => $correo->hasTo($this->cliente->email) && $correo->pedido->is($pedido));
        Mail::assertQueuedCount(1);
    }

    public function test_the_order_receipt_lists_every_line_and_the_total(): void
    {
        $teclado = $this->crearProducto('Teclado', 45, 10);
        $mouse = $this->crearProducto('Mouse', 1250.5, 8);

        $pedido = app(CompraService::class)->confirmarPedido($this->cliente, [$teclado->id => 1, $mouse->id => 2], 'Calle Principal 123');
        $correo = new ComprobantePedido($pedido);

        $correo->assertHasSubject('Comprobante del pedido #'.$pedido->id.' - Nexo');
        $correo->assertSeeInHtml('Hola, Ana Torres.');
        $correo->assertSeeInOrderInHtml(['Teclado', '1', '$45.00', 'Mouse', '2', '$2,501.00', 'Calle Principal 123', '$2,546.00']);
        $correo->assertSeeInHtml('no reemplaza a una factura electrónica');
    }

    public function test_when_one_line_fails_nothing_of_the_order_is_saved(): void
    {
        $teclado = $this->crearProducto('Teclado', 45, 10);
        $monitor = $this->crearProducto('Monitor', 150, 1);

        try {
            app(CompraService::class)->confirmarPedido($this->cliente, [$teclado->id => 2, $monitor->id => 3], 'Quito');
            $this->fail('The order should have been rejected');
        } catch (LineaRechazadaException $e) {
            $this->assertSame('Monitor: No hay suficiente stock, queda 1 unidad', $e->getMessage());
        }

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
        $this->assertSame(10, $teclado->fresh()->stock);
        $this->assertSame(1, $monitor->fresh()->stock);
        Event::assertNotDispatched(CompraRealizada::class);
        Mail::assertNothingQueued();
        $this->assertNull($this->registro('Pedido realizado'));
        $this->assertSame('warning', $this->registro('Compra rechazada: stock insuficiente')?->level);
    }

    public function test_a_line_with_no_units_names_its_product(): void
    {
        $mouse = $this->crearProducto('Mouse', 25, 8);

        $this->expectException(LineaRechazadaException::class);
        $this->expectExceptionMessage('Mouse: La cantidad debe ser mayor que cero');

        app(CompraService::class)->confirmarPedido($this->cliente, [$mouse->id => 0], 'Quito');
    }

    public function test_an_order_needs_products_and_an_address(): void
    {
        $mouse = $this->crearProducto('Mouse', 25, 8);

        foreach ([[[], 'Quito', 'El campo productos es obligatorio'], [[$mouse->id => 1], '  ', 'El campo dirección es obligatorio']] as [$lineas, $direccion, $mensaje]) {
            try {
                app(CompraService::class)->confirmarPedido($this->cliente, $lineas, $direccion);
                $this->fail('The order should have been rejected');
            } catch (DatoObligatorioException $e) {
                $this->assertSame($mensaje, $e->getMessage());
            }
        }

        $this->assertDatabaseCount('pedidos', 0);
    }

    private function crearProducto(string $nombre, float $precio, int $stock): Producto
    {
        $producto = new Producto;
        $producto->nombre = $nombre;
        $producto->descripcion = 'Equipo de prueba';
        $producto->precio = $precio;
        $producto->stock = $stock;
        $producto->save();

        return $producto;
    }
}
