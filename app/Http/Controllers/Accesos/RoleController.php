<?php

namespace App\Http\Controllers\Accesos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accesos\StoreRoleRequest;
use App\Http\Requests\Accesos\UpdateRoleRequest;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class RoleController extends Controller implements HasMiddleware
{
    /**
     * Cada acción requiere el permiso 'roles.*' correspondiente.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:roles.view', only: ['index', 'show']),
            new Middleware('can:roles.create', only: ['store']),
            new Middleware('can:roles.edit', only: ['update']),
            new Middleware('can:roles.delete', only: ['destroy']),
        ];
    }

    public function __construct(private readonly RoleService $roleService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $params = [
                'search' => $request->query('search'),
                'paginado' => $request->boolean('paginado', false),
                'per_page' => $request->integer('per_page', 10),
                'is_active' => $request->has('is_active') ? $request->query('is_active') : null,
            ];

            $roles = $this->roleService->getAll($params);

            return response()->json($roles, 200);
        } catch (\Throwable $th) {
            Log::error('Error listing roles', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al obtener los roles',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        try {
            $role = $this->roleService->store($request->validated());

            return response()->json($role, 201);
        } catch (\Throwable $th) {
            Log::error('Error creating role', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al crear el rol',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $role = Role::with(['permissions', 'menus'])->withCount(['users', 'permissions', 'menus'])->findOrFail($id);

            return response()->json($role, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Rol no encontrado',
                'error' => $th->getMessage(),
            ], 404);
        }
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        try {
            $updated = $this->roleService->update($role, $request->validated());

            return response()->json($updated, 200);
        } catch (\Throwable $th) {
            Log::error('Error updating role', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al actualizar el rol',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function destroy(Role $role): JsonResponse
    {
        try {
            $this->roleService->delete($role);

            return response()->json([
                'message' => 'Rol eliminado exitosamente',
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Error deleting role', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al eliminar el rol',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
