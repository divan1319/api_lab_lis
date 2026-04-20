<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('parametros_config')]
#[Fillable([
    'estructura_examen_id',
    'unidad_medida',
    'rango_referencia_texto',
    'tipo_dato',
    'opciones_seleccion',
    'formula',
    'decimales',
])]
class ParametroConfig extends Model
{
    protected $casts = [
        'opciones_seleccion' => 'array',
    ];

    public function estructuraExamen(): BelongsTo
    {
        return $this->belongsTo(EstructuraExamen::class, 'estructura_examen_id', 'id');
    }
}
