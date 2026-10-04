<?php

namespace App\Filament\Resources\Ordens;

use App\Filament\Resources\Ordens\Pages\CapturarResultados;
use App\Filament\Resources\Ordens\Pages\CreateOrden;
use App\Filament\Resources\Ordens\Pages\EditOrden;
use App\Filament\Resources\Ordens\Pages\ListOrdens;
use App\Filament\Resources\Ordens\Schemas\OrdenForm;
use App\Filament\Resources\Ordens\Tables\OrdensTable;
use App\Models\Orden;
use App\Models\User;
use App\Traits\AuthorizesWithPermissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class OrdenResource extends Resource
{
    use AuthorizesWithPermissions;

    protected static ?string $model = Orden::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Gestión Clínica';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Orden de Laboratorio';

    protected static ?string $pluralModelLabel = 'Órdenes Clínicas';

    protected static ?string $slug = 'ordens';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        /** @var User|null $user */
        $user = auth()->user();

        if ($user) {
            $query->forUser($user);
        }

        return $query;
    }

    /**
     * El personal se autoriza con los permisos 'ordenes.*'; el paciente, con las reglas de abajo.
     */
    protected static function getPermissionPrefixes(?Model $record = null): array
    {
        return ['ordenes'];
    }

    /**
     * Indica si el usuario autenticado accede al panel como paciente.
     */
    public static function usuarioEsPaciente(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) $user?->hasRole('paciente');
    }

    public static function getPluralModelLabel(): string
    {
        return static::usuarioEsPaciente() ? 'Mis Órdenes' : parent::getPluralModelLabel();
    }

    /**
     * El paciente consulta sus propias órdenes (getEloquentQuery() las limita con forUser()).
     */
    public static function getViewAnyAuthorizationResponse(): Response
    {
        if (static::usuarioEsPaciente()) {
            return Response::allow();
        }

        return parent::getViewAnyAuthorizationResponse();
    }

    /**
     * Un paciente solo puede solicitar órdenes si tiene una ficha de paciente activa.
     */
    public static function getCreateAuthorizationResponse(): Response
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user?->hasRole('paciente')) {
            return $user->paciente()->where('activo', true)->exists()
                ? Response::allow()
                : Response::deny('Necesitas una ficha de paciente activa para solicitar órdenes.');
        }

        return parent::getCreateAuthorizationResponse();
    }

    /**
     * Los pacientes no pueden modificar órdenes, y el personal solo las que siguen pendientes o asignadas.
     *
     * @param  Orden  $record
     */
    public static function getEditAuthorizationResponse(Model $record): Response
    {
        if (static::usuarioEsPaciente()) {
            return Response::deny();
        }

        if (! $record->esEditable()) {
            return Response::deny('Solo se pueden editar órdenes pendientes o asignadas.');
        }

        return parent::getEditAuthorizationResponse($record);
    }

    /**
     * Un paciente solo puede cancelar sus órdenes mientras sigan en estado 'pendiente'.
     *
     * @param  Orden  $record
     */
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        if (static::usuarioEsPaciente()) {
            return $record->puedeCancelarlaElPaciente()
                ? Response::allow()
                : Response::deny('Solo puedes cancelar órdenes pendientes.');
        }

        return parent::getDeleteAuthorizationResponse($record);
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        if (static::usuarioEsPaciente()) {
            return Response::deny();
        }

        return parent::getDeleteAnyAuthorizationResponse();
    }

    public static function form(Schema $schema): Schema
    {
        return OrdenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdensTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrdens::route('/'),
            'create' => CreateOrden::route('/create'),
            'edit' => EditOrden::route('/{record}/edit'),
            'resultados' => CapturarResultados::route('/{record}/resultados'),
        ];
    }
}
