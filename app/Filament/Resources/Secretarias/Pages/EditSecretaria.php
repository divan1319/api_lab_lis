<?php

namespace App\Filament\Resources\Secretarias\Pages;

use App\Filament\Resources\Secretarias\SecretariaResource;
use App\Models\User;
use App\Services\UserByRoleService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSecretaria extends EditRecord
{
    protected static string $resource = SecretariaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  User  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UserByRoleService::class)->update($record, $data);
    }
}
