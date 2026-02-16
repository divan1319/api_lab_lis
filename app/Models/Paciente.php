<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paciente extends Model
{
    protected $table = 'pacientes';

    protected $fillable = [
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'genero',
        'dui',
        'telefono',
        'email',
        'direccion',
    ];

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'paciente_id', 'id');
    }
}
