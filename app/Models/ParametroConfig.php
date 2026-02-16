<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParametroConfig extends Model
{
    protected $table = 'parametros_config';

    protected $fillable = [
        'estructura_examen_id',
        'unidad_medida',
        'rango_referencia_texto',
        'tipo_dato',
        'opciones_seleccion',
        'formula',
        'decimales',
    ];

    protected $casts = [
        'opciones_seleccion' => 'array',
    ];

    public function estructuraExamen(): BelongsTo
    {
        return $this->belongsTo(EstructuraExamen::class, 'estructura_examen_id', 'id');
    }
}
