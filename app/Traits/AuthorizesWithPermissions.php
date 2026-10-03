<?php

namespace App\Traits;

use BackedEnum;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Autoriza un recurso de Filament con el catálogo de permisos del sistema.
 *
 * Traduce cada habilidad de Filament (viewAny, create, update, delete…) al slug del
 * permiso correspondiente (ej. 'ordenes.view'), que evalúa el Gate::before registrado
 * en AppServiceProvider: el administrador siempre pasa y el resto de roles necesita
 * tener el permiso asignado desde "Roles y Permisos".
 */
trait AuthorizesWithPermissions
{
    /**
     * Prefijos de permiso que habilitan la acción (ej. ['ordenes']); basta con que uno la permita.
     *
     * @return array<int, string>
     */
    abstract protected static function getPermissionPrefixes(?Model $record = null): array;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (static::shouldSkipAuthorization()) {
            return Response::allow();
        }

        $verbo = static::getPermissionVerb($action);

        if ($verbo === null) {
            return Response::deny();
        }

        $respuesta = Response::deny();

        foreach (static::getPermissionPrefixes($record) as $prefijo) {
            $respuesta = Gate::forUser(Filament::auth()->user())->inspect("{$prefijo}.{$verbo}");

            if ($respuesta->allowed()) {
                return $respuesta;
            }
        }

        return $respuesta;
    }

    /**
     * Verbo del catálogo de permisos (view, create, edit, delete) que corresponde a una habilidad de Filament.
     */
    protected static function getPermissionVerb(string|UnitEnum $action): ?string
    {
        $action = match (true) {
            $action instanceof BackedEnum => $action->value,
            $action instanceof UnitEnum => $action->name,
            default => $action,
        };

        return match ($action) {
            'viewAny', 'view' => 'view',
            'create', 'replicate' => 'create',
            'update', 'reorder' => 'edit',
            'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny', 'restore', 'restoreAny' => 'delete',
            default => null,
        };
    }
}
