<?php

namespace App\Filament\Resources\CategoriaItemCatalogos\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoriaItemCatalogoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detalle de la Categoría')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('codigo')
                                ->label('Código')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(50),
                            TextInput::make('nombre')
                                ->label('Nombre de la Categoría')
                                ->required()
                                ->maxLength(255),
                            Toggle::make('activo')
                                ->label('Activo')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }
}
