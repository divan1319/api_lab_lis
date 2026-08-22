<?php

namespace App\Factories;

use App\Strategies\Paciente\PacienteSearch;
use App\Strategies\Paciente\PacienteStrategy;
use App\Strategies\Paciente\PacienteTable;

class PacienteFactory
{
    public static function make(?string $key): PacienteStrategy
    {
        return match ($key) {
            'table' => app(PacienteTable::class),
            'search' => app(PacienteSearch::class),
            default => throw new \Exception('Método no encontrado'),
        };
    }
}
