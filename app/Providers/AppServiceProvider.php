<?php

namespace App\Providers;

use App\Models\Berkas;
use App\Models\Pendaftaran;
use App\Policies\BerkasPolicy;
use App\Policies\PendaftaranPolicy;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Pendaftaran::class, PendaftaranPolicy::class);
        Gate::policy(Berkas::class, BerkasPolicy::class);
    }
}
