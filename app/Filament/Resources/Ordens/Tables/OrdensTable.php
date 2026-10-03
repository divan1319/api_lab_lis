<?php

namespace App\Filament\Resources\Ordens\Tables;

use App\Models\Orden;
use App\Models\User;
use App\Services\OrdenService;
use App\Services\ReporteLaboratorioService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class OrdensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_orden')
                    ->label('Código')
                    ->copyable()
                    ->searchable()
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('paciente')
                    ->label('Paciente')
                    ->formatStateUsing(fn ($record): string => "{$record->paciente?->nombres} {$record->paciente?->apellidos}")
                    ->description(fn (Orden $record): string => 'DUI: '.($record->paciente?->dui ?? 'N/A'))
                    ->searchable(query: function ($query, string $search) {
                        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                        $query->whereHas('paciente', function ($q) use ($search, $like) {
                            $q->where('nombres', $like, "%{$search}%")
                                ->orWhere('apellidos', $like, "%{$search}%")
                                ->orWhere('dui', $like, "%{$search}%");
                        });
                    }),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pendiente' => 'Pendiente',
                        'asignada' => 'Asignada',
                        'en_proceso' => 'En Proceso',
                        'validada' => 'Validada',
                        'entregada' => 'Entregada',
                        'anulada' => 'Anulada',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente' => 'gray',
                        'asignada' => 'info',
                        'en_proceso' => 'warning',
                        'validada' => 'success',
                        'entregada' => 'primary',
                        'anulada' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('tecnico.name')
                    ->label('Técnico Asignado')
                    ->placeholder('Sin asignar')
                    ->searchable(),

                TextColumn::make('total_neto')
                    ->label('Total Neto')
                    ->money('USD')
                    ->description(fn (Orden $record): ?string => $record->porcentaje_descuento > 0
                        ? "-{$record->porcentaje_descuento}% (Bruto: $".number_format($record->total_bruto, 2).')'
                        : null)
                    ->sortable(),

                TextColumn::make('total_pagado')
                    ->label('Cobrado')
                    ->money('USD')
                    ->description(fn (Orden $record): string => match (true) {
                        $record->estado === 'entregada' || $record->total_pagado >= $record->total_neto => 'Pagado Completo',
                        $record->pago_parcial => 'Saldo Pendiente: $'.number_format(max(0, $record->total_neto - $record->total_pagado), 2),
                        default => 'Pendiente de Pago',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'asignada' => 'Asignada',
                        'en_proceso' => 'En Proceso',
                        'validada' => 'Validada',
                        'entregada' => 'Entregada',
                    ]),

                SelectFilter::make('tecnico_id')
                    ->label('Técnico')
                    ->options(fn () => User::whereHas('roles', fn ($q) => $q->where('slug', 'tecnico'))->pluck('name', 'id')),
            ])
            ->recordActions([
                Action::make('capturarResultados')
                    ->label('Resultados')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('primary')
                    ->url(fn (Orden $record): string => route('filament.dashboard.resources.ordens.resultados', ['record' => $record])),

                Action::make('asignarTecnico')
                    ->label('Asignar Técnico')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('info')
                    ->visible(fn (Orden $record): bool => in_array($record->estado, ['pendiente', 'asignada']))
                    ->schema([
                        Select::make('tecnico_id')
                            ->label('Técnico Responsable')
                            ->options(fn () => User::whereHas('roles', fn ($q) => $q->where('slug', 'tecnico'))->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(function (Orden $record, array $data): void {
                        $record->update([
                            'tecnico_id' => $data['tecnico_id'],
                            'estado' => 'asignada',
                        ]);

                        Notification::make()
                            ->title('Técnico asignado exitosamente')
                            ->success()
                            ->send();
                    }),

                Action::make('entregarCobro')
                    ->label('Entregar y Cobrar')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (Orden $record): bool => $record->estado === 'validada')
                    ->requiresConfirmation()
                    ->modalHeading('Confirmar Entrega y Cobro Final')
                    ->modalDescription(fn (Orden $record): string => 'Al entregar la orden, se liquidará cualquier saldo pendiente de $'.number_format(max(0, $record->total_neto - $record->total_pagado), 2)." y pasará al estado final 'Entregada'.")
                    ->action(function (Orden $record): void {
                        /** @var User|null $user */
                        $user = auth()->user();
                        app(OrdenService::class)->entregar($record->id, $user);

                        Notification::make()
                            ->title('Orden entregada y liquidada exitosamente')
                            ->success()
                            ->send();
                    }),

                Action::make('descargarPdf')
                    ->label('Descargar PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(function (Orden $record) {
                        try {
                            /** @var User|null $user */
                            $user = auth()->user();
                            $res = app(ReporteLaboratorioService::class)->generarReportePdf($record->id, $user);

                            return response()->streamDownload(function () use ($res): void {
                                echo $res['pdf'];
                            }, $res['filename'], [
                                'Content-Type' => 'application/pdf',
                            ]);
                        } catch (\Throwable $th) {
                            Notification::make()
                                ->title('Error al generar PDF: '.$th->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Orden $record): bool => in_array($record->estado, ['pendiente', 'asignada'])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
