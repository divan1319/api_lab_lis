<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'parent_id',
    'name',
    'route',
    'icon',
    'sort_order',
])]
class Menu extends Model
{
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'menu_role');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('sort_order');
    }
}
