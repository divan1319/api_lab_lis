<?php

namespace App\Strategies\Secretaria;

use App\Services\UserByRoleService;

class SecretariaTable implements SecretariaStrategy
{
    public function __construct(private readonly UserByRoleService $userByRoleService) {}

    public function apply(array $data)
    {
        return $this->userByRoleService->get([
            ...$data,
            'roleSlug' => 'secretaria',
        ]);
    }
}
