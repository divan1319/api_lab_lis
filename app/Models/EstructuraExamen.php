<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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
    use HasAudit;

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

    public function resultados(): HasMany
    {
        return $this->hasMany(Resultado::class, 'estructura_examen_id', 'id');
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
