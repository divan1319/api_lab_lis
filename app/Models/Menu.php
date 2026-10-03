<?php

namespace App\Models;

use App\Services\MenuService;
use BladeUI\Icons\Factory;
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

    public function getFilamentIconAttribute(): ?string
    {
        return self::resolveFilamentIcon($this->icon);
    }

    public static function resolveFilamentIcon(?string $icon): ?string
    {
        if (empty($icon)) {
            return 'heroicon-o-bars-3-bottom-left';
        }

        $map = [
            'i-lucide-house' => 'heroicon-o-home',
            'i-lucide-clipboard-list' => 'heroicon-o-clipboard-document-list',
            'i-lucide-file' => 'heroicon-o-document-text',
            'i-lucide-file-stack' => 'heroicon-o-document-duplicate',
            'fluent:folder-person-20-filled' => 'heroicon-o-folder',
            'fluent:person-accounts-20-filled' => 'heroicon-o-user-group',
            'fluent:person-note-20-filled' => 'heroicon-o-identification',
            'i-lucide-user' => 'heroicon-o-user',
            'i-lucide-key' => 'heroicon-o-key',
            'i-heroicons-beaker' => 'heroicon-o-beaker',
            'i-heroicons-cube-transparent' => 'heroicon-o-cube-transparent',
        ];

        $resolved = $map[$icon] ?? $icon;

        if (str_starts_with($resolved, 'i-heroicons-')) {
            $resolved = 'heroicon-o-'.substr($resolved, strlen('i-heroicons-'));
        }

        try {
            app(Factory::class)->svg($resolved);

            return $resolved;
        } catch (\Throwable) {
            return 'heroicon-o-bars-3-bottom-left';
        }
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
