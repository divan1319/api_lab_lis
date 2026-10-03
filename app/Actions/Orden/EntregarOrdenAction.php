<?php

namespace App\Actions\Orden;

use App\Models\Orden;

/**
 * Gestiona la entrega de una orden y la liquidación del pago.
 *
 * Reglas de negocio:
 * - Solo se puede entregar una orden que se encuentre en estado 'validada'.
 * - No se puede entregar una orden que ya está en 'entregada' o en otro estado.
 * - Cambia el estado de la orden a 'entregada'.
 * - Si la orden tiene pago parcial (o si el total_pagado es menor que el total_neto),
 *   actualiza el total_pagado con el total_neto.
 */
class EntregarOrdenAction
{
    /**
     * Aplica la entrega y liquidación de pago si el payload lo solicita.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws \Exception Si la orden no está en estado validada.
     */
    public function execute(Orden $orden, array $data): Orden
    {
        if (! self::shouldExecute($data)) {
            return $orden;
        }

        if (strtolower((string) $orden->estado) === 'entregada') {
            throw new \Exception("La orden ya se encuentra en estado 'entregada'.");
        }

        if (strtolower((string) $orden->estado) !== 'validada') {
            throw new \Exception("Solo se pueden entregar y cobrar órdenes en estado 'validada'.");
        }

        $orden->estado = 'entregada';

        // Actualizar el total_pagado con el total_neto cuando es pago parcial o saldo pendiente
        if ($orden->pago_parcial || (float) $orden->total_pagado < (float) $orden->total_neto) {
            $orden->total_pagado = $orden->total_neto;
        }

        return $orden;
    }

    /**
     * Determina si el payload solicita marcar la orden como entregada.
     *
     * @param  array<string, mixed>  $data
     */
    public static function shouldExecute(array $data): bool
    {
        return (isset($data['estado']) && strtolower((string) $data['estado']) === 'entregada')
            || ! empty($data['entregar']);
    }
}
