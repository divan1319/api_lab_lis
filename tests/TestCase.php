<?php

namespace Tests;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * Crea un usuario cuyo único rol tiene exactamente los permisos indicados.
     *
     * @param  array<int, string>  $permisoSlugs
     */
    protected function createUserWithPermissions(array $permisoSlugs): User
    {
        $sufijo = Str::lower(Str::random(8));
        $rol = Role::create([
            'name' => "Rol de prueba {$sufijo}",
            'slug' => "rol-prueba-{$sufijo}",
            'is_active' => true,
        ]);

        $permisoIds = collect($permisoSlugs)->map(
            fn (string $slug): int => Permission::firstOrCreate(['slug' => $slug], ['name' => $slug])->id
        );
        $rol->permissions()->sync($permisoIds);

        $user = User::factory()->create();
        $user->roles()->sync([$rol->id]);

        return $user;
    }
}
