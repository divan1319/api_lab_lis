<?php

namespace App\Actions\Orden;

use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\User;

/**
 * Aplica la edición de los detalles comerciales de una orden de laboratorio.
 *
 * Abarca: paciente, recepcionista, items del catálogo, montos brutos/netos,
 * descuentos y configuración de pago parcial. Solo se ejecuta si el payload
 * contiene al menos una de las claves relevantes (`items`, `paciente_id`,
 * `porcentaje_descuento` o `pago_parcial`).
 *
 * Restricción: la orden debe estar en estado 'pendiente' o 'asignada'.
 */
class EditarDetallesOrdenAction
{
    /**
     * Orquesta la edición completa de los detalles comerciales de la orden.
     *
     * Ejecuta secuencialmente: validación de estado editable, actualización de
     * paciente, recepcionista, sincronización de items y recálculo de montos.
     *
     * @param  array<string, mixed>  $data  Payload con los campos a actualizar.
     * @param  User|null  $user  Usuario autenticado (determina recepcionista si es secretaria).
     * @return Orden La orden con los cambios aplicados (sin persistir).
     *
     * @throws \Exception Si la orden no está en un estado editable.
     */
    public function execute(Orden $orden, array $data, ?User $user = null): Orden
    {
        if (! self::shouldExecute($data)) {
            return $orden;
        }

        $this->validateEditable($orden);
        $this->applyPaciente($orden, $data);
        $this->applyRecepcionista($orden, $data, $user);
        $this->syncItems($orden, $data);
        $this->applyMontos($orden, $data);

        return $orden;
    }

    /**
     * Determina si la acción debe ejecutarse según las claves presentes en el payload.
     *
     * @param  array<string, mixed>  $data  Payload de actualización.
     */
    public static function shouldExecute(array $data): bool
    {
        if (isset($data['estado']) && strtolower((string) $data['estado']) === 'entregada') {
            return false;
        }

        return array_key_exists('items', $data)
            || array_key_exists('paciente_id', $data)
            || array_key_exists('porcentaje_descuento', $data)
            || array_key_exists('pago_parcial', $data);
    }

    /**
     * Valida que la orden esté en un estado que permita edición ('pendiente' o 'asignada').
     *
     * @throws \Exception Si la orden está en un estado no editable.
     */
    private function validateEditable(Orden $orden): void
    {
        if (! $orden->esEditable()) {
            throw new \Exception(
                "La orden se encuentra en estado '{$orden->estado}' y no puede ser modificada."
            );
        }
    }

    /**
     * Actualiza el paciente asociado a la orden si `paciente_id` está presente.
     *
     * @param  array<string, mixed>  $data  Payload de actualización.
     */
    private function applyPaciente(Orden $orden, array $data): void
    {
        if (isset($data['paciente_id'])) {
            $orden->paciente_id = (int) $data['paciente_id'];
        }
    }

    /**
     * Asigna la recepcionista de la orden.
     *
     * Si el usuario autenticado tiene rol 'secretaria', se autoasigna.
     * De lo contrario, se toma `recepcionista_id` del payload si está presente.
     *
     * @param  array<string, mixed>  $data  Payload de actualización.
     */
    private function applyRecepcionista(Orden $orden, array $data, ?User $user): void
    {
        if ($user && $user->hasRole('secretaria')) {
            $orden->recepcionista_id = $user->id;
        } elseif (isset($data['recepcionista_id'])) {
            $orden->recepcionista_id = (int) $data['recepcionista_id'];
        }
    }

    /**
     * Sincroniza los items de la orden: elimina los detalles previos e inserta los nuevos.
     *
     * Valida que todos los IDs de items existan en el catálogo antes de reemplazar.
     * Usa inserción masiva para optimizar rendimiento.
     *
     * @param  array<string, mixed>  $data  Payload que debe contener `items` como array de `{id: int}`.
     *
     * @throws \Exception Si algún item del catálogo no existe.
     */
    private function syncItems(Orden $orden, array $data): void
    {
        if (! isset($data['items']) || ! is_array($data['items'])) {
            return;
        }

        $itemIds = collect($data['items'])->pluck('id');
        $itemsCatalogo = ItemCatalogo::whereIn('id', $itemIds)->get()->keyBy('id');

        foreach ($data['items'] as $item) {
            if (! $itemsCatalogo->has($item['id'])) {
                throw new \Exception("Item de catálogo no encontrado: {$item['id']}");
            }
        }

        OrdenDetalle::where('orden_id', $orden->id)->delete();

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

    /**
     * Aplica los montos financieros de la orden: total bruto, descuento, total neto y pago.
     *
     * Recalcula `total_neto` automáticamente si cambia `porcentaje_descuento` o `total_bruto`
     * y no se proporciona un `total_neto` explícito. Gestiona la lógica de pago parcial
     * y calcula `total_pagado` según corresponda.
     *
     * @param  array<string, mixed>  $data  Payload con los campos financieros a actualizar.
     */
    private function applyMontos(Orden $orden, array $data): void
    {
        if (array_key_exists('total_bruto', $data) || array_key_exists('total', $data)) {
            $orden->total_bruto = (float) ($data['total_bruto'] ?? $data['total'] ?? 0);
        }

        if (array_key_exists('porcentaje_descuento', $data)) {
            $orden->porcentaje_descuento = (float) $data['porcentaje_descuento'];
        }

        if (array_key_exists('total_neto', $data)) {
            $orden->total_neto = (float) $data['total_neto'];
        } elseif (array_key_exists('porcentaje_descuento', $data) || array_key_exists('total_bruto', $data)) {
            $orden->total_neto = round(
                $orden->total_bruto - (($orden->total_bruto * $orden->porcentaje_descuento) / 100),
                2
            );
        }

        if (array_key_exists('pago_parcial', $data)) {
            $orden->pago_parcial = (bool) $data['pago_parcial'];
        }

        if (array_key_exists('cantidad_pago_parcial', $data)) {
            $orden->cantidad_pago_parcial = $orden->pago_parcial
                ? (float) ($data['cantidad_pago_parcial'] ?? 0)
                : null;
        }

        // Lo cobrado solo cambia si se modifica el abono; el saldo se liquida al entregar la orden.
        if (array_key_exists('pago_parcial', $data) || array_key_exists('cantidad_pago_parcial', $data)) {
            $orden->total_pagado = $orden->pago_parcial
                ? min((float) $orden->total_neto, (float) ($orden->cantidad_pago_parcial ?? 0))
                : 0;
        } else {
            $orden->total_pagado = min((float) $orden->total_neto, (float) $orden->total_pagado);
        }
    }
}
