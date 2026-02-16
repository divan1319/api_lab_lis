<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $table = 'doctores';

    protected $fillable = [
        'nombre_doctor',
        'jvpm',
        'comision_porcentaje',
    ];

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'doctor_id', 'id');
    }
}
