<?php

namespace App\Filament\Resources\Pacientes\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PacienteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información Personal')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('nombres')
                                ->label('Nombres')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('apellidos')
                                ->label('Apellidos')
                                ->required()
                                ->maxLength(100),
                            DatePicker::make('fecha_nacimiento')
                                ->label('Fecha de Nacimiento')
                                ->required()
                                ->maxDate(now()),
                            Select::make('genero')
                                ->label('Género')
                                ->options([
                                    'M' => 'Masculino',
                                    'F' => 'Femenino',
                                ])
                                ->required(),
                            TextInput::make('dui')
                                ->label('DUI')
                                ->mask('99999999-9')
                                ->placeholder('00000000-0')
                                ->maxLength(20),
                            TextInput::make('telefono')
                                ->label('Teléfono')
                                ->tel()
                                ->mask('9999-9999')
                                ->placeholder('0000-0000')
                                ->maxLength(20),
                        ]),
                    ]),

                Section::make('Cuenta de Usuario y Contacto')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('email')
                                ->label('Correo Electrónico')
                                ->email()
                                ->required()
                                ->maxLength(100),
                            TextInput::make('password')
                                ->label('Contraseña')
                                ->password()
                                ->revealable()
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->minLength(8)
                                ->dehydrated(fn (?string $state): bool => filled($state)),
                            Textarea::make('direccion')
                                ->label('Dirección')
                                ->columnSpanFull(),
                            Toggle::make('activo')
                                ->label('Activo')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }
}
