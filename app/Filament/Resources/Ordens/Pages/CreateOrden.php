<?php

namespace App\Filament\Resources\Ordens\Pages;

use App\Filament\Resources\Ordens\OrdenResource;
use App\Models\User;
use App\Services\OrdenService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateOrden extends CreateRecord
{
    protected static string $resource = OrdenResource::class;

    public function getTitle(): string|Htmlable
    {
        return OrdenResource::usuarioEsPaciente() ? 'Solicitar Orden de Laboratorio' : parent::getTitle();
    }

    public function canCreateAnother(): bool
    {
        return OrdenResource::usuarioEsPaciente() ? false : parent::canCreateAnother();
    }

    protected function getCreateFormAction(): Action
    {
        $action = parent::getCreateFormAction();

        return OrdenResource::usuarioEsPaciente() ? $action->label('Solicitar Orden') : $action;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $itemIds = $data['items'] ?? [];
        $formattedItems = array_map(fn ($id): array => ['id' => (int) $id], $itemIds);

        /** @var User|null $user */
        $user = auth()->user();

        try {
            return app(OrdenService::class)->create([
                'paciente_id' => $data['paciente_id'] ?? null,
                'recepcionista_id' => $data['recepcionista_id'] ?? auth()->id(),
                'total_bruto' => (float) ($data['total_bruto'] ?? 0),
                'porcentaje_descuento' => (float) ($data['porcentaje_descuento'] ?? 0),
                'total_neto' => (float) ($data['total_neto'] ?? 0),
                'pago_parcial' => (bool) ($data['pago_parcial'] ?? false),
                'cantidad_pago_parcial' => (float) ($data['cantidad_pago_parcial'] ?? 0),
                'total_pagado' => (float) ($data['total_pagado'] ?? 0),
                'items' => $formattedItems,
            ], $user);
        } catch (\Exception $exception) {
            Notification::make()
                ->title('No se pudo registrar la orden')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            $this->halt();
        }
    }
}
