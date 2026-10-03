<?php

namespace App\Filament\Resources\Pacientes\Pages;

use App\Filament\Resources\Pacientes\PacienteResource;
use App\Services\PacienteService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePaciente extends CreateRecord
{
    protected static string $resource = PacienteResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PacienteService::class)->store($data);
    }
}
