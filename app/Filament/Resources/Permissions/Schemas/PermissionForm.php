<?php

namespace App\Filament\Resources\Permissions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PermissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detalle del Permiso')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nombre del Permiso')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('slug')
                                ->label('Identificador (Slug)')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),
                            TextInput::make('group')
                                ->label('Módulo / Grupo')
                                ->placeholder('Ej: Ordenes, Catálogo, Usuarios')
                                ->maxLength(100),
                            Toggle::make('is_active')
                                ->label('Activo')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }
}
