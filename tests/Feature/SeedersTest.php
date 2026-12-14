<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Producto;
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

        $this->assertDatabaseCount('users', 16);
        $this->assertDatabaseCount('productos', 8);
        $this->assertDatabaseCount('imagenes_producto', 21);
    }

    public function test_every_demo_product_has_at_least_two_photos(): void
    {
        $this->seed();

        foreach (Producto::query()->with('imagenes')->get() as $producto) {
            $this->assertGreaterThanOrEqual(2, $producto->imagenes->count(), $producto->nombre);
            $this->assertSame(range(0, $producto->imagenes->count() - 1), $producto->imagenes->pluck('orden')->all());

            foreach ($producto->imagenes as $imagen) {
                $this->assertStringStartsWith('https://images.pexels.com/photos/', $imagen->url);
            }
        }
    }

    public function test_every_team_member_has_one_subaddressed_account_per_role(): void
    {
        $this->seed();

        foreach (['lamontufar', 'mjgarcia14', 'dcguerra2', 'latipan10'] as $usuario) {
            foreach (Rol::cases() as $rol) {
                $cuenta = User::query()->where('email', "{$usuario}+{$rol->value}@espe.edu.ec")->sole();
                $this->assertSame($rol, $cuenta->rol);
                $this->assertTrue(Hash::check('secreto123', $cuenta->password));
            }
        }

        $this->assertSame('Diana Carolina Guerra Coronel', User::query()->where('email', 'dcguerra2+cliente@espe.edu.ec')->value('name'));
        $this->assertSame(3, User::query()->where('email', 'like', 'lamontufar+%@espe.edu.ec')->count());
    }

    public function test_the_demo_accounts_keep_their_roles(): void
    {
        $this->seed();

        $this->assertSame(Rol::Administrador, User::query()->where('email', 'admin@nexo.test')->sole()->rol);
        $this->assertSame(Rol::Bodeguero, User::query()->where('email', 'bodega@nexo.test')->sole()->rol);
        $this->assertSame(6, User::query()->where('rol', Rol::Cliente)->count());
        $this->assertTrue(Hash::check('secreto123', User::query()->where('email', 'ana@nexo.test')->sole()->password));
    }
}
