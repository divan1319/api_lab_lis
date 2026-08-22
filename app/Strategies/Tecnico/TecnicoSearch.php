<?php

namespace App\Strategies\Tecnico;

use App\Http\Resources\Tecnicos\ObtenerTecnicoBusquedaResource;
use App\Services\UserByRoleService;

class TecnicoSearch implements TecnicoStrategy
{
    public function __construct(private readonly UserByRoleService $userByRoleService) {}

    public function apply(array $data)
    {
        $tecnicos = $this->userByRoleService->get([
            ...$data,
            'roleSlug' => 'tecnico',
        ]);

        return ObtenerTecnicoBusquedaResource::collection($tecnicos);
    }
}
