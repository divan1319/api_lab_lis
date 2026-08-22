<?php

namespace App\Pipelines\Paciente\Pipes;

use App\Pipelines\Paciente\PacienteUpdatePayload;
use Closure;

class SyncUserDataPipe
{
    public function handle(PacienteUpdatePayload $payload, Closure $next): mixed
    {
        $data = $payload->data;
        $paciente = $payload->paciente;
        $user = $paciente->user;

        if ($user) {
            $userData = [];

            if (isset($data['nombres']) || isset($data['apellidos'])) {
                $nombres = $data['nombres'] ?? $paciente->nombres;
                $apellidos = $data['apellidos'] ?? $paciente->apellidos;
                $userData['name'] = trim("{$nombres} {$apellidos}");
            }

            if (isset($data['email'])) {
                $userData['email'] = $data['email'];
            }

            if (! empty($userData)) {
                $user->update($userData);
            }
        }

        return $next($payload);
    }
}
