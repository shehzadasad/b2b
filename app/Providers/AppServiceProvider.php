<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\OdooService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(OdooService::class, function ($app) {
            return new OdooService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
