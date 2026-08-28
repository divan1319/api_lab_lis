<?php

namespace App\Providers;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Paciente;
use App\Models\ParametroConfig;
use App\Models\Resultado;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        /**
         * Mapa de relaciones para polimorfismo
         * Permite usar nombres cortos en las relaciones polimorficas.
         */
        Relation::enforceMorphMap([
            'user' => User::class,
            'estructura-examen' => EstructuraExamen::class,
            'item-catalogo' => ItemCatalogo::class,
            'parametro-config' => ParametroConfig::class,
            'orden' => Orden::class,
            'orden-detalle' => OrdenDetalle::class,
            'paciente' => Paciente::class,
            'resultado' => Resultado::class,
        ]);
    }
}
