<?php

namespace App\Http\Controllers\Accesos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accesos\StorePermissionRequest;
use App\Http\Requests\Accesos\UpdatePermissionRequest;
use App\Models\Permission;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class PermissionController extends Controller implements HasMiddleware
{
    /**
     * Cada acción requiere el permiso 'permisos.*' correspondiente.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:permisos.view', only: ['index', 'show']),
            new Middleware('can:permisos.create', only: ['store']),
            new Middleware('can:permisos.edit', only: ['update']),
            new Middleware('can:permisos.delete', only: ['destroy']),
        ];
    }

    public function __construct(private readonly PermissionService $permissionService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $params = [
                'search' => $request->query('search'),
                'group' => $request->query('group'),
                'grouped' => $request->boolean('grouped', false),
                'paginado' => $request->boolean('paginado', false),
                'per_page' => $request->integer('per_page', 15),
                'is_active' => $request->has('is_active') ? $request->query('is_active') : null,
            ];

            $permissions = $this->permissionService->getAll($params);

            return response()->json($permissions, 200);
        } catch (\Throwable $th) {
            Log::error('Error listing permissions', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al obtener los permisos',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function store(StorePermissionRequest $request): JsonResponse
    {
        try {
            $permission = $this->permissionService->store($request->validated());

            return response()->json($permission, 201);
        } catch (\Throwable $th) {
            Log::error('Error creating permission', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al crear el permiso',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $permission = Permission::withCount('roles')->findOrFail($id);

            return response()->json($permission, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Permiso no encontrado',
                'error' => $th->getMessage(),
            ], 404);
        }
    }

    public function update(UpdatePermissionRequest $request, Permission $permiso): JsonResponse
    {
        try {
            $updated = $this->permissionService->update($permiso, $request->validated());

            return response()->json($updated, 200);
        } catch (\Throwable $th) {
            Log::error('Error updating permission', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al actualizar el permiso',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function destroy(Permission $permiso): JsonResponse
    {
        try {
            $this->permissionService->delete($permiso);

            return response()->json([
                'message' => 'Permiso eliminado exitosamente',
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Error deleting permission', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al eliminar el permiso',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
