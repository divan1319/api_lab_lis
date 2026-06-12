<?php

namespace App\Providers;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\ParametroConfig;
use App\Models\PerfilContenido;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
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
            if ($user->hasRole('super-admin')) {
                return true;
            }

            if ($user->hasPermission($ability)) {
                return true;
            }
        });

        /**
         * Mapa de relaciones para polimorfismo
         * Permite usar nombres cortos en las relaciones polimorficas.
         */
        Relation::enforceMorphMap([
            'user'              => User::class,
            'estructura-examen' => EstructuraExamen::class,
            'item-catalogo'     => ItemCatalogo::class,
            'parametro-config'  => ParametroConfig::class,
            'perfil-contenido'  => PerfilContenido::class
        ]);
    }
}
