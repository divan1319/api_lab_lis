<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoAntibiograma extends Model
{
    protected $table = 'resultados_antibiograma';

    protected $fillable = [
        'resultado_id',
        'antibiotico_id',
        'sensibilidad',
    ];

    public function resultado(): BelongsTo
    {
        return $this->belongsTo(Resultado::class, 'resultado_id', 'id');
    }

    public function antibiotico(): BelongsTo
    {
        return $this->belongsTo(Antibiotico::class, 'antibiotico_id', 'id');
    }
}
