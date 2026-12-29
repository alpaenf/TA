<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Pelanggan;
use App\Observers\PelangganObserver;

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
        Pelanggan::observe(PelangganObserver::class);
    }
}
