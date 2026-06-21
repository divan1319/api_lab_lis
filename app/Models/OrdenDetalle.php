<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('orden_detalles')]
#[Fillable([
    'orden_id',
    'item_id',
    'precio_aplicado',
])]
class OrdenDetalle extends Model
{
    use HasAudit;

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class, 'orden_id', 'id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemCatalogo::class, 'item_id', 'id');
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
