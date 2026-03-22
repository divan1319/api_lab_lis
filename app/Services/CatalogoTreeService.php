<?php

namespace App\Services;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\ParametroConfig;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class CatalogoTreeService
{
    public function __construct(private readonly ParametroConfigService $parametroConfigService) {}


    /**
     * Obtiene el árbol de la estructura de un examen, cargando recursivamente todos los nodos hijos y sus configuraciones de parámetro.
     *
     * @param  array  $params  [
     *                         'id' => int,                // ID del examen (ItemCatalogo)
     *                         'paginado' => bool,         // Indica si se debe paginar el resultado
     *                         'perPage' => int|null       // Cantidad de elementos por página (opcional, requerido si paginado=true)
     *                         ]
     * @return LengthAwarePaginator|Collection
     *
     * @throws ModelNotFoundException Si no se encuentra el examen con el ID proporcionado.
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

        /**
     * Crea un nodo en la estructura de un examen (sección o parámetro).
     *
     * @param  array<string, mixed>  $data  Datos validados del nodo
     * @param  int|string  $examenId  ID del examen (ItemCatalogo)
     *
     * @throws ModelNotFoundException
     */
    public function store(array $data, int|string $examenId): EstructuraExamen
    {
        return DB::transaction(function () use ($data, $examenId) {
            $node = EstructuraExamen::query()->create([
                'examen_id' => $examenId,
                'parent_id' => $data['parent_id'] ?? null,
                'nombre' => $data['nombre'],
                'tipo' => $data['tipo'],
                'orden' => $data['orden'] ?? 0,
            ]);

            if ($data['tipo'] === 'parametro' && isset($data['config'])) {
                $this->parametroConfigService->store(data:[
                    'estructura_examen_id' => $node->id,
                    'unidad_medida' => $data['config']['unidad_medida'] ?? null,
                    'tipo_dato' => $data['config']['tipo_dato'] ?? 'numerico',
                    'opciones_seleccion' => $data['config']['opciones_seleccion'] ?? null,
                    'formula' => $data['config']['formula'] ?? null,
                    'decimales' => $data['config']['decimales'] ?? 2,
                    'rango_referencia_texto' => $data['config']['rango_referencia_texto'] ?? null,
                ]);
            }

            return $node->load('parametroConfig');
        });
    }

    public function update(int $estructuraExamenId, array $data){
        return DB::transaction(function () use ($estructuraExamenId, $data) {
            $estructuraExamen = EstructuraExamen::findOrFail($estructuraExamenId);
            
            if ($data['tipo'] === 'parametro' && isset($data['config'])) {
                $this->parametroConfigService->update(parametroConfigId: $estructuraExamen->parametroConfig->id, data:[
                    'unidad_medida' => $data['config']['unidad_medida'] ?? null,
                    'tipo_dato' => $data['config']['tipo_dato'] ?? 'numerico',
                    'opciones_seleccion' => $data['config']['opciones_seleccion'] ?? null,
                    'formula' => $data['config']['formula'] ?? null,
                    'decimales' => $data['config']['decimales'] ?? 2,
                    'rango_referencia_texto' => $data['config']['rango_referencia_texto'] ?? null
                ]);

            }
            
            $estructuraExamen->update($data);

            return $estructuraExamen->load('parametroConfig');
        });
    }
}
