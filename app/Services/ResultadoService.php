<?php

namespace App\Services;

use App\Models\Orden;
use App\Models\Resultado;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResultadoService
{
    /**
     * Guarda o actualiza un lote de resultados de parámetros para una orden.
     *
     * @param  array<int, array{estructura_examen_id: int, valor_resultado?: string|null, alerta_fuera_rango?: bool}>  $resultados
     */
    public function guardarResultados(int $ordenId, array $resultados, ?User $user = null): Collection
    {
        return DB::transaction(function () use ($ordenId, $resultados, $user) {
            $orden = Orden::query()->forUser($user)->findOrFail($ordenId);

            $guardados = collect();

            foreach ($resultados as $item) {
                $resultado = Resultado::updateOrCreate(
                    [
                        'orden_id' => $orden->id,
                        'estructura_examen_id' => $item['estructura_examen_id'],
                    ],
                    [
                        'valor_resultado' => isset($item['valor_resultado']) ? (string) $item['valor_resultado'] : null,
                        'alerta_fuera_rango' => (bool) ($item['alerta_fuera_rango'] ?? false),
                        'validado_por' => $user?->id,
                    ]
                );

                $guardados->push($resultado);
            }

            // Si la orden está en estado 'pendiente' o 'asignada', pasa a 'en_proceso'
            if (in_array($orden->estado, ['pendiente', 'asignada'], true)) {
                $orden->update(['estado' => 'en_proceso']);
            }

            return $guardados;
        });
    }
}
