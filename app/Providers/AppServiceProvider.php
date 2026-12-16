<?php

namespace App\Providers;

use App\Services\OjsOperator;
use Illuminate\Support\Facades\Auth;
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
        Auth::viaRequest('ojs', fn ($request) => app(OjsOperator::class)->current($request));
        Gate::define('manage-ojs', fn ($user) => (bool) $user->is_admin);
        //
    }
}
