<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeders_can_run_twice_without_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('productos', 8);
    }

    public function test_there_is_one_user_per_role_and_two_customers(): void
    {
        $this->seed();

        $this->assertSame(Rol::Administrador, User::query()->where('email', 'admin@nexo.test')->sole()->rol);
        $this->assertSame(Rol::Bodeguero, User::query()->where('email', 'bodega@nexo.test')->sole()->rol);
        $this->assertSame(2, User::query()->where('rol', Rol::Cliente)->count());
        $this->assertTrue(Hash::check('secreto123', User::query()->where('email', 'ana@nexo.test')->sole()->password));
    }
}
