<?php

namespace App\Services;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;

class CatalogoTreeService
{
    /**
     * Obtiene el árbol de la estructura de un examen, cargando recursivamente todos los nodos hijos y sus configuraciones de parámetro.
     *
     * @param array $params [
     *     'id' => int,                // ID del examen (ItemCatalogo)
     *     'paginado' => bool,         // Indica si se debe paginar el resultado
     *     'perPage' => int|null       // Cantidad de elementos por página (opcional, requerido si paginado=true)
     * ]
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException Si no se encuentra el examen con el ID proporcionado.
     */
    public function getTree(array $params)
    {
        $examen = ItemCatalogo::where('tipo', 'examen')->findOrFail($params['id']);

        // Closure recursiva: carga hijos con parametroConfig a cualquier profundidad
        $loadChildren = function ($query) use (&$loadChildren) {
            $query->with([
                'parametroConfig',
                'children' => $loadChildren,
            ])->orderBy('orden');
        };

        $estructura = EstructuraExamen::query()
            ->where('examen_id', $examen->id)
            ->whereNull('parent_id')
            ->with(['parametroConfig', 'children' => $loadChildren])
            ->orderBy('orden');

        if ($params['paginado']) {
            return $estructura->paginate($params['perPage']);
        }

        return $estructura->get();
    }
}
