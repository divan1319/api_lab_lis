<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Table('audit_logs')]
#[Fillable([
    'user_id',
    'auditable_type',
    'auditable_id',
    'event',
    'old_values',
    'new_values',
    'ip_address',
    'user_agent',
])]
class AuditLog extends Model
{
    /**
     * Casteo de atributos (Sintaxis moderna de Laravel).
     * Esto transforma el JSONB de Postgres a Arrays de PHP automáticamente.
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /**
     * Relación polimórfica hacia el modelo afectado (Paciente, Resultado, etc.)
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Relación con el usuario que hizo el cambio.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
