<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerfilContenido extends Model
{
    protected $table = 'perfil_contenido';

    public $timestamps = false;

    protected $fillable = [
        'perfil_id',
        'examen_id',
    ];

    public function perfil(): BelongsTo{
        return $this->belongsTo(ItemCatalogo::class, 'perfil_id', 'id');
    }

    public function examen(): BelongsTo{
        return $this->belongsTo(ItemCatalogo::class, 'examen_id', 'id');
    }
}
