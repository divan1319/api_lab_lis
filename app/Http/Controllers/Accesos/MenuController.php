<?php

namespace App\Http\Controllers\Accesos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accesos\StoreMenuRequest;
use App\Http\Requests\Accesos\UpdateMenuRequest;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class MenuController extends Controller implements HasMiddleware
{
    /**
     * Cada acción requiere el permiso 'menus.*' correspondiente.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:menus.view', only: ['index', 'show']),
            new Middleware('can:menus.create', only: ['store']),
            new Middleware('can:menus.edit', only: ['update']),
            new Middleware('can:menus.delete', only: ['destroy']),
        ];
    }

    public function __construct(private readonly MenuService $menuService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $params = [
                'search' => $request->query('search'),
                'tree' => $request->boolean('tree', false),
                'paginado' => $request->boolean('paginado', false),
                'per_page' => $request->integer('per_page', 15),
                'type' => $request->query('type'),
                'is_active' => $request->has('is_active') ? $request->query('is_active') : null,
            ];

            $menus = $this->menuService->getAll($params);

            return response()->json($menus, 200);
        } catch (\Throwable $th) {
            Log::error('Error listing menus', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al obtener los menús',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function store(StoreMenuRequest $request): JsonResponse
    {
        try {
            $menu = $this->menuService->store($request->validated());

            return response()->json($menu, 201);
        } catch (\Throwable $th) {
            Log::error('Error creating menu', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al crear el menú',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $menu = Menu::with(['parent', 'children'])->withCount('roles')->findOrFail($id);

            return response()->json($menu, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Menú no encontrado',
                'error' => $th->getMessage(),
            ], 404);
        }
    }

    public function update(UpdateMenuRequest $request, Menu $menu): JsonResponse
    {
        try {
            $updated = $this->menuService->update($menu, $request->validated());

            return response()->json($updated, 200);
        } catch (\Throwable $th) {
            Log::error('Error updating menu', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al actualizar el menú',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function destroy(Menu $menu): JsonResponse
    {
        try {
            $this->menuService->delete($menu);

            return response()->json([
                'message' => 'Menú eliminado exitosamente',
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Error deleting menu', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al eliminar el menú',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
