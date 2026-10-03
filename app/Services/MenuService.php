<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MenuService
{
    public function getAll(array $params)
    {
        $query = Menu::query()
            ->when($params['search'] ?? null, function ($q, $search) {
                $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $q->where(function ($sub) use ($search, $like) {
                    $sub->where('name', $like, "%{$search}%")
                        ->orWhere('slug', $like, "%{$search}%")
                        ->orWhere('route', $like, "%{$search}%");
                });
            })
            ->when(isset($params['is_active']), function ($q) use ($params) {
                $q->where('is_active', filter_var($params['is_active'], FILTER_VALIDATE_BOOLEAN));
            })
            ->when(isset($params['type']), function ($q) use ($params) {
                $q->where('type', $params['type']);
            })
            ->withCount('roles');

        if (! empty($params['tree'])) {
            return Menu::query()
                ->whereNull('parent_id')
                ->when(isset($params['is_active']), function ($q) use ($params) {
                    $q->where('is_active', filter_var($params['is_active'], FILTER_VALIDATE_BOOLEAN));
                })
                ->with(['children' => function ($q) use ($params) {
                    $q->when(isset($params['is_active']), function ($sq) use ($params) {
                        $sq->where('is_active', filter_var($params['is_active'], FILTER_VALIDATE_BOOLEAN));
                    })
                        ->with('children')
                        ->orderBy('sort_order');
                }])
                ->orderBy('sort_order')
                ->get();
        }

        $query->with('parent:id,name,slug')->orderBy('sort_order');

        if (! empty($params['paginado'])) {
            $perPage = $params['per_page'] ?? 15;

            return $query->paginate($perPage);
        }

        return $query->get();
    }

    public function store(array $data): Menu
    {
        return Menu::create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'route' => $data['route'] ?? null,
            'icon' => $data['icon'] ?? null,
            'type' => $data['type'] ?? 'link',
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function update(Menu $menu, array $data): Menu
    {
        $this->invalidateAffectedUsersCache($menu);

        $menu->update([
            'parent_id' => array_key_exists('parent_id', $data) ? $data['parent_id'] : $menu->parent_id,
            'name' => $data['name'] ?? $menu->name,
            'slug' => $data['slug'] ?? $menu->slug,
            'route' => array_key_exists('route', $data) ? $data['route'] : $menu->route,
            'icon' => array_key_exists('icon', $data) ? $data['icon'] : $menu->icon,
            'type' => $data['type'] ?? $menu->type,
            'sort_order' => array_key_exists('sort_order', $data) ? $data['sort_order'] : $menu->sort_order,
            'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $menu->is_active,
        ]);

        $this->invalidateAffectedUsersCache($menu);

        return $menu->fresh(['parent', 'children']);
    }

    public function delete(Menu $menu): bool
    {
        $this->invalidateAffectedUsersCache($menu);

        return (bool) $menu->delete();
    }

    public function invalidateAffectedUsersCache(Menu $menu): void
    {
        $roleIds = $menu->roles()->pluck('roles.id');
        if ($roleIds->isNotEmpty()) {
            $userIds = DB::table('role_user')->whereIn('role_id', $roleIds)->pluck('user_id')->unique();
            foreach ($userIds as $id) {
                Cache::forget("user_data_{$id}");
            }
        }
    }
}
