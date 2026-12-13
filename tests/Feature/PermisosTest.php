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

    public function test_only_administrators_can_register_products(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->administrador()->make())->allows('registrar-productos'));
        $this->assertFalse(Gate::forUser(User::factory()->bodeguero()->make())->allows('registrar-productos'));
        $this->assertFalse(Gate::forUser(User::factory()->make())->allows('registrar-productos'));
    }
}
