<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Asigna los permisos por defecto de secretarias y técnicos.
 *
 * Es idempotente: solo agrega los permisos que falten y conserva cualquier
 * permiso asignado manualmente desde "Roles y Permisos". El administrador no
 * lo necesita porque Gate::before le concede todo.
 */
class RolePermissionsSeeder extends Seeder
{
    /**
     * @var array<string, array<int, string>>
     */
    public const PERMISOS_POR_ROL = [
        'secretaria' => [
            'ordenes.view',
            'ordenes.create',
            'ordenes.edit',
            'ordenes.delete',
            'ordenes.assign-technician',
            'ordenes.deliver',
            'ordenes.download-report',
            'resultados.view',
            'resultados.capture',
            'resultados.validate',
            'pacientes.view',
            'pacientes.create',
            'pacientes.edit',
            'tecnicos.view',
            'exams.view',
            'profiles.view',
            'categorias.view',
        ],
        'tecnico' => [
            'ordenes.view',
            'ordenes.download-report',
            'resultados.view',
            'resultados.capture',
            'resultados.validate',
            'pacientes.view',
            'exams.view',
            'profiles.view',
            'categorias.view',
        ],
    ];

    public function run(): void
    {
        foreach (self::PERMISOS_POR_ROL as $rolSlug => $permisoSlugs) {
            $rol = Role::query()->where('slug', $rolSlug)->first();

            if (! $rol) {
                continue;
            }

            $permisoIds = Permission::query()->whereIn('slug', $permisoSlugs)->pluck('id');

            $rol->permissions()->syncWithoutDetaching($permisoIds);
        }
    }
}
