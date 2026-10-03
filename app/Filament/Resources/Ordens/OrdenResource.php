<?php

namespace App\Filament\Resources\Ordens;

use App\Filament\Resources\Ordens\Pages\CapturarResultados;
use App\Filament\Resources\Ordens\Pages\CreateOrden;
use App\Filament\Resources\Ordens\Pages\EditOrden;
use App\Filament\Resources\Ordens\Pages\ListOrdens;
use App\Filament\Resources\Ordens\Schemas\OrdenForm;
use App\Filament\Resources\Ordens\Tables\OrdensTable;
use App\Models\Orden;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrdenResource extends Resource
{
    protected static ?string $model = Orden::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Gestión Clínica';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Orden de Laboratorio';

    protected static ?string $pluralModelLabel = 'Órdenes Clínicas';

    protected static ?string $slug = 'ordens';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        /** @var User|null $user */
        $user = auth()->user();

        if ($user) {
            $query->forUser($user);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return OrdenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdensTable::configure($table);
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
            'index' => ListOrdens::route('/'),
            'create' => CreateOrden::route('/create'),
            'edit' => EditOrden::route('/{record}/edit'),
            'resultados' => CapturarResultados::route('/{record}/resultados'),
        ];
    }
}
