<?php

namespace App\Strategies\Tecnico;

use App\Services\UserByRoleService;

class TecnicoTable implements TecnicoStrategy
{
    public function __construct(private readonly UserByRoleService $userByRoleService) {}

    public function apply(array $data)
    {
        return $this->userByRoleService->get([
            ...$data,
            'roleSlug' => 'tecnico',
        ]);
    }
}
