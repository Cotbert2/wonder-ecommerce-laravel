<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;

class EquipoSeeder extends Seeder
{
    public function run(): void
    {
        $integrantes = [
            'lamontufar@espe.edu.ec' => 'Luis Alejandro Montúfar Calvache',
            'mjgarcia14@espe.edu.ec' => 'Mateo Jaren Garcia Galarza',
            'dcguerra2@espe.edu.ec' => 'Diana Carolina Guerra Coronel',
            'latipan10@espe.edu.ec' => 'Leonel Alejandro Tipan Quinto',
        ];

        foreach ($integrantes as $correo => $nombre) {
            [$usuario, $dominio] = explode('@', $correo);

            // Subaddressing (user+role@domain) gives each member one account per role on a single inbox.
            foreach (Rol::cases() as $rol) {
                $cuenta = User::query()->firstOrNew(['email' => "{$usuario}+{$rol->value}@{$dominio}"]);
                $cuenta->forceFill(['name' => $nombre, 'password' => 'secreto123', 'rol' => $rol])->save();
            }
        }
    }
}
