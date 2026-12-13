<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            ['admin@nexo.test', 'Administración Nexo', Rol::Administrador],
            ['bodega@nexo.test', 'Bodega Nexo', Rol::Bodeguero],
            ['ana@nexo.test', 'Ana Torres', Rol::Cliente],
            ['luis@nexo.test', 'Luis Mena', Rol::Cliente],
        ];

        foreach ($usuarios as [$email, $nombre, $rol]) {
            $usuario = User::query()->firstOrNew(['email' => $email]);
            $usuario->forceFill(['name' => $nombre, 'password' => 'secreto123', 'rol' => $rol])->save();
        }
    }
}
