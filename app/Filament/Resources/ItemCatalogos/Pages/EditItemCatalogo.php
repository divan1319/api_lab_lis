<?php

namespace App\Filament\Resources\ItemCatalogos\Pages;

use App\Filament\Resources\ItemCatalogos\ItemCatalogoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditItemCatalogo extends EditRecord
{
    protected static string $resource = ItemCatalogoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
