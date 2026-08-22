<?php

namespace App\Factories;

use App\Strategies\Tecnico\TecnicoSearch;
use App\Strategies\Tecnico\TecnicoStrategy;
use App\Strategies\Tecnico\TecnicoTable;

class TecnicoFactory
{
    public static function make(?string $key): TecnicoStrategy
    {
        return match ($key) {
            'table' => app(TecnicoTable::class),
            'search' => app(TecnicoSearch::class),
            default => throw new \Exception('Método no encontrado'),
        };
    }
}
