<?php

namespace App\Providers;

use App\Database\PortalMySqlConnection;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\PriceAdjuster::class);

        // Esquema base cargado desde PHP, sin depender del programa `mysql` (ver PortalMySqlConnection).
        Connection::resolverFor('mysql', fn ($pdo, $database, $prefix, $config) => new PortalMySqlConnection($pdo, $database, $prefix, $config));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('cotizar', fn (User $user) => $user->puedeCotizar());
    }
}
