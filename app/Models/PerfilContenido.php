<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Table('perfil_contenido', timestamps: false)]
#[Fillable([
    'perfil_id',
    'examen_id',
])]
class PerfilContenido extends Pivot
{
    
    public function perfil(): BelongsTo
    {
        return $this->belongsTo(ItemCatalogo::class, 'perfil_id', 'id');
    }

    public function examen(): BelongsTo
    {
        return $this->belongsTo(ItemCatalogo::class, 'examen_id', 'id');
    }

}
