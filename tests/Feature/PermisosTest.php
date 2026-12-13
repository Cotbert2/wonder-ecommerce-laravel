<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_customers_can_buy(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->make())->allows('comprar'));
        $this->assertFalse(Gate::forUser(User::factory()->administrador()->make())->allows('comprar'));
        $this->assertFalse(Gate::forUser(User::factory()->bodeguero()->make())->allows('comprar'));
    }

    public function test_only_warehouse_staff_can_adjust_stock(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->bodeguero()->make())->allows('ajustar-stock'));
        $this->assertFalse(Gate::forUser(User::factory()->administrador()->make())->allows('ajustar-stock'));
        $this->assertFalse(Gate::forUser(User::factory()->make())->allows('ajustar-stock'));
    }

    public function test_warehouse_staff_and_administrators_can_read_the_inventory(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->bodeguero()->make())->allows('consultar-inventario'));
        $this->assertTrue(Gate::forUser(User::factory()->administrador()->make())->allows('consultar-inventario'));
        $this->assertFalse(Gate::forUser(User::factory()->make())->allows('consultar-inventario'));
    }

    public function test_only_administrators_can_register_products(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->administrador()->make())->allows('registrar-productos'));
        $this->assertFalse(Gate::forUser(User::factory()->bodeguero()->make())->allows('registrar-productos'));
        $this->assertFalse(Gate::forUser(User::factory()->make())->allows('registrar-productos'));
    }
}
