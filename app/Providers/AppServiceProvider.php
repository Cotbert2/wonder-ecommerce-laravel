<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('comprar', fn (User $usuario) => $usuario->tieneRol(Rol::Cliente));
        Gate::define('registrar-productos', fn (User $usuario) => $usuario->tieneRol(Rol::Administrador));
    }
}
