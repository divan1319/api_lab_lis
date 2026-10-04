<?php

namespace App\Filament\Resources\Roles\RelationManagers;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MenusRelationManager extends RelationManager
{
    protected static string $relationship = 'menus';

    protected static ?string $title = 'Menús Asignados al Rol';

    /**
     * Visible para quien pueda ver roles; vincular o desvincular menús exige 'roles.edit' (ver las acciones).
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return RoleResource::canViewAny();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Menú')
                    ->icon(fn ($record) => $record->filament_icon)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('Identificador')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('route')
                    ->label('Ruta')
                    ->fontFamily('mono'),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge(),

                TextColumn::make('sort_order')
                    ->label('Orden')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                AttachAction::make()
                    ->authorize('roles.edit')
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make()
                    ->authorize('roles.edit'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->authorize('roles.edit'),
                ]),
            ]);
    }
}
