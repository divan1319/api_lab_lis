<?php

namespace App\Factories;

use App\Strategies\Secretaria\SecretariaSearch;
use App\Strategies\Secretaria\SecretariaStrategy;
use App\Strategies\Secretaria\SecretariaTable;

class SecretariaFactory
{
    public static function make(?string $key): SecretariaStrategy
    {
        return match ($key) {
            'table' => app(SecretariaTable::class),
            'search' => app(SecretariaSearch::class),
            default => throw new \Exception('Método no encontrado'),
        };
    }
}
