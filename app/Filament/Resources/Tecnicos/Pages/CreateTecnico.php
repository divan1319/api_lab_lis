<?php

namespace App\Filament\Resources\Tecnicos\Pages;

use App\Filament\Resources\Tecnicos\TecnicoResource;
use App\Services\UserByRoleService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTecnico extends CreateRecord
{
    protected static string $resource = TecnicoResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(UserByRoleService::class)->store([
            ...$data,
            'roleSlug' => 'tecnico',
        ]);
    }
}
