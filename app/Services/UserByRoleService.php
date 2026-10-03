<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserByRoleService
{
    /**
     * Obtiene usuarios filtrados por rol.
     *
     * @param  array{roleSlug: string, paginado: bool, perPage?: int, limit?: int, search?: string|null}  $params
     * @return LengthAwarePaginator|Collection
     */
    public function get(array $params)
    {
        $query = User::query()
            ->whereHas('roles', function ($q) use ($params) {
                $q->where('slug', $params['roleSlug']);
            })
            ->when(! empty($params['search']), function ($q) use ($params) {
                $searchValue = $params['search'];
                $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $q->where(function ($sub) use ($searchValue, $like) {
                    $sub->where('name', $like, "%{$searchValue}%")
                        ->orWhere('email', $like, "%{$searchValue}%");
                });
            })
            ->orderBy('id', 'desc');

        if (! ($params['paginado'] ?? false)) {
            return $query->limit($params['limit'] ?? 5)->get();
        }

        return $query->paginate($params['perPage'] ?? 10);
    }

    /**
     * Crea un usuario y le asigna el rol indicado.
     *
     * @param  array{roleSlug: string, name: string, email: string, password: string}  $data
     */
    public function store(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $user->roles()->attach(
            Role::where('slug', $data['roleSlug'])->firstOrFail()->id
        );

        return $user->load('roles');
    }

    /**
     * Actualiza los datos de un usuario.
     *
     * @param  array{name?: string, email?: string, password?: string}  $data
     */
    public function update(User $user, array $data): User
    {
        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
        ]);

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        return $user->fresh();
    }

    /**
     * Elimina un usuario.
     */
    public function destroy(User $user): void
    {
        $user->delete();
    }
}
