<?php

namespace App\Pipelines\Paciente;

use App\Models\Paciente;
use App\Models\User;

class PacienteStorePayload
{
    public function __construct(
        public array $data,
        public ?User $user = null,
        public ?Paciente $paciente = null
    ) {}
}
