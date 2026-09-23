<?php

namespace App\Services;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Resultado;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrdenService
{
    /**
     * Crea una nueva orden con sus detalles dentro de una transacción.
     *
     * @param  array{
     *     paciente_id: int,
     *     recepcionista_id: int,
     *     total_bruto?: float,
     *     total?: float,
     *     porcentaje_descuento?: float,
     *     total_neto?: float,
     *     pago_parcial?: bool,
     *     cantidad_pago_parcial?: float,
     *     total_pagado?: float,
     *     items: array<int, array{id: int}>
     * }  $data
     */
    public function create(array $data, ?User $user = null): Orden
    {
        return DB::transaction(function () use ($data, $user) {
            $totalBruto = (float) ($data['total_bruto'] ?? $data['total'] ?? 0);
            $porcentajeDescuento = (float) ($data['porcentaje_descuento'] ?? 0);

            $totalNeto = isset($data['total_neto'])
                ? (float) $data['total_neto']
                : round($totalBruto - (($totalBruto * $porcentajeDescuento) / 100), 2);

            $pagoParcial = (bool) ($data['pago_parcial'] ?? false);
            $cantidadPagoParcial = $pagoParcial ? (float) ($data['cantidad_pago_parcial'] ?? 0) : null;

            $totalPagado = isset($data['total_pagado'])
                ? (float) $data['total_pagado']
                : ($pagoParcial ? ($cantidadPagoParcial ?? 0) : $totalNeto);

            $recepcionistaId = ($user && $user->hasRole('secretaria'))
                ? $user->id
                : ($data['recepcionista_id'] ?? $user?->id);

            $orden = Orden::create([
                'paciente_id' => $data['paciente_id'],
                'recepcionista_id' => $recepcionistaId,
                'total_bruto' => $totalBruto,
                'porcentaje_descuento' => $porcentajeDescuento,
                'total_neto' => $totalNeto,
                'pago_parcial' => $pagoParcial,
                'cantidad_pago_parcial' => $cantidadPagoParcial,
                'total_pagado' => $totalPagado,
            ]);

            // Pre-cargamos todos los items en una sola consulta para evitar el problema N+1
            $itemIds = collect($data['items'])->pluck('id');
            $itemsCatalogo = ItemCatalogo::whereIn('id', $itemIds)->get()->keyBy('id');

            $detalles = [];

            foreach ($data['items'] as $item) {
                $itemCatalogo = $itemsCatalogo->get($item['id']);

                if (! $itemCatalogo) {
                    throw new \Exception("Item de catálogo no encontrado: {$item['id']}");
                }

                $detalles[] = [
                    'orden_id' => $orden->id,
                    'item_id' => $itemCatalogo->id,
                    'precio_aplicado' => $itemCatalogo->precio,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Una sola inserción masiva
            OrdenDetalle::insert($detalles);

            return $orden;
        });
    }

    /**
     * Actualiza una orden existente (edición completa o parcial, ej. asignación de técnico).
     */
    public function update(int $id, array $data, ?User $user = null): Orden
    {
        return DB::transaction(function () use ($id, $data, $user) {
            $orden = Orden::query()->forUser($user)->findOrFail($id);

            // 1. Asignación directa de técnico (PATCH { tecnico_id: X })
            $tecnicoIdProvided = array_key_exists('tecnico_id', $data);
            if ($tecnicoIdProvided) {
                $nuevoTecnicoId = $data['tecnico_id'] ? (int) $data['tecnico_id'] : null;
                $orden->tecnico_id = $nuevoTecnicoId;

                // Si la orden está pendiente y se asigna un técnico, pasa a 'asignada'
                if ($nuevoTecnicoId && $orden->estado === 'pendiente') {
                    $orden->estado = 'asignada';
                } elseif (! $nuevoTecnicoId && $orden->estado === 'asignada') {
                    // Si se desasigna el técnico, vuelve a 'pendiente'
                    $orden->estado = 'pendiente';
                }
            }

            // 2. Si vienen campos de la orden comercial (items, paciente, montos, etc.)
            $isEditingOrderDetails = array_key_exists('items', $data)
                || array_key_exists('paciente_id', $data)
                || array_key_exists('porcentaje_descuento', $data)
                || array_key_exists('pago_parcial', $data);

            if ($isEditingOrderDetails) {
                // Solo se puede editar si está en 'pendiente' o 'asignada'
                if (! in_array($orden->estado, ['pendiente', 'asignada'], true)) {
                    throw new \Exception("La orden se encuentra en estado '{$orden->estado}' y no puede ser modificada.");
                }

                if (isset($data['paciente_id'])) {
                    $orden->paciente_id = (int) $data['paciente_id'];
                }

                if ($user && $user->hasRole('secretaria')) {
                    $orden->recepcionista_id = $user->id;
                } elseif (isset($data['recepcionista_id'])) {
                    $orden->recepcionista_id = (int) $data['recepcionista_id'];
                }

                // Si vienen items, actualizar detalles
                if (isset($data['items']) && is_array($data['items'])) {
                    $itemIds = collect($data['items'])->pluck('id');
                    $itemsCatalogo = ItemCatalogo::whereIn('id', $itemIds)->get()->keyBy('id');

                    // Validar existencia de cada item
                    foreach ($data['items'] as $item) {
                        if (! $itemsCatalogo->has($item['id'])) {
                            throw new \Exception("Item de catálogo no encontrado: {$item['id']}");
                        }
                    }

                    // Eliminar detalles anteriores
                    OrdenDetalle::where('orden_id', $orden->id)->delete();

                    // Insertar nuevos detalles
                    $detalles = [];
                    foreach ($data['items'] as $item) {
                        $itemCatalogo = $itemsCatalogo->get($item['id']);
                        $detalles[] = [
                            'orden_id' => $orden->id,
                            'item_id' => $itemCatalogo->id,
                            'precio_aplicado' => $itemCatalogo->precio,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    OrdenDetalle::insert($detalles);
                }

                if (array_key_exists('total_bruto', $data) || array_key_exists('total', $data)) {
                    $orden->total_bruto = (float) ($data['total_bruto'] ?? $data['total'] ?? 0);
                }

                if (array_key_exists('porcentaje_descuento', $data)) {
                    $orden->porcentaje_descuento = (float) $data['porcentaje_descuento'];
                }

                if (array_key_exists('total_neto', $data)) {
                    $orden->total_neto = (float) $data['total_neto'];
                } elseif (array_key_exists('porcentaje_descuento', $data) || array_key_exists('total_bruto', $data)) {
                    $orden->total_neto = round($orden->total_bruto - (($orden->total_bruto * $orden->porcentaje_descuento) / 100), 2);
                }

                if (array_key_exists('pago_parcial', $data)) {
                    $orden->pago_parcial = (bool) $data['pago_parcial'];
                }

                if (array_key_exists('cantidad_pago_parcial', $data)) {
                    $orden->cantidad_pago_parcial = $orden->pago_parcial ? (float) ($data['cantidad_pago_parcial'] ?? 0) : null;
                }

                if (array_key_exists('total_pagado', $data)) {
                    $orden->total_pagado = (float) $data['total_pagado'];
                } else {
                    $orden->total_pagado = $orden->pago_parcial ? ($orden->cantidad_pago_parcial ?? 0) : $orden->total_neto;
                }
            }

            $orden->save();

            return $orden->load([
                'paciente',
                'tecnico',
                'recepcionista',
                'detalles.item.examenes',
            ]);
        });
    }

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
