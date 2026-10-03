<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('pacientes')]
#[Fillable([
    'user_id',
    'nombres',
    'apellidos',
    'fecha_nacimiento',
    'genero',
    'dui',
    'telefono',
    'email',
    'direccion',
    'activo',
])]
class Paciente extends Model
{
    use HasAudit;

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'paciente_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
