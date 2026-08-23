<?php

namespace App\Services;

use App\Models\Permission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    public function getAll(array $params)
    {
        $query = Permission::query()
            ->when($params['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'ilike', "%{$search}%")
                        ->orWhere('slug', 'ilike', "%{$search}%")
                        ->orWhere('group', 'ilike', "%{$search}%");
                });
            })
            ->when($params['group'] ?? null, function ($q, $group) {
                $q->where('group', $group);
            })
            ->when(isset($params['is_active']), function ($q) use ($params) {
                $q->where('is_active', filter_var($params['is_active'], FILTER_VALIDATE_BOOLEAN));
            })
            ->withCount('roles')
            ->orderBy('group')
            ->orderBy('name');

        if (! empty($params['grouped'])) {
            $permissions = $query->get();

            return $permissions->groupBy(fn ($item) => $item->group ?: 'General');
        }

        if (! empty($params['paginado'])) {
            $perPage = $params['per_page'] ?? 15;

            return $query->paginate($perPage);
        }

        return $query->get();
    }

    public function store(array $data): Permission
    {
        return Permission::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'group' => $data['group'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function update(Permission $permission, array $data): Permission
    {
        $this->invalidateAffectedUsersCache($permission);

        $permission->update([
            'name' => $data['name'] ?? $permission->name,
            'slug' => $data['slug'] ?? $permission->slug,
            'group' => array_key_exists('group', $data) ? $data['group'] : $permission->group,
            'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $permission->is_active,
        ]);

        $this->invalidateAffectedUsersCache($permission);

        return $permission->fresh();
    }

    public function delete(Permission $permission): bool
    {
        $this->invalidateAffectedUsersCache($permission);

        return (bool) $permission->delete();
    }

    public function invalidateAffectedUsersCache(Permission $permission): void
    {
        $roleIds = $permission->roles()->pluck('roles.id');
        if ($roleIds->isNotEmpty()) {
            $userIds = DB::table('role_user')->whereIn('role_id', $roleIds)->pluck('user_id')->unique();
            foreach ($userIds as $id) {
                Cache::forget("user_data_{$id}");
            }
        }
    }
}
