<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('antibioticos')]
#[Fillable([
    'nombre',
])]
class Antibiotico extends Model
{
    public function resultadosAntibiograma(): HasMany
    {
        return $this->hasMany(ResultadoAntibiograma::class, 'antibiotico_id', 'id');
    }
}
