<?php

namespace App\Filament\Resources\CategoriaItemCatalogos;

use App\Filament\Resources\CategoriaItemCatalogos\Pages\CreateCategoriaItemCatalogo;
use App\Filament\Resources\CategoriaItemCatalogos\Pages\EditCategoriaItemCatalogo;
use App\Filament\Resources\CategoriaItemCatalogos\Pages\ListCategoriaItemCatalogos;
use App\Filament\Resources\CategoriaItemCatalogos\Schemas\CategoriaItemCatalogoForm;
use App\Filament\Resources\CategoriaItemCatalogos\Tables\CategoriaItemCatalogosTable;
use App\Models\CategoriaItemCatalogo;
use App\Traits\AuthorizesWithPermissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CategoriaItemCatalogoResource extends Resource
{
    use AuthorizesWithPermissions;

    protected static ?string $model = CategoriaItemCatalogo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo de Análisis';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Categoría de Catálogo';

    protected static ?string $pluralModelLabel = 'Categorías de Catálogo';

    /**
     * Las categorías forman parte del catálogo de exámenes, así que usan sus permisos.
     */
    protected static function getPermissionPrefixes(?Model $record = null): array
    {
        return ['exams'];
    }

    public static function form(Schema $schema): Schema
    {
        return CategoriaItemCatalogoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoriaItemCatalogosTable::configure($table);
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
            'index' => ListCategoriaItemCatalogos::route('/'),
            'create' => CreateCategoriaItemCatalogo::route('/create'),
            'edit' => EditCategoriaItemCatalogo::route('/{record}/edit'),
        ];
    }
}
