<?php

namespace App\Filament\Resources\Ordens\Tables;

use App\Filament\Resources\Ordens\OrdenResource;
use App\Models\Orden;
use App\Models\User;
use App\Services\OrdenService;
use App\Services\ReporteLaboratorioService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

class OrdensTable
{
    public static function configure(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();
        $esPaciente = OrdenResource::usuarioEsPaciente();
        $puedeCapturarResultados = Gate::allows('resultados.capture');
        $personalPuedeVerResultados = Orden::personalPuedeVerResultados($user);
        $puedeDescargarReporte = Gate::allows('ordenes.download-report');

        return $table
            ->columns([
                TextColumn::make('codigo_orden')
                    ->label('Código')
                    ->copyable()
                    ->searchable()
                    ->fontFamily('mono')
                    ->size(TextSize::Small)
                    ->weight('bold')
                    ->description(fn (Orden $record): string => $record->created_at?->format('d/m/Y H:i') ?? '')
                    ->sortable(),

                TextColumn::make('paciente')
                    ->label('Paciente')
                    ->formatStateUsing(fn ($record): string => "{$record->paciente?->nombres} {$record->paciente?->apellidos}")
                    ->description(fn (Orden $record): string => 'DUI: '.($record->paciente?->dui ?? 'N/A'))
                    ->hidden($esPaciente)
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

                TextColumn::make('detalles.item.nombre')
                    ->label('Análisis')
                    ->badge()
                    ->color('gray')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->toggleable(isToggledHiddenByDefault: ! $esPaciente),

                TextColumn::make('tecnico.name')
                    ->label('Técnico')
                    ->placeholder('Sin asignar')
                    ->searchable()
                    ->hidden($esPaciente)
                    ->toggleable(),

                TextColumn::make('total_neto')
                    ->label('Total Neto')
                    ->money('USD', locale: 'es_SV')
                    ->description(fn (Orden $record): ?string => $record->porcentaje_descuento > 0
                        ? "-{$record->porcentaje_descuento}% (Bruto: $".number_format($record->total_bruto, 2).')'
                        : null)
                    ->sortable(),

                TextColumn::make('total_pagado')
                    ->label('Cobrado')
                    ->money('USD', locale: 'es_SV')
                    ->description(fn (Orden $record): string => match (true) {
                        $record->estado === 'entregada' || $record->saldoPendiente() <= 0 => 'Pagado Completo',
                        $record->pago_parcial => 'Saldo: $'.number_format($record->saldoPendiente(), 2),
                        default => 'Pendiente de Pago',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                    ->options(fn () => User::whereHas('roles', fn ($q) => $q->where('slug', 'tecnico'))->pluck('name', 'id'))
                    ->hidden($esPaciente),
            ])
            ->recordActions([
                Action::make('capturarResultados')
                    ->label($esPaciente ? 'Ver Resultados' : 'Resultados')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('primary')
                    ->unless($esPaciente, fn (Action $action): Action => $action
                        ->iconButton()
                        ->tooltip($puedeCapturarResultados ? 'Capturar resultados' : 'Ver resultados'))
                    ->visible(fn (Orden $record): bool => $esPaciente ? $record->tieneResultadosValidados() : $personalPuedeVerResultados)
                    ->url(fn (Orden $record): string => route('filament.dashboard.resources.ordens.resultados', ['record' => $record])),

                ActionGroup::make([
                    Action::make('asignarTecnico')
                        ->label('Asignar Técnico')
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->color('info')
                        ->authorize('ordenes.assign-technician')
                        ->visible(fn (Orden $record): bool => ! $esPaciente && in_array($record->estado, ['pendiente', 'asignada']))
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
                        ->authorize('ordenes.deliver')
                        ->visible(fn (Orden $record): bool => ! $esPaciente && $record->estado === 'validada')
                        ->requiresConfirmation()
                        ->modalHeading('Confirmar Entrega y Cobro Final')
                        ->modalDescription(fn (Orden $record): HtmlString => self::resumenDeCobro($record))
                        ->modalSubmitActionLabel(fn (Orden $record): string => $record->saldoPendiente() > 0
                            ? 'Cobrar $'.number_format($record->saldoPendiente(), 2).' y entregar'
                            : 'Confirmar entrega')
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
                        ->visible(fn (Orden $record): bool => $esPaciente ? $record->tieneResultadosValidados() : $puedeDescargarReporte)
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

                    self::eliminarOrdenAction($esPaciente),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Desglose del cobro que muestra el modal de entrega: total, lo ya abonado y lo que falta cobrar.
     */
    private static function resumenDeCobro(Orden $record): HtmlString
    {
        $formatear = fn (float $monto): string => '$'.number_format($monto, 2);
        $saldo = $record->saldoPendiente();

        $mensaje = $saldo > 0
            ? 'Al confirmar se registra el cobro del saldo y la orden pasa al estado final <strong>Entregada</strong>.'
            : 'La orden ya está pagada; al confirmar pasa al estado final <strong>Entregada</strong>.';

        return new HtmlString(
            '<div class="space-y-1 text-left">'
            .'<p>Total de la orden: <strong>'.$formatear((float) $record->total_neto).'</strong></p>'
            .'<p>Ya abonado: <strong>'.$formatear((float) $record->total_pagado).'</strong></p>'
            .'<p>A cobrar ahora: <strong>'.$formatear($saldo).'</strong></p>'
            .'<p class="pt-2">'.$mensaje.'</p>'
            .'</div>'
        );
    }

    /**
     * Elimina la orden aplicando las reglas de negocio de OrdenService.
     *
     * Para el paciente se presenta como "Cancelar Orden" y solo está disponible
     * mientras la orden siga 'pendiente' (ver OrdenResource::canDelete()).
     */
    private static function eliminarOrdenAction(bool $esPaciente): DeleteAction
    {
        $action = DeleteAction::make()
            ->visible(fn (Orden $record): bool => in_array($record->estado, ['pendiente', 'asignada']))
            ->using(function (Orden $record): bool {
                try {
                    /** @var User|null $user */
                    $user = auth()->user();
                    app(OrdenService::class)->destroy($record->id, $user);

                    return true;
                } catch (\Throwable $th) {
                    Notification::make()
                        ->title('No se pudo eliminar la orden: '.$th->getMessage())
                        ->danger()
                        ->send();

                    return false;
                }
            });

        if ($esPaciente) {
            $action
                ->label('Cancelar Orden')
                ->icon(Heroicon::OutlinedXCircle)
                ->modalHeading('Cancelar orden de laboratorio')
                ->modalDescription('La orden se eliminará y no podrá recuperarse. ¿Deseas continuar?')
                ->modalSubmitActionLabel('Sí, cancelar orden')
                ->successNotificationTitle('Orden cancelada');
        }

        return $action;
    }
}
