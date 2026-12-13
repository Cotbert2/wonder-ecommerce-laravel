<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimientoStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_movement_belongs_to_its_product_and_user(): void
    {
        $producto = new Producto;
        $producto->nombre = 'Monitor';
        $producto->descripcion = 'Monitor de escritorio';
        $producto->precio = 100;
        $producto->stock = 5;
        $producto->save();
        $bodeguero = User::factory()->bodeguero()->create();

        $movimiento = new MovimientoStock;
        $movimiento->producto_id = $producto->id;
        $movimiento->user_id = $bodeguero->id;
        $movimiento->tipo = TipoMovimiento::Reposicion;
        $movimiento->cantidad = 3;
        $movimiento->stock_resultante = 8;
        $movimiento->motivo = 'Llegada de proveedor';
        $movimiento->save();

        $guardado = $producto->movimientos()->sole();
        $this->assertSame(TipoMovimiento::Reposicion, $guardado->tipo);
        $this->assertSame('Reposición', $guardado->tipo->etiqueta());
        $this->assertTrue($guardado->usuario->is($bodeguero));
        $this->assertNull($guardado->compra);
    }
}
