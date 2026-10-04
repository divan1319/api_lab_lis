<?php

namespace App\Filament\Resources\Ordens\Pages;

use App\Filament\Resources\Ordens\OrdenResource;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\User;
use App\Services\OrdenService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOrden extends EditRecord
{
    protected static string $resource = OrdenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Carga en el formulario los análisis de la orden y su resumen financiero.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Orden $orden */
        $orden = $this->getRecord();
        $formatear = fn (float $monto): string => number_format($monto, 2, '.', '');

        return [
            ...$data,
            'items' => $orden->detalles()->pluck('item_id')->all(),
            'aplicar_descuento' => (float) $orden->porcentaje_descuento > 0,
            'total_bruto' => $formatear((float) $orden->total_bruto),
            'monto_descuento' => $formatear((float) $orden->total_bruto - (float) $orden->total_neto),
            'total_neto' => $formatear((float) $orden->total_neto),
            'total_pagado' => $formatear((float) $orden->total_pagado),
            'saldo_pendiente' => $formatear($orden->saldoPendiente()),
        ];
    }

    /**
     * Guarda los cambios con OrdenService, que sincroniza los análisis y recalcula los montos
     * con los precios vigentes del catálogo.
     *
     * @param  Orden  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $itemIds = array_map('intval', $data['items'] ?? []);

        $payload = [
            'paciente_id' => $data['paciente_id'] ?? $record->paciente_id,
            'recepcionista_id' => $data['recepcionista_id'] ?? $record->recepcionista_id,
            'items' => array_map(fn (int $id): array => ['id' => $id], $itemIds),
            'total_bruto' => (float) ItemCatalogo::query()->whereIn('id', $itemIds)->sum('precio'),
            'porcentaje_descuento' => empty($data['aplicar_descuento']) ? 0.0 : (float) ($data['porcentaje_descuento'] ?? 0),
        ];

        // El abono solo se envía si cambió, para no alterar lo que ya se registró como cobrado.
        $pagoParcial = (bool) ($data['pago_parcial'] ?? false);
        $cantidadPagoParcial = $pagoParcial ? (float) ($data['cantidad_pago_parcial'] ?? 0) : null;
        $cantidadActual = $record->cantidad_pago_parcial === null ? null : (float) $record->cantidad_pago_parcial;

        if ($pagoParcial !== (bool) $record->pago_parcial || $cantidadPagoParcial !== $cantidadActual) {
            $payload['pago_parcial'] = $pagoParcial;
            $payload['cantidad_pago_parcial'] = $cantidadPagoParcial;
        }

        /** @var User|null $user */
        $user = auth()->user();

        try {
            return app(OrdenService::class)->update($record->id, $payload, $user);
        } catch (\Exception $exception) {
            Notification::make()
                ->title('No se pudo actualizar la orden')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            $this->halt();
        }
    }
}
