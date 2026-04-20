<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('pacientes')]
#[Fillable([
    'nombres',
    'apellidos',
    'fecha_nacimiento',
    'genero',
    'dui',
    'telefono',
    'email',
    'direccion',
])]
class Paciente extends Model
{
    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'paciente_id', 'id');
    }
}
