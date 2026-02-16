<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Antibiotico extends Model
{
    protected $table = 'antibioticos';

    protected $fillable = [
        'nombre',
        
    ];

    public function resultadosAntibiograma(): HasMany
    {
        return $this->hasMany(ResultadoAntibiograma::class, 'antibiotico_id', 'id');
    }
}
