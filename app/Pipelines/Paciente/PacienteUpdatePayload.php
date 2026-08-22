<?php

namespace App\Pipelines\Paciente;

use App\Models\Paciente;

class PacienteUpdatePayload
{
    public function __construct(
        public Paciente $paciente,
        public array $data
    ) {}
}
