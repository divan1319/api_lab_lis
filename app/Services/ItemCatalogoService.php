<?php

namespace App\Services;

use App\Models\ItemCatalogo;
use Illuminate\Support\Facades\DB;

class ItemCatalogoService
{
    public function get(array $params)
    {
        $items = ItemCatalogo::query()
            ->when($params['tipo'], function ($query) use ($params) {
                return $query->where('tipo', $params['tipo']);
            })
            ->when(! $params['maintenance'], function ($query) {
                return $query->where('activo', true);
            })
            ->with(['categoriaItemCatalogo'])
            ->withCount('examenes')
            ->when(! empty($params['search']), function ($q) use ($params) {
                $search = $params['search'];
                $q->where(function ($sub) use ($search) {
                    $sub->where('nombre', 'ilike', "%{$search}%")
                        ->orWhere('descripcion', 'ilike', "%{$search}%")
                        ->orWhere('codigo_interno', 'ilike', "%{$search}%")
                        ->orWhere('precio', 'ilike', "%{$search}%")
                        ->orWhereHas('categoriaItemCatalogo', function ($q) use ($search) {
                            $q->where('nombre', 'ilike', "%{$search}%");
                        });
                });
            })
            ->orderBy('id', 'desc');

        if ($params['paginado']) {
            return $items->paginate($params['perPage']);
        }

        if (empty($params['search'])) {
            return $items->limit($params['limit'] ?? null)->get();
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

        return DB::transaction(function () use ($data, $item) {
            $item->update($data);

            if ($item->tipo === 'perfil' && isset($data['examenes_ids'])) {
                $item->examenes()->sync($data['examenes_ids']);
            }

            return $item;
        });
    }
}
