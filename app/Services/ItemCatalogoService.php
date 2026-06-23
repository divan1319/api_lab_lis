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
            //si maintenance trae todos sin importar el estado de lo contrario solo los activos
            ->when(!$params['maintenance'], function ($query) {
                return $query->where('activo', true);
            })
            ->withCount('examenes')
            ->orderBy('id', 'desc');

        if ($params['paginado']) {
            return $items->paginate($params['perPage']);
        }

        return $items->get();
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