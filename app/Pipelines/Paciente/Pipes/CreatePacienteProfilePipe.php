<?php

namespace App\Pipelines\Paciente\Pipes;

use App\Models\Paciente;
use App\Pipelines\Paciente\PacienteStorePayload;
use Closure;

class CreatePacienteProfilePipe
{
    public function handle(PacienteStorePayload $payload, Closure $next): mixed
    {
        $data = $payload->data;

        $paciente = Paciente::create([
            'user_id' => $payload->user->id,
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'fecha_nacimiento' => $data['fecha_nacimiento'],
            'genero' => $data['genero'],
            'dui' => $data['dui'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'email' => $data['email'],
            'direccion' => $data['direccion'] ?? null,
            'activo' => $data['activo'] ?? true,
        ]);

        $payload->paciente = $paciente;

        return $next($payload);
    }
}
