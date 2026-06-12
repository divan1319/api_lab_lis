<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('parametros_config')]
#[Fillable([
    'estructura_examen_id',
    'unidad_medida',
    'rango_referencia_texto',
    'tipo_dato',
    'opciones_seleccion',
    'formula',
    'decimales',
])]
class ParametroConfig extends Model
{
    use HasAudit;

    protected $casts = [
        'opciones_seleccion' => 'array',
    ];

    public function estructuraExamen(): BelongsTo
    {
        return $this->belongsTo(EstructuraExamen::class, 'estructura_examen_id', 'id');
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
