<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('resultados')]
#[Fillable([
    'orden_id',
    'estructura_examen_id',
    'valor_resultado',
    'alerta_fuera_rango',
    'validado_por',
])]
class Resultado extends Model
{

    use HasAudit;

    protected $casts = [
        'alerta_fuera_rango' => 'boolean',
    ];

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class, 'orden_id', 'id');
    }

    public function parametro(): BelongsTo
    {
        return $this->belongsTo(EstructuraExamen::class, 'estructura_examen_id', 'id');
    }

    public function validadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validado_por', 'id');
    }

    public function resultadosAntibiograma(): HasMany
    {
        return $this->hasMany(ResultadoAntibiograma::class, 'resultado_id', 'id');
    }
}
