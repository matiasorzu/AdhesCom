<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Rutas públicas que escriben: siempre por IP, aunque haya sesión iniciada.
        RateLimiter::for('publico', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Consultas públicas de solo lectura.
        RateLimiter::for('consulta', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
    }
}
