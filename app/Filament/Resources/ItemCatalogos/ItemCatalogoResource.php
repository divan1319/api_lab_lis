<?php

namespace App\Filament\Resources\ItemCatalogos;

use App\Filament\Resources\ItemCatalogos\Pages\CreateItemCatalogo;
use App\Filament\Resources\ItemCatalogos\Pages\EditItemCatalogo;
use App\Filament\Resources\ItemCatalogos\Pages\GestionarEstructuraExamen;
use App\Filament\Resources\ItemCatalogos\Pages\ListItemCatalogos;
use App\Filament\Resources\ItemCatalogos\Schemas\ItemCatalogoForm;
use App\Filament\Resources\ItemCatalogos\Tables\ItemCatalogosTable;
use App\Models\ItemCatalogo;
use App\Traits\AuthorizesWithPermissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ItemCatalogoResource extends Resource
{
    use AuthorizesWithPermissions;

    protected static ?string $model = ItemCatalogo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo de Análisis';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Ítem de Catálogo';

    protected static ?string $pluralModelLabel = 'Exámenes y Perfiles';

    /**
     * Los exámenes usan los permisos 'exams.*' y los perfiles 'profiles.*'.
     * Sin registro (listado, creación) basta con tener el permiso sobre cualquiera de los dos.
     */
    protected static function getPermissionPrefixes(?Model $record = null): array
    {
        if ($record instanceof ItemCatalogo) {
            return [$record->tipo === 'perfil' ? 'profiles' : 'exams'];
        }

        return ['exams', 'profiles'];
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
