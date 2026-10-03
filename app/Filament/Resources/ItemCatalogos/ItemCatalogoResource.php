<?php

namespace App\Filament\Resources\ItemCatalogos;

use App\Filament\Resources\ItemCatalogos\Pages\CreateItemCatalogo;
use App\Filament\Resources\ItemCatalogos\Pages\EditItemCatalogo;
use App\Filament\Resources\ItemCatalogos\Pages\GestionarEstructuraExamen;
use App\Filament\Resources\ItemCatalogos\Pages\ListItemCatalogos;
use App\Filament\Resources\ItemCatalogos\Schemas\ItemCatalogoForm;
use App\Filament\Resources\ItemCatalogos\Tables\ItemCatalogosTable;
use App\Models\ItemCatalogo;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ItemCatalogoResource extends Resource
{
    protected static ?string $model = ItemCatalogo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo de Análisis';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Ítem de Catálogo';

    protected static ?string $pluralModelLabel = 'Exámenes y Perfiles';

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user ? ! $user->hasRole('paciente') : false;
    }

    public static function form(Schema $schema): Schema
    {
        return ItemCatalogoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ItemCatalogosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItemCatalogos::route('/'),
            'create' => CreateItemCatalogo::route('/create'),
            'edit' => EditItemCatalogo::route('/{record}/edit'),
            'estructura' => GestionarEstructuraExamen::route('/{record}/estructura'),
        ];
    }
}
