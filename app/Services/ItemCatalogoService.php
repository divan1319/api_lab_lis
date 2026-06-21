<?php

namespace App\Services;

use App\Models\ItemCatalogo;
use App\Models\PerfilContenido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ItemCatalogoService
{
    public function get(array $params){
        $items = ItemCatalogo::query()
            ->when($params['tipo'], function ($query) use ($params) {
                return $query->where('tipo', $params['tipo']);
            })
            ->where('activo', true)
            ->withCount('examenes')
            ->orderBy('id', 'desc');

        if ($params['paginado']) {
            return $items->paginate($params['perPage']);
        }

        return $items->get();
    }

    public function getByIds(array $ids, string $tipo){
        if($tipo === 'perfil'){
            //obtener los examenes de esos perfiles
            $examenes = PerfilContenido::query()
            ->with(['examen','perfil'])
            ->whereIn('perfil_id', $ids)
            ->whereHas('examen', function ($query) {
                $query->where('activo', true);
            })
            ->get();
            //agrupar por perfil_id
            $examenes = $examenes->groupBy('perfil_id')->map(function($item){
                return [
                    'id' => $item->first()->perfil_id,
                    'nombre' => $item->first()->perfil->nombre,
                    'precio' => $item->first()->perfil->precio,
                    'codigo_interno' => $item->first()->perfil->codigo_interno,
                    'examenes' => $item->map(function($examen){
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

        $examenes = ItemCatalogo::query()
            ->whereIn('id', $ids)
            ->where('activo', true)
            ->get();
        $examenes = $examenes->map(function($examen){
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

    public function store(array $data)
    {
        return DB::transaction(function () use ($data) {
            $item = ItemCatalogo::create($data);
            // Si es perfil, vinculamos exámenes iniciales si existen
            if ($data['tipo'] === 'perfil' && $data['examenes_ids']) {
                $item->examenes()->sync($data['examenes_ids']);
            }

            return $item;
        });
    }

    public function update(ItemCatalogo $item, array $data)
    {
        Log::info('update', [$data]);
        DB::transaction(function () use ($data, $item) {
            $item->update($data);

            if ($item->tipo === 'perfil' && isset($data['examenes_ids'])) {
                $item->examenes()->sync($data['examenes_ids']);
            }

            return $item;
        });
    }
}