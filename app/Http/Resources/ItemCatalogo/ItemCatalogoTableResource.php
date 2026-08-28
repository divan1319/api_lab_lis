<?php

namespace App\Http\Resources\ItemCatalogo;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemCatalogoTableResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'precio' => $this->precio,
            'tipo' => $this->tipo,
            'categoria' => $this->whenLoaded('categoriaItemCatalogo', fn () => $this->categoriaItemCatalogo->nombre),
            'categoria_item_catalogo_id' => $this->categoria_item_catalogo_id,
            'codigo_interno' => $this->codigo_interno,
            'examenes_count' => $this->examenes_count,
            'activo' => $this->activo,
            'examenes_ids' => $this->examenes_ids,
        ];
    }
}
