<?php

namespace App\Http\Resources\Pacientes;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObtenerPacienteBusquedaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "user_id" => $this->user_id,
            "nombre_completo" => $this->nombres . ' ' . $this->apellidos,
        ];
    }
}
