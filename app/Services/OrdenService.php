<?php

namespace App\Services;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\Resultado;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class OrdenService
{
    /**
     * Obtiene el listado de órdenes filtrado por parámetros y rol de usuario.
     *
     * @param  array{perPage?: int, search?: string|null}  $params
     */
    public function get(array $params, ?User $user = null)
    {
        return Orden::query()
            ->forUser($user)
            ->with(['paciente', 'recepcionista', 'tecnico'])
            ->when(! empty($params['search']), function ($q) use ($params) {
                $search = trim($params['search']);
                $q->where(function ($sub) use ($search) {
                    $sub->where('codigo_orden', 'ilike', "%{$search}%")
                        ->orWhere('estado', 'ilike', "%{$search}%")
                        ->orWhereHas('paciente', function ($query) use ($search) {
                            $query->where('nombres', 'ilike', "%{$search}%")
                                ->orWhere('apellidos', 'ilike', "%{$search}%")
                                ->orWhere('dui', 'ilike', "%{$search}%")
                                ->orWhereRaw("CONCAT(nombres, ' ', apellidos) ILIKE ?", ["%{$search}%"]);
                        })
                        ->orWhereHas('recepcionista', function ($query) use ($search) {
                            $query->where('name', 'ilike', "%{$search}%");
                        })
                        ->orWhereHas('tecnico', function ($query) use ($search) {
                            $query->where('name', 'ilike', "%{$search}%");
                        });
                });
            })
            ->paginate($params['perPage'] ?? 10);
    }

    /**
     * Obtiene una orden por su ID con todas sus relaciones necesarias para vista detallada.
     */
    public function find(int $id, ?User $user = null): Orden
    {
        return Orden::query()
            ->forUser($user)
            ->with([
                'paciente',
                'tecnico',
                'recepcionista',
                'detalles.item.examenes',
            ])
            ->findOrFail($id);
    }

    /**
     * Obtiene la estructura clínica de un examen con los resultados registrados para la orden.
     *
     * @return array{orden: array<string, mixed>, examen: array<string, mixed>, estructura: Collection}
     */
    public function getEstructuraConResultados(int $ordenId, int $examenId, ?User $user = null): array
    {
        $orden = Orden::query()->forUser($user)->findOrFail($ordenId);
        $examen = ItemCatalogo::where('tipo', 'examen')->findOrFail($examenId);

        $resultados = Resultado::where('orden_id', $ordenId)
            ->whereIn('estructura_examen_id', function ($query) use ($examenId) {
                $query->select('id')
                    ->from('estructura_examen')
                    ->where('examen_id', $examenId);
            })
            ->get()
            ->keyBy('estructura_examen_id');

        $attachResultados = function ($nodes) use (&$attachResultados, $resultados) {
            foreach ($nodes as $node) {
                if ($node->tipo === 'parametro') {
                    $node->resultado = $resultados->get($node->id);
                }

                if ($node->relationLoaded('children') && $node->children->isNotEmpty()) {
                    $attachResultados($node->children);
                }
            }
        };

        $loadChildren = function ($query) use (&$loadChildren) {
            $query->with([
                'parametroConfig',
                'children' => $loadChildren,
            ])->orderBy('orden');
        };

        $estructura = EstructuraExamen::query()
            ->where('examen_id', $examenId)
            ->whereNull('parent_id')
            ->with(['parametroConfig', 'children' => $loadChildren])
            ->orderBy('orden')
            ->get();

        $attachResultados($estructura);

        return [
            'orden' => [
                'id' => $orden->id,
                'codigo_orden' => $orden->codigo_orden,
                'estado' => $orden->estado,
            ],
            'examen' => $examen->only('id', 'nombre', 'descripcion', 'precio', 'codigo_interno'),
            'estructura' => $estructura,
        ];
    }

    /**
     * Finaliza y valida una orden de laboratorio.
     */
    public function finalizar(int $id, ?User $user = null): Orden
    {
        $orden = Orden::query()->forUser($user)->findOrFail($id);

        if (! $orden->tecnico_id && $user && $user->hasRole('tecnico', 'admin')) {
            $orden->tecnico_id = $user->id;
        }

        $orden->estado = 'validada';
        $orden->save();

        return $orden->load([
            'paciente',
            'tecnico',
            'recepcionista',
            'detalles.item.examenes',
        ]);
    }
}
