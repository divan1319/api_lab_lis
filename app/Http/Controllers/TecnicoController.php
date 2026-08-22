<?php

namespace App\Http\Controllers;

use App\Factories\TecnicoFactory;
use App\Http\Requests\StoreTecnicoRequest;
use App\Http\Requests\UpdateTecnicoRequest;
use App\Models\User;
use App\Services\UserByRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TecnicoController extends Controller
{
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

            $strategy = TecnicoFactory::make(key: $key);

            $tecnicos = $strategy->apply([
                'paginado' => $paginado,
                'perPage' => $perPage,
                'search' => $search,
            ]);

            return response()->json($tecnicos, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(StoreTecnicoRequest $request): JsonResponse
    {
        try {
            $tecnico = $this->userByRoleService->store([
                ...$request->validated(),
                'roleSlug' => 'tecnico',
            ]);

            return response()->json($tecnico, 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function show(User $tecnico): JsonResponse
    {
        try {
            return response()->json($tecnico->load('roles'), 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function update(UpdateTecnicoRequest $request, User $tecnico): JsonResponse
    {
        try {
            $updated = $this->userByRoleService->update($tecnico, $request->validated());

            return response()->json($updated, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function destroy(User $tecnico): JsonResponse
    {
        try {
            $this->userByRoleService->destroy($tecnico);

            return response()->json(null, 204);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
