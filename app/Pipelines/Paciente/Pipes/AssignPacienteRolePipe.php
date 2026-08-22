<?php

namespace App\Pipelines\Paciente\Pipes;

use App\Models\Role;
use App\Pipelines\Paciente\PacienteStorePayload;
use Closure;

class AssignPacienteRolePipe
{
    public function handle(PacienteStorePayload $payload, Closure $next): mixed
    {
        $role = Role::firstOrCreate(
            ['slug' => 'paciente'],
            [
                'name' => 'Paciente',
                'description' => 'Paciente del sistema',
                'is_active' => true,
            ]
        );

        $payload->user->roles()->syncWithoutDetaching([$role->id]);

        return $next($payload);
    }
}
