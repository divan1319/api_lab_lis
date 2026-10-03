<?php

namespace App\Filament\Resources\CategoriaItemCatalogos\Pages;

use App\Filament\Resources\CategoriaItemCatalogos\CategoriaItemCatalogoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategoriaItemCatalogo extends EditRecord
{
    protected static string $resource = CategoriaItemCatalogoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
