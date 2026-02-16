<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Orden extends Model
{
    protected $table = 'ordenes';

    protected $fillable = [
        'paciente_id',
        'doctor_id',
        'user_id',
        'codigo_orden',
        'total_neto',
        'estado',
    ];

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id', 'id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class, 'orden_id', 'id');
    }

    public function resultados(): HasMany
    {
        return $this->hasMany(Resultado::class, 'orden_id', 'id');
    }
}
