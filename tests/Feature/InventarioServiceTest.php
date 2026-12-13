<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Events\StockAjustado;
use App\Exceptions\CantidadInvalidaException;
use App\Exceptions\DatoObligatorioException;
use App\Exceptions\RetiroExcedeStockException;
use App\Exceptions\StockMaximoExcedidoException;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\CapturaLogs;
use Tests\TestCase;

class InventarioServiceTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    private InventarioService $inventario;

    private User $bodeguero;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([StockAjustado::class]);
        $this->capturarLogs();
        $this->inventario = app(InventarioService::class);
        $this->bodeguero = User::factory()->bodeguero()->create();
    }

    public function test_restocking_adds_units_and_records_the_movement(): void
    {
        $producto = $this->crearProducto(5);

        $movimiento = $this->inventario->reponer($producto, $this->bodeguero, 3, '  Llegada de proveedor  ');

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 8]);
        $this->assertSame(TipoMovimiento::Reposicion, $movimiento->tipo);
        $this->assertSame(8, $movimiento->stock_resultante);
        $this->assertSame('Llegada de proveedor', $movimiento->motivo);
        $this->assertSame($this->bodeguero->id, $movimiento->user_id);
        $this->assertSame('info', $this->registro('Stock repuesto')->level);
        Event::assertDispatched(StockAjustado::class, fn (StockAjustado $evento) => $evento->productoId === $producto->id && $evento->stock === 8);
    }

    public function test_withdrawing_removes_units_and_records_the_movement(): void
    {
        $producto = $this->crearProducto(5);

        $movimiento = $this->inventario->retirar($producto, $this->bodeguero, 2, 'Unidad dañada');

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);
        $this->assertSame(TipoMovimiento::Retiro, $movimiento->tipo);
        $this->assertSame(3, $movimiento->stock_resultante);
        $this->assertNotNull($this->registro('Stock retirado'));
    }

    public function test_a_withdrawal_cannot_exceed_the_stock(): void
    {
        $producto = $this->crearProducto(1);

        try {
            $this->inventario->retirar($producto, $this->bodeguero, 2, 'Unidad dañada');
            $this->fail('El retiro debe rechazarse.');
        } catch (RetiroExcedeStockException $e) {
            $this->assertSame('No se puede retirar más de lo disponible, queda 1 unidad', $e->getMessage());
        }

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 1]);
        $this->assertDatabaseCount('movimientos_stock', 0);
        $this->assertSame('warning', $this->registro('Ajuste de stock rechazado: retiro mayor al stock')->level);
        Event::assertNotDispatched(StockAjustado::class);
    }

    public function test_the_quantity_must_be_positive_and_the_reason_is_required(): void
    {
        $producto = $this->crearProducto(5);

        try {
            $this->inventario->reponer($producto, $this->bodeguero, 0, 'Llegada de proveedor');
            $this->fail('La cantidad cero debe rechazarse.');
        } catch (CantidadInvalidaException) {
        }

        try {
            $this->inventario->retirar($producto, $this->bodeguero, 1, '   ');
            $this->fail('El motivo vacío debe rechazarse.');
        } catch (DatoObligatorioException $e) {
            $this->assertSame('El campo motivo es obligatorio', $e->getMessage());
        }

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_restocking_cannot_overflow_the_stock_column(): void
    {
        $producto = $this->crearProducto(InventarioService::STOCK_MAXIMO - 1);

        $this->expectException(StockMaximoExcedidoException::class);

        $this->inventario->reponer($producto, $this->bodeguero, 2, 'Llegada de proveedor');
    }

    public function test_the_stock_change_is_rolled_back_when_the_movement_cannot_be_saved(): void
    {
        $producto = $this->crearProducto(5);
        Event::listen('eloquent.creating: '.MovimientoStock::class, function (): void {
            throw new RuntimeException('Falla simulada');
        });

        try {
            $this->inventario->reponer($producto, $this->bodeguero, 3, 'Llegada de proveedor');
            $this->fail('La falla simulada debe interrumpir el ajuste.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 5]);
        $this->assertNull($this->registro('Stock repuesto'));
        Event::assertNotDispatched(StockAjustado::class);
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
