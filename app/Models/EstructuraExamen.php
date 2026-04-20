<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('estructura_examen')]
#[Fillable([
    'examen_id',
    'parent_id',
    'nombre',
    'tipo',
    'orden',
    'activo',
])]
class EstructuraExamen extends Model
{
    public function children(): HasMany
    {
        return $this->hasMany(EstructuraExamen::class, 'parent_id', 'id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(EstructuraExamen::class, 'parent_id', 'id');
    }

    public function parametroConfig(): HasOne
    {
        return $this->hasOne(ParametroConfig::class, 'estructura_examen_id', 'id');
    }

    public function examen(): BelongsTo
    {
        return $this->belongsTo(ItemCatalogo::class, 'examen_id', 'id');
    }
}
