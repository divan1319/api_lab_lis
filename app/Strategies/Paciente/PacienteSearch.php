<?php

namespace App\Strategies\Paciente;

use App\Http\Resources\Pacientes\ObtenerPacienteBusquedaResource;
use App\Services\PacienteService;

class PacienteSearch implements PacienteStrategy {
    public function __construct(private readonly PacienteService $pacienteService)
    {
    }
    public function apply(array $data)
    {
        $pacientes = $this->pacienteService->get($data);

        return ObtenerPacienteBusquedaResource::collection($pacientes);
    }
}