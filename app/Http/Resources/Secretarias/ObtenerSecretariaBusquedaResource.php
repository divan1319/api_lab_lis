<?php

namespace App\Http\Resources\Secretarias;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObtenerSecretariaBusquedaResource extends JsonResource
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
            'nombre_completo' => $this->name,
        ];
    }
}
