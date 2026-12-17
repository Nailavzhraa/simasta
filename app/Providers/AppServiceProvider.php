<?php

namespace App\Providers;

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
        $this->app->make('hash')->extend('bcrypt', fn ($app) =>
            new \App\Hashing\UnifiedBcryptHasher($app['config']['hashing.bcrypt'] ?? [])
        );

        // Tampilan bawaan Laravel butuh Tailwind (tidak dipakai di sini), panah SVG-nya jadi raksasa.
        \Illuminate\Pagination\Paginator::defaultView('pagination.simasta');
        \Illuminate\Pagination\Paginator::defaultSimpleView('pagination.simasta');
    }
}
