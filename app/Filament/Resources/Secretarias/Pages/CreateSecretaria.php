<?php

namespace App\Filament\Resources\Secretarias\Pages;

use App\Filament\Resources\Secretarias\SecretariaResource;
use App\Services\UserByRoleService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSecretaria extends CreateRecord
{
    protected static string $resource = SecretariaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(UserByRoleService::class)->store([
            ...$data,
            'roleSlug' => 'secretaria',
        ]);
    }
}
