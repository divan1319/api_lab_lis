<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Filament\Resources\Menus\MenuResource;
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

class RolesRelationManager extends RelationManager
{
    protected static string $relationship = 'roles';

    protected static ?string $title = 'Roles con Acceso a este Menú';

    /**
     * Visible para quien pueda ver menús; vincular o desvincular roles exige 'menus.edit' (ver las acciones).
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return MenuResource::canViewAny();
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
                    ->label('Nombre del Rol')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('Identificador (Slug)')
                    ->badge()
                    ->color('info'),

                TextColumn::make('description')
                    ->label('Descripción')
                    ->limit(50),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->authorize('menus.edit')
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make()
                    ->authorize('menus.edit'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->authorize('menus.edit'),
                ]),
            ]);
    }
}
