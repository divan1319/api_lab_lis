<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del Menú')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nombre del Menú')
                                ->required()
                                ->maxLength(100)
                                ->placeholder('Ej: Pacientes, Configuración')
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                    if ($operation === 'create' && $state) {
                                        $set('slug', Str::slug($state));
                                    }
                                }),

                            TextInput::make('slug')
                                ->label('Identificador (Slug)')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(100)
                                ->placeholder('Ej: pacientes, accesos')
                                ->helperText('Identificador único del menú'),

                            TextInput::make('route')
                                ->label('Ruta / URL')
                                ->maxLength(255)
                                ->placeholder('Ej: /dashboard/pacientes')
                                ->helperText('Ruta de navegación dentro del panel o aplicación'),

                            TextInput::make('icon')
                                ->label('Icono')
                                ->maxLength(100)
                                ->placeholder('Ej: heroicon-o-users, heroicon-o-bars-3-bottom-left')
                                ->helperText('Nombre del icono Heroicons'),
                        ]),

                        Grid::make(3)->schema([
                            Select::make('type')
                                ->label('Tipo de Menú')
                                ->required()
                                ->options([
                                    'link' => 'Link (Enlace directo)',
                                    'dropdown' => 'Dropdown (Desplegable)',
                                    'header' => 'Header (Título de sección)',
                                    'divider' => 'Divider (Línea divisoria)',
                                    'detail' => 'Detail (Detalle)',
                                ])
                                ->default('link'),

                            Select::make('parent_id')
                                ->label('Menú Padre')
                                ->placeholder('Sin padre (Menú raíz)')
                                ->relationship(
                                    name: 'parent',
                                    titleAttribute: 'name',
                                    ignoreRecord: true,
                                )
                                ->searchable(),

                            TextInput::make('sort_order')
                                ->label('Orden (Sort Order)')
                                ->numeric()
                                ->default(0)
                                ->step(1),
                        ]),

                        Toggle::make('is_active')
                            ->label('Menú Activo')
                            ->default(true),
                    ]),

                Section::make('Roles con Acceso')
                    ->description('Selecciona los roles que tendrán acceso y visibilidad a este menú.')
                    ->schema([
                        CheckboxList::make('roles')
                            ->label('Roles Asignados')
                            ->relationship('roles', 'name')
                            ->columns(3)
                            ->searchable()
                            ->bulkToggleable(),
                    ]),
            ]);
    }
}
