<?php

namespace App\Filament\Resources\ItemCatalogos\Pages;

use App\Filament\Resources\ItemCatalogos\ItemCatalogoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListItemCatalogos extends ListRecords
{
    protected static string $resource = ItemCatalogoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
