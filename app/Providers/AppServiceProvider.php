<?php

namespace App\Providers;

use App\Support\SystemDate;
use Illuminate\Pagination\Paginator;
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

        // Mode uji tanggal: seluruh now()/today() memakai tanggal simulasi
        // bila diaktifkan lewat menu "Tanggal Sistem".
        SystemDate::apply();
    }
}
