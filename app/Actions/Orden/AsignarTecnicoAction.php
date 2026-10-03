<?php

namespace App\Actions\Orden;

use App\Models\Orden;

/**
 * Gestiona la asignación y desasignación de un técnico de laboratorio a una orden.
 *
 * Reglas de transición de estado:
 * - Si se asigna un técnico y la orden está en 'pendiente', pasa a 'asignada'.
 * - Si se desasigna el técnico y la orden está en 'asignada', regresa a 'pendiente'.
 * - En cualquier otro estado, el técnico se actualiza sin cambiar el estado.
 */
class AsignarTecnicoAction
{
    /**
     * Evalúa si el payload contiene `tecnico_id` y aplica la asignación con su transición de estado.
     *
     * Si `tecnico_id` no está presente en `$data`, la orden se retorna sin modificaciones.
     *
     * @param  array<string, mixed>  $data  Payload de actualización (debe contener `tecnico_id` para activar la acción).
     * @return Orden La orden con el técnico y estado actualizados (sin persistir).
     */
    public function execute(Orden $orden, array $data): Orden
    {
        if (! self::shouldExecute($data)) {
            return $orden;
        }

        $nuevoTecnicoId = $data['tecnico_id'] ? (int) $data['tecnico_id'] : null;
        $orden->tecnico_id = $nuevoTecnicoId;

        if ($nuevoTecnicoId && $orden->estado === 'pendiente') {
            $orden->estado = 'asignada';
        } elseif (! $nuevoTecnicoId && $orden->estado === 'asignada') {
            $orden->estado = 'pendiente';
        }

        return $orden;
    }

    /**
     * Determina si el payload solicita asignar o desasignar el técnico.
     *
     * @param  array<string, mixed>  $data
     */
    public static function shouldExecute(array $data): bool
    {
        return array_key_exists('tecnico_id', $data);
    }
}
