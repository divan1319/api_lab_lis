<?php

namespace App\Services;

use App\DTOs\Auth\LoginDTO;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(LoginDTO $loginDTO): User
    {
        if (! Auth::attempt($loginDTO->toArray())) {
            throw ValidationException::withMessages(['Credenciales incorrectas.']);
        }

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Obtiene el usuario autenticado con sus roles, permisos y menús.
     *
     * @return array{user: User, permissions: list<string>, menus: list<array<string, mixed>>}
     */
    public function getAuthenticatedUserData(User $user): array
    {
        $user->load(['roles.permissions', 'roles.menus', 'paciente']);

        $roleIds = $user->roles->pluck('id');

        $permissions = $user->roles
            ->flatMap(fn ($role) => $role->permissions)
            ->where('is_active', true)
            ->pluck('slug')
            ->unique()
            ->values()
            ->all();

        $menus = Menu::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.id', $roleIds))
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $roleIds))
                ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get();

        $userData = $user->withoutRelations()->toArray();
        $userData['roles'] = $user->roles->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'slug' => $r->slug,
        ])->toArray();
        $userData['paciente'] = $user->paciente ? $user->paciente->toArray() : null;

        return [
            'user' => $userData,
            'permissions' => $permissions,
            'menus' => $menus->toArray(),
        ];
    }
}
