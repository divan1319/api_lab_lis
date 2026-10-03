<?php

namespace App\Http\Controllers\Accesos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accesos\AssignRoleRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserRoleController extends Controller implements HasMiddleware
{
    /**
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:usuarios.view', only: ['index']),
            new Middleware('can:usuarios.assign-roles', only: ['update']),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->query('search');
            $paginado = $request->boolean('paginado', true);
            $perPage = $request->integer('per_page', 10);

            $query = User::query()
                ->when($search, function ($q, $search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('name', 'ilike', "%{$search}%")
                            ->orWhere('email', 'ilike', "%{$search}%");
                    });
                })
                ->with(['roles:id,name,slug,description'])
                ->orderBy('id', 'asc');

            if ($paginado) {
                return response()->json($query->paginate($perPage), 200);
            }

            return response()->json($query->get(), 200);
        } catch (\Throwable $th) {
            Log::error('Error listing users with roles', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al obtener usuarios con roles',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function update(AssignRoleRequest $request, User $user): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $user) {
                $user->roles()->sync($request->validated('role_ids'));
                Cache::forget("user_data_{$user->id}");
            });

            return response()->json([
                'message' => 'Roles asignados exitosamente',
                'user' => $user->load(['roles:id,name,slug,description']),
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Error assigning roles to user', ['error' => $th->getMessage()]);

            return response()->json([
                'message' => 'Error al asignar roles al usuario',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
