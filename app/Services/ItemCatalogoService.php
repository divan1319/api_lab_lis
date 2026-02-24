<?php

namespace App\Services;

use App\Models\ItemCatalogo;

class ItemCatalogoService
{
    public function get(array $params){
        $items = ItemCatalogo::query()
            ->when($params['tipo'], function ($query) use ($params) {
                return $query->where('tipo', $params['tipo']);
            })
            ->withCount('examenes');

        if ($params['paginado']) {
            return $items->paginate($params['perPage']);
        }

        return $items->get();
    }
}