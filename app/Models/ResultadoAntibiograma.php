<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('resultados_antibiograma')]
#[Fillable([
    'resultado_id',
    'antibiotico_id',
    'sensibilidad',
])]
class ResultadoAntibiograma extends Model
{
    public function resultado(): BelongsTo
    {
        return $this->belongsTo(Resultado::class, 'resultado_id', 'id');
    }

    public function antibiotico(): BelongsTo
    {
        return $this->belongsTo(Antibiotico::class, 'antibiotico_id', 'id');
    }
}
