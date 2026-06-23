<?php

namespace App\Strategies\ItemCatalogo;

use App\Models\ItemCatalogo;
use App\Models\PerfilContenido;
use App\Strategies\ItemCatalogo\ItemCatalogoStrategy;

class ItemCatalogoSearch implements ItemCatalogoStrategy
{

    public function apply(array $data)
    {
        $ids = explode(',', $data['ids']);
        
        return match($data['tipo']){
            'perfil' => $this->resolveByPerfil($ids),
            'examen' => $this->resolveByExamen($ids),
            default => []
        };
    }

    private function resolveByPerfil(array $ids)
    {
        //obtener los examenes de esos perfiles
        $examenes = PerfilContenido::query()
            ->with(['examen', 'perfil'])
            ->whereIn('perfil_id', $ids)
            ->whereHas('examen', function ($query) {
                $query->where('activo', true);
            })
            ->get();
        //agrupar por perfil_id
        $examenes = $examenes->groupBy('perfil_id')->map(function ($item) {
            return [
                'id' => $item->first()->perfil_id,
                'nombre' => $item->first()->perfil->nombre,
                'precio' => $item->first()->perfil->precio,
                'codigo_interno' => $item->first()->perfil->codigo_interno,
                'examenes' => $item->map(function ($examen) {
                    return [
                        'id' => $examen->examen->id,
                        'nombre' => $examen->examen->nombre,
                        'precio' => $examen->examen->precio,
                        'codigo_interno' => $examen->examen->codigo_interno,
                    ];
                })
            ];
        })
            ->values()
            ->toArray();

        return $examenes;
    }

    private function resolveByExamen(array $ids)
    {
        $examenes = ItemCatalogo::query()
            ->whereIn('id', $ids)
            ->where('activo', true)
            ->get();
        $examenes = $examenes->map(function ($examen) {
            return [
                'id' => $examen->id,
                'nombre' => $examen->nombre,
                'precio' => $examen->precio,
                'codigo_interno' => $examen->codigo_interno,
            ];
        })
            ->values()
            ->toArray();
        return $examenes;
    }
}
