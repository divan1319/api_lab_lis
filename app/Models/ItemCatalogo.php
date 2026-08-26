<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('items_catalogo')]
#[Fillable([
    'categoria_item_catalogo_id',
    'nombre',
    'descripcion',
    'tipo',
    'precio',
    'activo',
])]
class ItemCatalogo extends Model
{
    use HasAudit;

    protected $casts = [
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ItemCatalogo $item): void {
            $prefixes = [
                'examen' => 'EXM',
                'perfil' => 'PRF',
            ];

            $prefix = $prefixes[$item->tipo] ?? 'GEN';

            $lastNumber = (int) static::where('tipo', $item->tipo)
                ->whereNotNull('codigo_interno')
                ->selectRaw('MAX(CAST(SUBSTRING(codigo_interno, 5) AS INTEGER)) as max_number')
                ->value('max_number') ?? 0;

            $item->codigo_interno = sprintf('%s-%06d', $prefix, $lastNumber + 1);
        });
    }

    protected $appends = ['examenes_ids'];

    protected function examenesIds(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('examenes')
                ? $this->examenes->pluck('id')
                : $this->examenes()->pluck('id')
        );
    }

    public function examenes(): BelongsToMany
    {
        return $this->belongsToMany(ItemCatalogo::class, 'perfil_contenido', 'perfil_id', 'examen_id')->using(PerfilContenido::class);
    }

    public function perfiles(): BelongsToMany
    {
        return $this->belongsToMany(ItemCatalogo::class, 'perfil_contenido', 'examen_id', 'perfil_id')->using(PerfilContenido::class);
    }

    public function estructuraExamen(): HasMany
    {
        return $this->hasMany(EstructuraExamen::class, 'examen_id', 'id');
    }

    public function ordenDetalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class, 'item_id', 'id');
    }

    public function categoriaItemCatalogo(): BelongsTo
    {
        return $this->belongsTo(CategoriaItemCatalogo::class, 'categoria_item_catalogo_id', 'id');
    }

    /**
     * Obtiene el historial de cambios de este registro,
     * ordenado desde el más reciente al más antiguo.
     */
    public function audits(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest();
    }
}
