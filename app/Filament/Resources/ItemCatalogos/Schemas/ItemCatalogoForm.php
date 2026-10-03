<?php

namespace App\Filament\Resources\ItemCatalogos\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ItemCatalogoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'xl' => 3])
            ->components([
                Section::make('Información Comercial del Ítem')
                    ->columnSpan(['xl' => 2])
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('tipo')
                            ->label('Tipo de Ítem')
                            ->options([
                                'examen' => 'Examen Individual',
                                'perfil' => 'Perfil / Paquete de Exámenes',
                            ])
                            ->required()
                            ->default('examen')
                            ->live(),

                        Select::make('categoria_item_catalogo_id')
                            ->label('Categoría')
                            ->relationship('categoriaItemCatalogo', 'nombre')
                            ->preload()
                            ->searchable(),

                        TextInput::make('nombre')
                            ->label('Nombre del Examen / Perfil')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),

                        Textarea::make('descripcion')
                            ->label('Descripción o Indicaciones')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Precio y Estado')
                    ->columnSpan(['xl' => 1])
                    ->schema([
                        TextInput::make('precio')
                            ->label('Precio ($)')
                            ->numeric()
                            ->prefix('$')
                            ->default(0.00)
                            ->required(),

                        Toggle::make('activo')
                            ->label('Activo en Catálogo')
                            ->default(true),
                    ]),

                Section::make('Composición del Perfil')
                    ->description('Selecciona los exámenes individuales que componen este perfil.')
                    ->visible(fn (Get $get): bool => $get('tipo') === 'perfil')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('examenes')
                            ->label('Exámenes Incluidos')
                            ->relationship(
                                name: 'examenes',
                                titleAttribute: 'nombre',
                                modifyQueryUsing: fn (Builder $query) => $query->where('tipo', 'examen')->where('activo', true)
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->required(fn (Get $get): bool => $get('tipo') === 'perfil'),
                    ]),
            ]);
    }
}
