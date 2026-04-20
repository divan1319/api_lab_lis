<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('doctores')]
#[Fillable([
    'nombre_doctor',
    'jvpm',
    'comision_porcentaje',
])]
class Doctor extends Model
{
    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'doctor_id', 'id');
    }
}
