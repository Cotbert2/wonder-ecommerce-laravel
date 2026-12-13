<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Events\StockAjustado;
use App\Mail\AlertaStockBajo;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AlertaStockTest extends TestCase
{
    use RefreshDatabase;

    private User $bodeguero;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class, StockAjustado::class]);
        Mail::fake();
        $this->bodeguero = User::factory()->bodeguero()->create(['email' => 'bodega@nexo.test']);
        User::factory()->bodeguero()->create(['email' => 'bodega2@nexo.test']);
        User::factory()->administrador()->create(['email' => 'admin@nexo.test']);
    }

    public function test_a_sale_that_crosses_the_threshold_alerts_every_warehouse_user(): void
    {
        $producto = $this->crearProducto(4);

        app(CompraService::class)->comprar($producto, User::factory()->create(), 1, 'Calle Principal 123');

        Mail::assertQueued(AlertaStockBajo::class, 2);
        Mail::assertQueued(AlertaStockBajo::class, fn (AlertaStockBajo $correo) => $correo->hasTo('bodega@nexo.test') && $correo->stock === 3);
        Mail::assertQueued(AlertaStockBajo::class, fn (AlertaStockBajo $correo) => $correo->hasTo('bodega2@nexo.test'));
        Mail::assertNotQueued(AlertaStockBajo::class, fn (AlertaStockBajo $correo) => $correo->hasTo('admin@nexo.test'));
    }

    public function test_sales_already_below_the_threshold_do_not_alert_again(): void
    {
        $producto = $this->crearProducto(3);

        app(CompraService::class)->comprar($producto, User::factory()->create(), 1, 'Calle Principal 123');

        Mail::assertNotQueued(AlertaStockBajo::class);
    }

    public function test_a_withdrawal_that_crosses_the_threshold_alerts_but_a_restock_does_not(): void
    {
        $producto = $this->crearProducto(10);
        $inventario = app(InventarioService::class);

        $inventario->reponer($producto, $this->bodeguero, 5, 'Llegada de proveedor');
        Mail::assertNotQueued(AlertaStockBajo::class);

        $inventario->retirar($producto, $this->bodeguero, 14, 'Unidades dañadas');
        Mail::assertQueued(AlertaStockBajo::class, fn (AlertaStockBajo $correo) => $correo->stock === 1);
    }

    public function test_the_alert_names_the_product_and_the_units_left(): void
    {
        $correo = new AlertaStockBajo($this->crearProducto(1), 1);

        $correo->assertHasSubject('Stock bajo: Monitor - Nexo');
        $correo->assertSeeInHtml('bajó a <strong>1 unidad</strong>', false);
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
