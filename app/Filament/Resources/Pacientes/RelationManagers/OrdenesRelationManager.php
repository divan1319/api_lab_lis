<?php

namespace App\Filament\Resources\Pacientes\RelationManagers;

use App\Filament\Resources\Ordens\OrdenResource;
use App\Models\Orden;
use App\Models\User;
use App\Services\ReporteLaboratorioService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class OrdenesRelationManager extends RelationManager
{
    protected static string $relationship = 'ordenes';

    protected static ?string $title = 'Historial de Órdenes y Resultados';

    /**
     * Se muestra a quien pueda consultar órdenes (permiso 'ordenes.view').
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return OrdenResource::canViewAny();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();
        $esPaciente = OrdenResource::usuarioEsPaciente();
        $personalPuedeVerResultados = Orden::personalPuedeVerResultados($user);
        $puedeDescargarReporte = Gate::allows('ordenes.download-report');

        return $table
            ->modifyQueryUsing(function (Builder $query): void {
                /** @var User|null $user */
                $user = auth()->user();

                $query->forUser($user);
            })
            ->recordTitleAttribute('codigo_orden')
            ->columns([
                TextColumn::make('codigo_orden')
                    ->label('Código')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->copyable()
                    ->searchable(),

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

                TextColumn::make('total_neto')
                    ->label('Total')
                    ->money('USD', locale: 'es_SV'),

                TextColumn::make('total_pagado')
                    ->label('Abonado')
                    ->money('USD', locale: 'es_SV'),

                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('resultados')
                    ->label($esPaciente ? 'Ver Resultados' : 'Resultados')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('primary')
                    ->visible(fn (Orden $record): bool => $esPaciente ? $record->tieneResultadosValidados() : $personalPuedeVerResultados)
                    ->url(fn (Orden $record): string => route('filament.dashboard.resources.ordens.resultados', ['record' => $record])),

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
            ]);
    }
}
