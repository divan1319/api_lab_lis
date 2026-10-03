<?php

namespace App\Models;

use App\Services\MenuService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'parent_id',
    'name',
    'slug',
    'route',
    'icon',
    'type',
    'sort_order',
    'is_active',
])]
class Menu extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'menu_role');
    }

    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        static::saved(function (Menu $menu) {
            app(MenuService::class)->invalidateAffectedUsersCache($menu);
        });

        static::deleted(function (Menu $menu) {
            app(MenuService::class)->invalidateAffectedUsersCache($menu);
        });
    }
}
