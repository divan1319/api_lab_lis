<?php

namespace App\Strategies\Paciente;

use App\Services\PacienteService;

class PacienteTable implements PacienteStrategy
{
    public function __construct(private readonly PacienteService $pacienteService)
    {
    }
    public function apply(array $data)
    {
        return $this->pacienteService->get($data);
    }
}