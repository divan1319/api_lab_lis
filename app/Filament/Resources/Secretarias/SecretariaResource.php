<?php

namespace App\Filament\Resources\Secretarias;

use App\Filament\Resources\Secretarias\Pages\CreateSecretaria;
use App\Filament\Resources\Secretarias\Pages\EditSecretaria;
use App\Filament\Resources\Secretarias\Pages\ListSecretarias;
use App\Filament\Resources\Secretarias\Schemas\SecretariaForm;
use App\Filament\Resources\Secretarias\Tables\SecretariasTable;
use App\Models\User;
use App\Traits\AuthorizesWithPermissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SecretariaResource extends Resource
{
    use AuthorizesWithPermissions;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Personal y Accesos';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Secretaria';

    protected static ?string $pluralModelLabel = 'Secretarias';

    protected static ?string $slug = 'secretarias';

    protected static function getPermissionPrefixes(?Model $record = null): array
    {
        return ['secretarias'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('roles', fn (Builder $q): Builder => $q->where('slug', 'secretaria'));
    }

    public static function form(Schema $schema): Schema
    {
        return SecretariaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SecretariasTable::configure($table);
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
            'index' => ListSecretarias::route('/'),
            'create' => CreateSecretaria::route('/create'),
            'edit' => EditSecretaria::route('/{record}/edit'),
        ];
    }
}
