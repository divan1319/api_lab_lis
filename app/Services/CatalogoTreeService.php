<?php

namespace App\Services;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;

class CatalogoTreeService
{
    public function getTree(array $params)
    {
        $examen = ItemCatalogo::where('tipo', 'examen')->findOrFail($params['id']);


        // Obtenemos los nodos raíz y cargamos recursivamente sus hijos
        $estructura = EstructuraExamen::query()
            ->where('examen_id', $examen->id)
            ->whereNull('parent_id')
            ->with(['children.children.children', 'parametroConfig']) // Hasta 4 niveles de profundidad
            ->orderBy('orden');

        if ($params['paginado']) {
            return $estructura->paginate($params['perPage']);
        }

        return $estructura->get();
    }
}