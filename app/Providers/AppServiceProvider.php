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
        Gate::define('ajustar-stock', fn (User $usuario) => $usuario->tieneRol(Rol::Bodeguero));
        Gate::define('ver-ventas', fn (User $usuario) => $usuario->tieneRol(Rol::Administrador));
        Gate::define('consultar-inventario', fn (User $usuario) => $usuario->tieneRol(Rol::Bodeguero, Rol::Administrador));
    }
}
