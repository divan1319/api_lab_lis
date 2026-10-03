<?php

namespace App\Filament\Resources\Ordens\Pages;

use App\Filament\Resources\Ordens\OrdenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListOrdens extends ListRecords
{
    protected static string $resource = OrdenResource::class;

    protected function getHeaderActions(): array
    {
        $createAction = CreateAction::make();

        if (OrdenResource::usuarioEsPaciente()) {
            $createAction
                ->label('Solicitar Orden')
                ->icon(Heroicon::OutlinedPlus);
        }

        return [
            $createAction,
        ];
    }
}
