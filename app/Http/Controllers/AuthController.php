<?php

namespace App\Http\Controllers;

use App\DTOs\Auth\LoginDTO;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $loginDTO = LoginDTO::fromArray($request->validated());

        $user = $this->authService->login($loginDTO);

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Inicio de sesión exitoso',
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        auth()->guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Sesión cerrada exitosamente',
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        $data = $this->authService->getAuthenticatedUserData($request->user());

        return response()->json($data);
    }
}
