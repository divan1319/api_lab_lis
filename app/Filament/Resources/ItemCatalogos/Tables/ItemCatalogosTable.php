<?php

namespace App\Filament\Resources\ItemCatalogos\Tables;

use App\Models\ItemCatalogo;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ItemCatalogosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_interno')
                    ->label('Código')
                    ->badge()
                    ->color('info')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'perfil' => 'Perfil',
                        'examen' => 'Examen',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'perfil' => 'warning',
                        'examen' => 'primary',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('categoriaItemCatalogo.nombre')
                    ->label('Categoría')
                    ->placeholder('Sin Categoría')
                    ->sortable(),
                TextColumn::make('precio')
                    ->label('Precio')
                    ->money('USD', locale: 'es_SV')
                    ->sortable(),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options([
                        'examen' => 'Examen',
                        'perfil' => 'Perfil',
                    ]),
                SelectFilter::make('categoria_item_catalogo_id')
                    ->label('Categoría')
                    ->relationship('categoriaItemCatalogo', 'nombre'),
                TernaryFilter::make('activo')
                    ->label('Activo'),
            ])
            ->recordActions([
                Action::make('estructura')
                    ->label('Estructura Técnica')
                    ->icon(Heroicon::OutlinedSquare3Stack3d)
                    ->color('success')
                    ->visible(fn (ItemCatalogo $record): bool => $record->tipo === 'examen')
                    ->url(fn (ItemCatalogo $record): string => route('filament.dashboard.resources.item-catalogos.estructura', ['record' => $record])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
