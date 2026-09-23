<?php

namespace App\Http\Resources\Ordenes;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrdenDetalleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $arbolExamenes = [];

        if ($this->relationLoaded('detalles')) {
            foreach ($this->detalles as $detalle) {
                $item = $detalle->item;

                if (! $item) {
                    continue;
                }

                if ($item->tipo === 'perfil') {
                    $children = [];
                    if ($item->relationLoaded('examenes')) {
                        foreach ($item->examenes as $examen) {
                            $children[] = [
                                'id' => $examen->id,
                                'tree_id' => "perfil-{$item->id}-examen-{$examen->id}",
                                'label' => $examen->nombre,
                                'icon' => 'i-lucide-flask-conical',
                                'codigo_interno' => $examen->codigo_interno,
                                'tipo' => 'examen',
                                'perfil_id' => $item->id,
                                'perfil_nombre' => $item->nombre,
                                'precio' => $examen->precio,
                            ];
                        }
                    }

                    $arbolExamenes[] = [
                        'id' => $item->id,
                        'tree_id' => "perfil-{$item->id}",
                        'label' => $item->nombre,
                        'icon' => 'i-lucide-folder',
                        'codigo_interno' => $item->codigo_interno,
                        'tipo' => 'perfil',
                        'defaultExpanded' => true,
                        'precio' => $item->precio,
                        'precio_aplicado' => $detalle->precio_aplicado,
                        'children' => $children,
                    ];
                } else {
                    $arbolExamenes[] = [
                        'id' => $item->id,
                        'tree_id' => "examen-{$item->id}",
                        'label' => $item->nombre,
                        'icon' => 'i-lucide-flask-conical',
                        'codigo_interno' => $item->codigo_interno,
                        'tipo' => 'examen',
                        'perfil_id' => null,
                        'perfil_nombre' => null,
                        'precio' => $item->precio,
                        'precio_aplicado' => $detalle->precio_aplicado,
                    ];
                }
            }
        }

        return [
            'id' => $this->id,
            'codigo_orden' => $this->codigo_orden,
            'total_bruto' => $this->total_bruto,
            'porcentaje_descuento' => $this->porcentaje_descuento,
            'total_neto' => $this->total_neto,
            'pago_parcial' => (bool) $this->pago_parcial,
            'cantidad_pago_parcial' => $this->cantidad_pago_parcial,
            'total_pagado' => $this->total_pagado,
            'estado' => $this->estado,
            'paciente_id' => $this->paciente_id,
            'tecnico_id' => $this->tecnico_id,
            'recepcionista_id' => $this->recepcionista_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'paciente' => $this->whenLoaded('paciente', function () {
                return [
                    'id' => $this->paciente->id,
                    'nombres' => $this->paciente->nombres,
                    'apellidos' => $this->paciente->apellidos,
                    'nombre_completo' => trim("{$this->paciente->nombres} {$this->paciente->apellidos}"),
                    'dui' => $this->paciente->dui,
                    'genero' => $this->paciente->genero,
                    'fecha_nacimiento' => $this->paciente->fecha_nacimiento,
                    'telefono' => $this->paciente->telefono,
                    'email' => $this->paciente->email,
                    'direccion' => $this->paciente->direccion,
                ];
            }),
            'tecnico' => $this->whenLoaded('tecnico', function () {
                return $this->tecnico ? [
                    'id' => $this->tecnico->id,
                    'name' => $this->tecnico->name,
                    'email' => $this->tecnico->email,
                ] : null;
            }),
            'recepcionista' => $this->whenLoaded('recepcionista', function () {
                return $this->recepcionista ? [
                    'id' => $this->recepcionista->id,
                    'name' => $this->recepcionista->name,
                    'email' => $this->recepcionista->email,
                ] : null;
            }),
            'examenes_ids' => $this->whenLoaded('detalles', function () {
                return $this->detalles->filter(fn ($d) => $d->item && $d->item->tipo === 'examen')->pluck('item_id')->values();
            }),
            'perfiles_ids' => $this->whenLoaded('detalles', function () {
                return $this->detalles->filter(fn ($d) => $d->item && $d->item->tipo === 'perfil')->pluck('item_id')->values();
            }),
            'arbol_examenes' => $arbolExamenes,
        ];
    }
}
