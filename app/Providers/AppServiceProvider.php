<?php

namespace App\Providers;

use Illuminate\Auth\Access\Response;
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
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('admin', 'super-admin')) {
                return true;
            }

            if ($user->hasPermission($ability)) {
                return true;
            }

            return Response::deny('No cuentas con los permisos necesarios para realizar esta acción.');
        });

    }
}
