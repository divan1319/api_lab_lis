<?php

namespace App\Http\Controllers;

use App\DTOs\Auth\LoginDTO;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $loginDTO = LoginDTO::fromArray($request->validated());

            Log::info('login', ['login' => $loginDTO]);

            $user = $this->authService->login($loginDTO);

            $request->session()->regenerate();

            return response()->json([
                'message' => 'Inicio de sesión exitoso',
                'user' => $user,
            ]);
        } catch (ValidationException $ex) {
            return response()->json([
                'message' => $ex->getMessage(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error($th->getMessage());

            return response()->json([
                'message' => 'Error al iniciar sesión',
            ], 500);
        }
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
        try {
            $userId = $request->user()->id;
            $data = Cache::remember("user_data_{$userId}", 7200, function () use ($request) {
                return $this->authService->getAuthenticatedUserData($request->user());
            });

            return response()->json($data, 200);

        } catch (\Throwable $th) {

            return response()->json([
                'message' => 'Error al obtener el usuario',
            ], 500);
        }
    }
}
