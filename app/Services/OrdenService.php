<?php

namespace App\Services;

use App\Http\Resources\Ordenes\ObtenerOrdenResource;
use App\Models\Orden;

class OrdenService
{
    public function get(array $params)
    {
        return Orden::query()
            ->with(['paciente', 'recepcionista', 'tecnico'])
            ->paginate($params['perPage'])
            ->through(fn ($orden) => (new ObtenerOrdenResource($orden))->toArray(request()));
    }
}
