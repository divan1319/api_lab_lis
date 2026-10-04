<?php

namespace App\Filament\Resources\Menus\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Menú')
                    ->description(fn ($record) => $record->parent ? "Padre: {$record->parent->name}" : null)
                    ->icon(fn ($record) => $record->filament_icon)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('icon')
                    ->label('Icono')
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('slug')
                    ->label('Identificador')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('route')
                    ->label('Ruta / URL')
                    ->fontFamily('mono')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'link' => 'info',
                        'dropdown' => 'primary',
                        'header' => 'warning',
                        'divider' => 'gray',
                        'detail' => 'purple',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'link' => 'Enlace',
                        'dropdown' => 'Desplegable',
                        'header' => 'Encabezado',
                        'divider' => 'Divisor',
                        'detail' => 'Detalle',
                        default => ucfirst($state),
                    }),

                TextColumn::make('roles_count')
                    ->label('Roles con Acceso')
                    ->counts('roles')
                    ->badge()
                    ->color('success'),

                TextColumn::make('sort_order')
                    ->label('Orden')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo de Menú')
                    ->options([
                        'link' => 'Enlace',
                        'dropdown' => 'Desplegable',
                        'header' => 'Encabezado',
                        'divider' => 'Divisor',
                        'detail' => 'Detalle',
                    ]),
                SelectFilter::make('parent_id')
                    ->label('Menú Padre')
                    ->relationship('parent', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Estado Activo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
