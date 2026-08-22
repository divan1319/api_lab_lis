<?php

namespace App\Pipelines\Paciente\Pipes;

use App\Models\User;
use App\Pipelines\Paciente\PacienteStorePayload;
use Closure;
use Illuminate\Support\Facades\Hash;

class CreateUserAccountPipe
{
    public function handle(PacienteStorePayload $payload, Closure $next): mixed
    {
        $data = $payload->data;
        $fullName = trim(($data['nombres'] ?? '').' '.($data['apellidos'] ?? ''));

        $user = User::create([
            'name' => $fullName,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $payload->user = $user;

        return $next($payload);
    }
}
