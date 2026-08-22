<?php

namespace App\Pipelines\Paciente\Pipes;

use App\Pipelines\Paciente\PacienteUpdatePayload;
use Closure;

class UpdatePacienteProfilePipe
{
    public function handle(PacienteUpdatePayload $payload, Closure $next): mixed
    {
        $data = $payload->data;
        $paciente = $payload->paciente;

        $fillable = [
            'nombres',
            'apellidos',
            'fecha_nacimiento',
            'genero',
            'dui',
            'telefono',
            'email',
            'direccion',
            'activo',
        ];

        $updateData = array_intersect_key($data, array_flip($fillable));

        if (! empty($updateData)) {
            $paciente->update($updateData);
        }

        return $next($payload);
    }
}
