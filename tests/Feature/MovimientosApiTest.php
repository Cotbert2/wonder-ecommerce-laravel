<?php

namespace Tests\Feature;

use App\Events\StockAjustado;
use App\Models\Producto;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\CapturaLogs;
use Tests\TestCase;

class MovimientosApiTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    private User $bodeguero;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([StockAjustado::class]);
        $this->bodeguero = User::factory()->bodeguero()->create(['name' => 'Bodega Nexo']);
    }

    public function test_the_history_is_filtered_by_whole_local_days(): void
    {
        $monitor = $this->crearProducto('Monitor');
        $this->ajustarEn('2026-12-01 23:59:00', $monitor, 'Fuera del rango');
        $this->ajustarEn('2026-12-02 00:00:00', $monitor, 'Inicio del rango');
        $this->ajustarEn('2026-12-03 23:59:59', $monitor, 'Fin del rango');
        $this->ajustarEn('2026-12-04 00:00:00', $monitor, 'Después del rango');

        $this->actingAs($this->bodeguero, 'api')
            ->getJson('/api/movimientos?desde=2026-12-02&hasta=2026-12-03')
            ->assertOk()
            ->assertJsonCount(2, 'movimientos')
            ->assertJsonPath('movimientos.0.motivo', 'Fin del rango')
            ->assertJsonPath('movimientos.1.motivo', 'Inicio del rango')
            ->assertJsonPath('movimientos.0.responsable', 'Bodega Nexo')
            ->assertJsonPath('movimientos.0.tipo_etiqueta', 'Reposición');
    }

    public function test_the_history_can_be_filtered_by_product_and_sorted_oldest_first(): void
    {
        $monitor = $this->crearProducto('Monitor');
        $teclado = $this->crearProducto('Teclado');
        $this->ajustarEn('2026-12-01 10:00:00', $monitor, 'Primero');
        $this->ajustarEn('2026-12-02 10:00:00', $teclado, 'Otro producto');
        $this->ajustarEn('2026-12-03 10:00:00', $monitor, 'Último');

        $this->actingAs($this->bodeguero, 'api')
            ->getJson('/api/movimientos?producto_id='.$monitor->id.'&orden=antiguos')
            ->assertOk()
            ->assertJsonCount(2, 'movimientos')
            ->assertJsonPath('movimientos.0.motivo', 'Primero')
            ->assertJsonPath('movimientos.1.motivo', 'Último');
    }

    public function test_invalid_filters_are_rejected_with_422(): void
    {
        foreach ([
            'desde=13-12-2026',
            'desde=2026-12-10&hasta=2026-12-01',
            'producto_id=999',
            'orden=alfabetico',
        ] as $filtro) {
            $this->actingAs($this->bodeguero, 'api')->getJson('/api/movimientos?'.$filtro)->assertUnprocessable();
        }

        $this->actingAs($this->bodeguero, 'api')
            ->getJson('/api/movimientos?desde=2026-12-10&hasta=2026-12-01')
            ->assertJsonPath('errors.hasta.0', 'La fecha final no puede ser anterior a la fecha inicial.');
    }

    public function test_the_history_downloads_as_a_utf8_csv_with_the_same_filters(): void
    {
        $this->capturarLogs();
        $monitor = $this->crearProducto('Monitor ñandú');
        $this->ajustarEn('2026-12-01 10:00:00', $monitor, 'Fuera del rango');
        $this->ajustarEn('2026-12-02 10:30:00', $monitor, 'Llegada de proveedor, lote 7');

        $respuesta = $this->actingAs($this->bodeguero, 'api')
            ->get('/api/movimientos/exportar?desde=2026-12-02&hasta=2026-12-02')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload();

        $lineas = explode("\n", trim($respuesta->streamedContent()));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $lineas[0]);
        $this->assertSame('Fecha,Producto,Tipo,Cantidad,"Stock resultante",Motivo,Responsable', substr($lineas[0], 3));
        $this->assertCount(2, $lineas);
        $this->assertSame('"2026-12-02 10:30:00","Monitor ñandú",Reposición,1,7,"Llegada de proveedor, lote 7","Bodega Nexo"', $lineas[1]);
        $this->assertSame(1, $this->registro('Historial de inventario exportado')->context['filas']);
    }

    public function test_the_csv_neutralizes_cells_that_look_like_formulas(): void
    {
        $producto = $this->crearProducto('=HYPERLINK("http://ejemplo.invalido","clic")');
        app(InventarioService::class)->reponer($producto, $this->bodeguero, 1, '+SUM(A1:A9)');
        app(InventarioService::class)->reponer($producto, $this->bodeguero, 1, '@cmd');

        $contenido = $this->actingAs($this->bodeguero, 'api')->get('/api/movimientos/exportar')->streamedContent();

        $this->assertStringContainsString('"\'=HYPERLINK(""http://ejemplo.invalido"",""clic"")"', $contenido);
        $this->assertStringContainsString("'+SUM(A1:A9)", $contenido);
        $this->assertStringContainsString("'@cmd", $contenido);
        $this->assertStringNotContainsString(',=HYPERLINK', $contenido);
    }

    public function test_customers_cannot_export_the_history(): void
    {
        $this->actingAs(User::factory()->create(), 'api')->get('/api/movimientos/exportar')->assertForbidden();
    }

    public function test_administrators_can_read_the_history_but_customers_cannot(): void
    {
        $this->actingAs(User::factory()->administrador()->create(), 'api')->getJson('/api/movimientos')->assertOk();
        $this->actingAs(User::factory()->create(), 'api')->getJson('/api/movimientos')->assertForbidden();
        auth('api')->forgetUser();
        $this->getJson('/api/movimientos')->assertUnauthorized();
    }

    private function ajustarEn(string $fecha, Producto $producto, string $motivo): void
    {
        $this->travelTo($fecha);
        app(InventarioService::class)->reponer($producto, $this->bodeguero, 1, $motivo);
        $this->travelBack();
    }

    private function crearProducto(string $nombre): Producto
    {
        $producto = new Producto;
        $producto->nombre = $nombre;
        $producto->descripcion = 'Equipo de prueba';
        $producto->precio = 100;
        $producto->stock = 5;
        $producto->save();

        return $producto;
    }
}
