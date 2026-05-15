<?php

namespace App\Services;

use App\DTOs\Auth\LoginDTO;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(LoginDTO $loginDTO): User
    {
        if (! Auth::attempt($loginDTO->toArray())) {
            throw ValidationException::withMessages([
                'email' => ['Credenciales incorrectas.'],
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        request()->session()->regenerate();

        return $user;
    }
}
