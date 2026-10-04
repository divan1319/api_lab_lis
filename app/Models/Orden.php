<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Gate;

#[Table('ordenes')]
#[Fillable([
    'paciente_id',
    'tecnico_id',
    'recepcionista_id',
    'estado',
    'total_bruto',
    'porcentaje_descuento',
    'total_neto',
    'pago_parcial',
    'cantidad_pago_parcial',
    'total_pagado',
])]
class Orden extends Model
{
    use HasAudit;

    protected $casts = [
        'pago_parcial' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Orden $orden): void {
            $random = strtoupper(bin2hex(random_bytes(6)));
            $timestamp = now()->format('YmdHis');

            $orden->codigo_orden = "ORD-{$random}-{$timestamp}";

            if (! isset($orden->total_bruto)) {
                $orden->total_bruto = $orden->total_neto ?? 0;
            }
            // La orden nace pendiente de pago: solo cuenta el abono inicial, si lo hay.
            if (! isset($orden->total_pagado)) {
                $orden->total_pagado = $orden->pago_parcial ? ($orden->cantidad_pago_parcial ?? 0) : 0;
            }
        });
    }

    /**
     * Filtra las órdenes según el rol del usuario autenticado.
     *
     * - Admin / Secretaria: Acceso global a todas las órdenes.
     * - Técnico: Solo órdenes donde está asignado como técnico.
     * - Paciente: Solo órdenes vinculadas a su ficha de paciente.
     * - Otros roles: todas si tienen el permiso 'ordenes.view'; de lo contrario, ninguna.
     */
    public function scopeForUser(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query;
        }

        if ($user->hasRole('admin', 'secretaria')) {
            return $query->orderBy('id', 'desc');
        }

        if ($user->hasRole('tecnico')) {
            return $query->where('tecnico_id', $user->id)->orderBy('id', 'asc');
        }

        if ($user->hasRole('paciente')) {
            return $query->whereHas('paciente', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id)->orderBy('id', 'desc');
            });
        }

        if (Gate::forUser($user)->allows('ordenes.view')) {
            return $query->orderBy('id', 'desc');
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * El personal consulta resultados con 'resultados.view' o 'resultados.capture' (capturar implica consultar).
     * El paciente no usa permisos: solo ve los de sus órdenes validadas (ver tieneResultadosValidados()).
     */
    public static function personalPuedeVerResultados(User $user): bool
    {
        return Gate::forUser($user)->any(['resultados.view', 'resultados.capture']);
    }

    /**
     * Los exámenes, el paciente y los montos solo se pueden modificar antes de que el técnico procese la orden.
     */
    public function esEditable(): bool
    {
        return in_array($this->estado, ['pendiente', 'asignada'], true);
    }

    /**
     * Monto que falta cobrar para liquidar la orden.
     */
    public function saldoPendiente(): float
    {
        return max(0, round((float) $this->total_neto - (float) $this->total_pagado, 2));
    }

    /**
     * El paciente solo puede cancelar sus órdenes mientras sigan pendientes.
     */
    public function puedeCancelarlaElPaciente(): bool
    {
        return $this->estado === 'pendiente';
    }

    /**
     * Indica si los resultados ya fueron validados y pueden mostrarse al paciente.
     */
    public function tieneResultadosValidados(): bool
    {
        return in_array($this->estado, ['validada', 'entregada'], true);
    }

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
