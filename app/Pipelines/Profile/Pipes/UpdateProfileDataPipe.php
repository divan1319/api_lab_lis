<?php

namespace App\Pipelines\Profile\Pipes;

use App\Http\Resources\Pacientes\PacienteResource;
use App\Pipelines\Profile\ProfileUpdatePayload;
use App\Services\PacienteService;
use App\Services\UserByRoleService;
use Closure;

class UpdateProfileDataPipe
{
    public function __construct(
        private readonly UserByRoleService $userByRoleService,
        private readonly PacienteService $pacienteService
    ) {}

    public function handle(ProfileUpdatePayload $payload, Closure $next): mixed
    {
        $user = $payload->user;
        $data = $payload->data;

        if ($user->hasRole('paciente') && $user->paciente) {
            $paciente = $this->pacienteService->update($user->paciente, $data);
            $payload->result = new PacienteResource($paciente);
        } else {
            $payload->result = $this->userByRoleService->update($user, $data);
        }

        return $next($payload);
    }
}
