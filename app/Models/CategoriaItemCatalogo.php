<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('categoria_item_catalogo')]
#[Fillable([
    'codigo',
    'nombre',
    'activo',
])]
class CategoriaItemCatalogo extends Model
{

    public function itemCatalogos(): HasMany
    {
        return $this->hasMany(ItemCatalogo::class, 'categoria_item_catalogo_id', 'id');
    }
}
