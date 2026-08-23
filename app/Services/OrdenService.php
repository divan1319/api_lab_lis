<?php

namespace App\Services;

use App\Http\Resources\Ordenes\ObtenerOrdenResource;
use App\Models\Orden;
use App\Models\User;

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
            ->orderBy('id', 'desc')
            ->paginate($params['perPage'] ?? 10)
            ->through(fn ($orden) => (new ObtenerOrdenResource($orden))->toArray(request()));
    }
}
