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
    use HasAudit;
    
    public function perfil(): BelongsTo
    {
        return $this->belongsTo(ItemCatalogo::class, 'perfil_id', 'id');
    }

    public function examen(): BelongsTo
    {
        return $this->belongsTo(ItemCatalogo::class, 'examen_id', 'id');
    }

    /**
     * Obtiene el historial de cambios de este registro,
     * ordenado desde el más reciente al más antiguo.
     */
    public function audits(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest();
    }
}
