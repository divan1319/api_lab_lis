<?php

namespace App\Filament\Resources\CategoriaItemCatalogos\Pages;

use App\Filament\Resources\CategoriaItemCatalogos\CategoriaItemCatalogoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCategoriaItemCatalogos extends ListRecords
{
    protected static string $resource = CategoriaItemCatalogoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
