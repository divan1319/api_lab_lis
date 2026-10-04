<?php

namespace App\Filament\Resources\Ordens\Schemas;

use App\Filament\Resources\Ordens\OrdenResource;
use App\Models\ItemCatalogo;
use App\Models\Paciente;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OrdenForm
{
    public static function configure(Schema $schema): Schema
    {
        $esPaciente = OrdenResource::usuarioEsPaciente();

        return $schema
            ->columns(['default' => 1, 'xl' => 3])
            ->components([
                Group::make([
                    Section::make('Información del Paciente y Recepción')
                        ->hidden($esPaciente)
                        ->columns(['default' => 1, 'md' => 2])
                        ->schema([
                            Select::make('paciente_id')
                                ->label('Paciente')
                                ->options(function () {
                                    return Paciente::query()
                                        ->where('activo', true)
                                        ->get()
                                        ->mapWithKeys(fn (Paciente $p): array => [
                                            $p->id => "{$p->nombres} {$p->apellidos} (DUI: ".($p->dui ?: 'N/A').')',
                                        ]);
                                })
                                ->searchable()
                                ->required()
                                ->createOptionForm([
                                    Grid::make(['default' => 1, 'md' => 2])->schema([
                                        TextInput::make('nombres')->required(),
                                        TextInput::make('apellidos')->required(),
                                        DatePicker::make('fecha_nacimiento')->required()->maxDate(now()),
                                        Select::make('genero')->options(['M' => 'Masculino', 'F' => 'Femenino'])->required(),
                                        TextInput::make('dui')->mask('99999999-9'),
                                        TextInput::make('telefono')->tel()->mask('9999-9999'),
                                        TextInput::make('email')->email()->required(),
                                        TextInput::make('password')->password()->default('paciente123')->required(),
                                    ]),
                                ]),

                            Select::make('recepcionista_id')
                                ->label('Recepcionista')
                                ->options(fn () => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['admin', 'secretaria']))
                                    ->pluck('name', 'id'))
                                ->default(fn () => auth()->id())
                                ->required(),
                        ]),

                    Section::make($esPaciente ? 'Análisis a Solicitar' : 'Exámenes y Perfiles Solicitados')
                        ->description($esPaciente
                            ? 'Selecciona los exámenes o perfiles que deseas realizarte.'
                            : 'Selecciona los exámenes individuales o paquetes de análisis para la orden.')
                        ->schema([
                            Select::make('items')
                                ->label('Seleccionar Análisis')
                                ->options(function () {
                                    return ItemCatalogo::where('activo', true)
                                        ->get()
                                        ->mapWithKeys(fn (ItemCatalogo $item): array => [
                                            $item->id => "[{$item->codigo_interno}] {$item->nombre} (".ucfirst($item->tipo).') - $'.number_format($item->precio, 2),
                                        ]);
                                })
                                ->multiple()
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (Get $get, Set $set, ?array $state): void {
                                    self::calcularTotales($get, $set, $state);
                                }),
                        ]),
                ])->columnSpan(['xl' => 2]),

                Group::make([
                    Section::make('Condiciones de Pago y Descuento')
                        ->hidden($esPaciente)
                        ->schema([
                            Toggle::make('aplicar_descuento')
                                ->label('¿Aplicar Descuento?')
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::calcularTotales($get, $set)),

                            TextInput::make('porcentaje_descuento')
                                ->label('Porcentaje de Descuento (%)')
                                ->numeric()
                                ->default(0)
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->visible(fn (Get $get): bool => (bool) $get('aplicar_descuento'))
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::calcularTotales($get, $set)),

                            Toggle::make('pago_parcial')
                                ->label('¿Registrar Pago Parcial (Abono)?')
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::calcularTotales($get, $set)),

                            TextInput::make('cantidad_pago_parcial')
                                ->label('Cantidad Abonada ($)')
                                ->numeric()
                                ->prefix('$')
                                ->minValue(0)
                                ->visible(fn (Get $get): bool => (bool) $get('pago_parcial'))
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::calcularTotales($get, $set)),
                        ]),

                    Section::make('Resumen Financiero')
                        ->description($esPaciente
                            ? 'La orden quedará pendiente de pago; el saldo se cancela en recepción.'
                            : null)
                        ->columns(['default' => 1, 'sm' => 2])
                        ->schema([
                            TextInput::make('total_bruto')
                                ->label('Total Bruto')
                                ->prefix('$')
                                ->default(0.00)
                                ->readOnly()
                                ->hidden($esPaciente),

                            TextInput::make('monto_descuento')
                                ->label('Descuento ($)')
                                ->prefix('-$')
                                ->default(0.00)
                                ->readOnly()
                                ->dehydrated(false)
                                ->hidden($esPaciente),

                            TextInput::make('total_neto')
                                ->label($esPaciente ? 'Total Estimado' : 'Total Neto')
                                ->prefix('$')
                                ->default(0.00)
                                ->readOnly()
                                ->columnSpan($esPaciente ? 'full' : 1),

                            TextInput::make('total_pagado')
                                ->label('Abono Cobrado')
                                ->prefix('$')
                                ->default(0.00)
                                ->readOnly()
                                ->dehydrated(false)
                                ->hidden($esPaciente),

                            TextInput::make('saldo_pendiente')
                                ->label('Saldo a Cobrar al Entregar')
                                ->prefix('$')
                                ->default(0.00)
                                ->readOnly()
                                ->dehydrated(false)
                                ->columnSpanFull()
                                ->hidden($esPaciente),
                        ]),
                ])->columnSpan(['xl' => 1]),
            ]);
    }

    public static function calcularTotales(Get $get, Set $set, ?array $itemsState = null): void
    {
        $selectedIds = $itemsState ?? $get('items') ?? [];
        $totalBruto = 0.0;

        if (! empty($selectedIds)) {
            $totalBruto = (float) ItemCatalogo::whereIn('id', $selectedIds)->sum('precio');
        }

        $set('total_bruto', number_format($totalBruto, 2, '.', ''));

        $aplicarDescuento = (bool) $get('aplicar_descuento');
        $porcentajeDesc = $aplicarDescuento ? (float) ($get('porcentaje_descuento') ?? 0) : 0.0;
        $montoDescuento = round(($totalBruto * $porcentajeDesc) / 100, 2);

        $set('monto_descuento', number_format($montoDescuento, 2, '.', ''));

        $totalNeto = max(0, round($totalBruto - $montoDescuento, 2));
        $set('total_neto', number_format($totalNeto, 2, '.', ''));

        $pagoParcial = (bool) $get('pago_parcial');
        if ($pagoParcial) {
            $abono = (float) ($get('cantidad_pago_parcial') ?? 0);
            $totalPagado = min($totalNeto, $abono);
        } else {
            $totalPagado = 0.0;
        }

        $set('total_pagado', number_format($totalPagado, 2, '.', ''));
        $set('saldo_pendiente', number_format(max(0, $totalNeto - $totalPagado), 2, '.', ''));
    }
}
