<?php

namespace App\Http\Controllers;

use App\Factories\SecretariaFactory;
use App\Http\Requests\StoreSecretariaRequest;
use App\Http\Requests\UpdateSecretariaRequest;
use App\Models\User;
use App\Services\UserByRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SecretariaController extends Controller implements HasMiddleware
{
    /**
     * Cada acción requiere el permiso 'secretarias.*' correspondiente.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:secretarias.view', only: ['index', 'show']),
            new Middleware('can:secretarias.create', only: ['store']),
            new Middleware('can:secretarias.edit', only: ['update']),
            new Middleware('can:secretarias.delete', only: ['destroy']),
        ];
    }

    public function __construct(
        private readonly UserByRoleService $userByRoleService
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);
            $key = $request->query('key', null);
            $search = $request->query('search', null);

            $strategy = SecretariaFactory::make(key: $key);

            $secretarias = $strategy->apply([
                'paginado' => $paginado,
                'perPage' => $perPage,
                'search' => $search,
            ]);

            return response()->json($secretarias, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(StoreSecretariaRequest $request): JsonResponse
    {
        try {
            $secretaria = $this->userByRoleService->store([
                ...$request->validated(),
                'roleSlug' => 'secretaria',
            ]);

            return response()->json($secretaria, 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function show(User $secretaria): JsonResponse
    {
        try {
            return response()->json($secretaria->load('roles'), 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function update(UpdateSecretariaRequest $request, User $secretaria): JsonResponse
    {
        try {
            $updated = $this->userByRoleService->update($secretaria, $request->validated());

            return response()->json($updated, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function destroy(User $secretaria): JsonResponse
    {
        try {
            $this->userByRoleService->destroy($secretaria);

            return response()->json(null, 204);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
