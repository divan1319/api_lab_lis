<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('ordenes')]
#[Fillable([
    'paciente_id',
    'tecnico_id',
    'recepcionista_id',
    'codigo_orden',
    'total_neto',
    'estado',
])]
class Orden extends Model
{
    use HasAudit;

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id', 'id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id', 'id');
    }

    public function recepcionista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recepcionista_id', 'id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class, 'orden_id', 'id');
    }

    public function resultados(): HasMany
    {
        return $this->hasMany(Resultado::class, 'orden_id', 'id');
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
