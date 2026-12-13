<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_user_is_a_customer_by_default(): void
    {
        $usuario = User::query()->create(['name' => 'Ana', 'email' => 'ana@ejemplo.test', 'password' => 'secreto123']);

        $this->assertSame(Rol::Cliente, $usuario->fresh()->rol);
    }

    public function test_the_role_cannot_be_mass_assigned(): void
    {
        $usuario = User::query()->create(['name' => 'Ana', 'email' => 'ana@ejemplo.test', 'password' => 'secreto123', 'rol' => 'administrador']);

        $this->assertSame(Rol::Cliente, $usuario->fresh()->rol);
    }

    public function test_tiene_rol_checks_any_of_the_given_roles(): void
    {
        $bodeguero = User::factory()->bodeguero()->make();

        $this->assertTrue($bodeguero->tieneRol(Rol::Bodeguero, Rol::Administrador));
        $this->assertFalse($bodeguero->tieneRol(Rol::Cliente));
    }
}
