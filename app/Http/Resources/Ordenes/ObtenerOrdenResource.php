<?php

namespace App\Http\Resources\Ordenes;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObtenerOrdenResource extends JsonResource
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
            'paciente_id' => $this->paciente_id,
            'tecnico_id' => $this->tecnico_id,
            'recepcionista_id' => $this->recepcionista_id,
            'codigo_orden' => $this->codigo_orden,
            'total_bruto' => $this->total_bruto,
            'porcentaje_descuento' => $this->porcentaje_descuento,
            'total_neto' => $this->total_neto,
            'pago_parcial' => (bool) $this->pago_parcial,
            'cantidad_pago_parcial' => $this->cantidad_pago_parcial,
            'total_pagado' => $this->total_pagado,
            'estado' => $this->estado,
            'created_at' => $this->created_at,
            'paciente' => $this->whenLoaded('paciente', fn () => trim($this->paciente->nombres.' '.$this->paciente->apellidos)),
            'recepcionista' => $this->whenLoaded('recepcionista', fn () => $this->recepcionista?->name),
            'tecnico' => $this->whenLoaded('tecnico', fn () => $this->tecnico?->name),
        ];
    }
}
