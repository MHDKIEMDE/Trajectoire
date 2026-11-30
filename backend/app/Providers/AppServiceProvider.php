<?php

namespace App\Providers;

use App\Services\ModulesDormants;
use App\Services\Reglages;
use App\Services\SeuilService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // SeuilService résolu par le conteneur = mode d'arrondi réglé dans l'admin (§8.2, point ouvert n° 2).
        // `new SeuilService(...)` reste possible (tests unitaires, calculs à mode explicite).
        $this->app->bind(
            SeuilService::class,
            fn ($app): SeuilService => new SeuilService($app->make(Reglages::class)->modeArrondi()),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ModulesDormants::declarer();
    }
}
