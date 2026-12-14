<?php

namespace Tests\Feature;

use App\Events\CompraRealizada;
use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResumenVentasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CompraRealizada::class]);
        Mail::fake();
    }

    public function test_administrators_get_totals_daily_sales_best_sellers_and_low_stock(): void
    {
        $this->travelTo('2026-12-13 12:00:00');
        $cliente = User::factory()->create();
        $monitor = $this->crearProducto('Monitor', 100, 10);
        $teclado = $this->crearProducto('Teclado', 20, 4);
        $this->crearProducto('Cable', 5, 0);
        $servicio = app(CompraService::class);

        $this->travelTo('2026-12-01 09:00:00');
        $servicio->comprar($monitor, $cliente, 1, 'Calle 1');
        $this->travelTo('2026-12-10 09:00:00');
        $servicio->comprar($teclado, $cliente, 2, 'Calle 2');
        $this->travelTo('2026-12-13 09:00:00');
        $servicio->comprar($monitor, $cliente, 3, 'Calle 3');
        $this->travelTo('2026-12-13 12:00:00');

        $this->actingAs(User::factory()->administrador()->create(), 'api')
            ->getJson('/api/ventas/resumen')
            ->assertOk()
            ->assertJsonPath('totales', ['compras' => 3, 'unidades' => 6, 'ingresos' => '440.00'])
            ->assertJsonCount(7, 'por_dia')
            ->assertJsonPath('por_dia.0', ['fecha' => '2026-12-07', 'compras' => 0, 'total' => '0.00'])
            ->assertJsonPath('por_dia.3', ['fecha' => '2026-12-10', 'compras' => 1, 'total' => '40.00'])
            ->assertJsonPath('por_dia.6', ['fecha' => '2026-12-13', 'compras' => 1, 'total' => '300.00'])
            ->assertJsonPath('mas_vendidos.0', ['producto' => 'Monitor', 'unidades' => 4, 'total' => '400.00'])
            ->assertJsonPath('mas_vendidos.1.producto', 'Teclado')
            ->assertJsonPath('stock_bajo.0.nombre', 'Cable')
            ->assertJsonPath('stock_bajo.1.nombre', 'Teclado');
    }

    public function test_an_order_counts_as_one_purchase_with_all_its_units(): void
    {
        $cliente = User::factory()->create();
        $mouse = $this->crearProducto('Mouse', 25, 10);
        $teclado = $this->crearProducto('Teclado', 45, 10);
        app(CompraService::class)->confirmarPedido($cliente, [$mouse->id => 2, $teclado->id => 1], 'Quito');
        app(CompraService::class)->comprar($mouse, $cliente, 1, 'Quito');

        $resumen = $this->actingAs(User::factory()->administrador()->create(), 'api')
            ->getJson('/api/ventas/resumen')
            ->assertOk()
            ->json();

        $this->assertSame(['compras' => 2, 'unidades' => 4, 'ingresos' => '120.00'], $resumen['totales']);
        $this->assertSame(['fecha' => now()->format('Y-m-d'), 'compras' => 2, 'total' => '120.00'], end($resumen['por_dia']));
        $this->assertSame(['producto' => 'Mouse', 'unidades' => 3, 'total' => '75.00'], $resumen['mas_vendidos'][0]);
    }

    public function test_only_administrators_can_see_the_sales_summary(): void
    {
        foreach ([User::factory()->create(), User::factory()->bodeguero()->create()] as $usuario) {
            $this->actingAs($usuario, 'api')->getJson('/api/ventas/resumen')->assertForbidden();
        }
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
