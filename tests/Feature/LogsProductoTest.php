<?php

namespace Tests\Feature;

use App\Events\ProductoCreado;
use App\Exceptions\PrecioInvalidoException;
use App\Services\ProductoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\CapturaLogs;
use Tests\TestCase;

class LogsProductoTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ProductoCreado::class]);
        $this->capturarLogs();
    }

    public function test_a_registered_product_is_logged_with_its_data(): void
    {
        app(ProductoService::class)->crear('Monitor', 'Monitor de escritorio', 150.0, 4);

        $registro = $this->registro('Producto registrado');
        $this->assertNotNull($registro);
        $this->assertSame('info', $registro->level);
        $this->assertSame(['nombre' => 'Monitor', 'precio' => 150.0, 'stock' => 4], array_diff_key($registro->context, ['producto' => true]));
    }

    public function test_a_rejected_product_is_logged_as_a_warning_before_the_exception(): void
    {
        try {
            app(ProductoService::class)->crear('Monitor', 'Monitor de escritorio', 0.0, 4);
            $this->fail('El precio cero debe rechazarse.');
        } catch (PrecioInvalidoException) {
        }

        $registro = $this->registro('Producto rechazado: precio inválido');
        $this->assertNotNull($registro);
        $this->assertSame('warning', $registro->level);
        $this->assertSame(0.0, $registro->context['precio']);
        $this->assertNull($this->registro('Producto registrado'));
    }
}
