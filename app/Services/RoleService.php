<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RoleService
{
    public function getAll(array $params)
    {
        $query = Role::query()
            ->when($params['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(isset($params['is_active']), function ($q) use ($params) {
                $q->where('is_active', filter_var($params['is_active'], FILTER_VALIDATE_BOOLEAN));
            })
            ->withCount(['permissions', 'menus', 'users'])
            ->with(['permissions:id,name,slug,group', 'menus:id,name,slug,route'])
            ->orderBy('id', 'desc');

        if (!empty($params['paginado'])) {
            $perPage = $params['per_page'] ?? 10;
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    public function store(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (isset($data['permission_ids'])) {
                $role->permissions()->sync($data['permission_ids']);
            }

            if (isset($data['menu_ids'])) {
                $role->menus()->sync($data['menu_ids']);
            }

            return $role->load(['permissions', 'menus']);
        });
    }

    public function update(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            $this->invalidateAffectedUsersCache($role);

            $role->update([
                'name' => $data['name'] ?? $role->name,
                'slug' => $data['slug'] ?? $role->slug,
                'description' => array_key_exists('description', $data) ? $data['description'] : $role->description,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $role->is_active,
            ]);

            if (isset($data['permission_ids'])) {
                $role->permissions()->sync($data['permission_ids']);
            }

            if (isset($data['menu_ids'])) {
                $role->menus()->sync($data['menu_ids']);
            }

            // Invalidate cache again after sync
            $this->invalidateAffectedUsersCache($role);

            return $role->fresh(['permissions', 'menus']);
        });
    }

    public function delete(Role $role): bool
    {
        $this->invalidateAffectedUsersCache($role);
        return (bool) $role->delete();
    }

    public function invalidateAffectedUsersCache(Role $role): void
    {
        $userIds = $role->users()->pluck('users.id');
        foreach ($userIds as $id) {
            Cache::forget("user_data_{$id}");
        }
    }
}
