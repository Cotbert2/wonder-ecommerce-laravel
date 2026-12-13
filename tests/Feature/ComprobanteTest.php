<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Mail\ComprobanteCompra;
use App\Models\Compra;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\CapturaLogs;
use Tests\TestCase;

class ComprobanteTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
    }

    public function test_a_purchase_queues_the_receipt_to_the_buyer_from_the_token(): void
    {
        Mail::fake();
        $cliente = User::factory()->create(['email' => 'ana@nexo.test']);
        $producto = $this->crearProducto();

        $this->actingAs($cliente, 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 2, 'direccion' => 'Calle Principal 123'])
            ->assertCreated();

        Mail::assertQueued(ComprobanteCompra::class, fn (ComprobanteCompra $correo) => $correo->hasTo('ana@nexo.test') && $correo->compra->is(Compra::query()->sole()));
        Mail::assertQueuedCount(1);
    }

    public function test_a_rejected_purchase_sends_no_receipt(): void
    {
        Mail::fake();
        $producto = $this->crearProducto(1);

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 5, 'direccion' => 'Calle Principal 123'])
            ->assertUnprocessable();

        Mail::assertNothingQueued();
    }

    public function test_the_receipt_shows_the_purchase_details(): void
    {
        $cliente = User::factory()->create(['name' => 'Ana Torres']);
        $compra = app(CompraService::class)->comprar($this->crearProducto(), $cliente, 2, 'Calle Principal 123');

        $correo = new ComprobanteCompra($compra);

        $correo->assertHasSubject('Comprobante de compra #'.$compra->id.' - Nexo');
        $correo->assertSeeInHtml('Hola, Ana Torres.');
        $correo->assertSeeInOrderInHtml(['Monitor', '2', '$1,250.50', 'Calle Principal 123', '$2,501.00']);
        $correo->assertSeeInHtml('no reemplaza a una factura electrónica');
    }

    public function test_the_purchase_survives_when_the_receipt_cannot_be_queued(): void
    {
        $this->capturarLogs();
        config(['queue.default' => 'database']);
        Schema::drop('jobs');
        $producto = $this->crearProducto();

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/productos/'.$producto->id.'/compras', ['cantidad' => 1, 'direccion' => 'Calle Principal 123'])
            ->assertCreated();

        $this->assertDatabaseCount('compras', 1);
        $this->assertSame('error', $this->registro('No se pudo poner en cola el comprobante de compra')->level);
    }

    private function crearProducto(int $stock = 5): Producto
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 1250.5;
        $producto->stock = $stock;
        $producto->save();

        return $producto;
    }
}
