<?php

namespace App\Strategies\Secretaria;

use App\Http\Resources\Secretarias\ObtenerSecretariaBusquedaResource;
use App\Services\UserByRoleService;

class SecretariaSearch implements SecretariaStrategy
{
    public function __construct(private readonly UserByRoleService $userByRoleService) {}

    public function apply(array $data)
    {
        $secretarias = $this->userByRoleService->get([
            ...$data,
            'roleSlug' => 'secretaria',
        ]);

        return ObtenerSecretariaBusquedaResource::collection($secretarias);
    }
}
