<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('items_catalogo')]
#[Fillable([
    'nombre',
    'descripcion',
    'tipo',
    'precio',
    'codigo_interno',
    'activo',
])]
class ItemCatalogo extends Model
{
    protected $appends = ['examenes_ids'];

    protected function examenesIds(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('examenes')
                ? $this->examenes->pluck('id')
                : $this->examenes()->pluck('id')
        );
    }

    public function examenes(): BelongsToMany
    {
        return $this->belongsToMany(ItemCatalogo::class, 'perfil_contenido', 'perfil_id', 'examen_id')->using(PerfilContenido::class);
    }

    public function perfiles(): BelongsToMany
    {
        return $this->belongsToMany(ItemCatalogo::class, 'perfil_contenido', 'examen_id', 'perfil_id')->using(PerfilContenido::class);
    }

    public function estructuraExamen(): HasMany
    {
        return $this->hasMany(EstructuraExamen::class, 'examen_id', 'id');
    }
}
