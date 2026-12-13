<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Keyed by account and IP so switching accounts during a demo does not lock everyone out.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));

        Gate::define('comprar', fn (User $usuario) => $usuario->tieneRol(Rol::Cliente));
        Gate::define('registrar-productos', fn (User $usuario) => $usuario->tieneRol(Rol::Administrador));
        Gate::define('ajustar-stock', fn (User $usuario) => $usuario->tieneRol(Rol::Bodeguero));
        Gate::define('ver-ventas', fn (User $usuario) => $usuario->tieneRol(Rol::Administrador));
        Gate::define('consultar-inventario', fn (User $usuario) => $usuario->tieneRol(Rol::Bodeguero, Rol::Administrador));
    }
}
