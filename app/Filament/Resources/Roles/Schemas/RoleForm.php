<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'xl' => 3])
            ->components([
                Section::make('Información del Rol')
                    ->columnSpan(['xl' => 2])
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255)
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
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Descripción')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Estado')
                    ->columnSpan(['xl' => 1])
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Activo')
                            ->default(true),
                    ]),

                Section::make('Menús Asignados')
                    ->description('Selecciona los menús del sistema a los que tendrán acceso los usuarios con este rol.')
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('menus')
                            ->label('Menús del Sistema')
                            ->relationship(
                                name: 'menus',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn ($query) => $query->orderBy('parent_id')->orderBy('sort_order')
                            )
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->parent_id
                                ? "└─ {$record->name} ({$record->slug})"
                                : "{$record->name} ({$record->slug})"
                            )
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                            ->searchable()
                            ->bulkToggleable(),
                    ]),

                Section::make('Permisos Asignados')
                    ->description('Selecciona los permisos que tendrán los usuarios con este rol.')
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('permissions')
                            ->label('Permisos')
                            ->relationship('permissions', 'name')
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                            ->searchable()
                            ->bulkToggleable(),
                    ]),
            ]);
    }
}
