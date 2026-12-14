<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\MovimientoStock;
use App\Models\Pedido;
use App\Models\Producto;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_week_is_consistent_with_the_stock(): void
    {
        $this->travelTo('2026-12-13 20:00:00');
        $this->seed(DatabaseSeeder::class);
        $stockInicial = Producto::query()->pluck('stock', 'nombre');

        $this->seed(DemoSeeder::class);

        $this->assertSame(13, Compra::query()->count());
        $this->assertSame(16, MovimientoStock::query()->count());
        $pedido = Pedido::query()->sole();
        $this->assertSame('ana@nexo.test', $pedido->usuario->email);
        $this->assertSame(['Monitor Samsung', 'Teclado Logitech', 'Mouse Logitech'], $pedido->lineas->map->producto->pluck('nombre')->all());
        $this->assertSame('220.00', $pedido->total());
        $this->assertSame('2026-12-12 20:15:00', $pedido->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-07 09:15:00', MovimientoStock::query()->oldest('id')->first()->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-13 09:00:00', Compra::query()->latest('id')->first()->created_at->format('Y-m-d H:i:s'));

        foreach (Producto::query()->with('movimientos')->get() as $producto) {
            $saldo = $producto->movimientos->sum(fn (MovimientoStock $movimiento) => $movimiento->tipo->value === 'reposicion' ? $movimiento->cantidad : -$movimiento->cantidad);
            $this->assertSame($stockInicial[$producto->nombre] + $saldo, $producto->stock, $producto->nombre);
        }

        $this->assertSame(3, Producto::query()->where('nombre', 'SSD Kingston')->value('stock'));
    }

    public function test_reiniciar_asks_for_confirmation_and_can_be_cancelled(): void
    {
        $this->artisan('tienda:reiniciar')
            ->expectsConfirmation('Se borrarán todos los datos y se cargará una semana de demostración. ¿Continuar?', 'no')
            ->expectsOutput('Operación cancelada')
            ->assertExitCode(1);
    }
}
