<?php

namespace App\Pipelines\Paciente\Pipes;

use App\Pipelines\Paciente\PacienteUpdatePayload;
use Closure;
use Illuminate\Support\Facades\Hash;

class UpdateUserPasswordPipe
{
    public function handle(PacienteUpdatePayload $payload, Closure $next): mixed
    {
        $data = $payload->data;
        $paciente = $payload->paciente;
        $user = $paciente->user;

        if ($user && ! empty($data['password'])) {
            $user->update([
                'password' => Hash::make($data['password']),
            ]);
        }

        return $next($payload);
    }
}
