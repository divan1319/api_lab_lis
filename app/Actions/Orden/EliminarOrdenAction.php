<?php

namespace App\Actions\Orden;

use App\Models\Orden;
use App\Models\OrdenDetalle;
use Illuminate\Support\Facades\DB;

/**
 * Gestiona la eliminación segura de una orden de laboratorio.
 *
 * Reglas de negocio:
 * - Solo se permite eliminar órdenes en estado 'pendiente' o 'asignada'.
 * - No se permite eliminar órdenes que ya se encuentren 'en_proceso', 'validada', 'entregada' o 'anulada'.
 * - No se permite eliminar órdenes que tengan resultados clínicos registrados.
 */
class EliminarOrdenAction
{
    /**
     * Valida las restricciones de estado y resultados clínicos, y elimina la orden y sus detalles.
     *
     * @throws \Exception Si la orden no cumple con las condiciones para ser eliminada.
     */
    public function execute(Orden $orden): void
    {
        // 1. Validar que el estado permita eliminación
        if (! in_array($orden->estado, ['pendiente', 'asignada'], true)) {
            throw new \Exception("No se puede eliminar la orden porque se encuentra en estado '{$orden->estado}'.");
        }

        // 2. Validar que no existan resultados clínicos registrados
        if ($orden->resultados()->exists()) {
            throw new \Exception('No se puede eliminar la orden porque ya cuenta con resultados clínicos registrados.');
        }

        // 3. Eliminación en transacción
        DB::transaction(function () use ($orden) {
            OrdenDetalle::where('orden_id', $orden->id)->delete();
            $orden->delete();
        });
    }
}
