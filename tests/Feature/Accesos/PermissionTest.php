<?php

namespace Tests\Feature\Accesos;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUserWithPermissions(['permisos.view', 'permisos.create', 'permisos.edit', 'permisos.delete']);
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_permissions_paginated(): void
    {
        Permission::create(['name' => 'Crear Paciente', 'slug' => 'pacientes.crear', 'group' => 'Pacientes']);
        Permission::create(['name' => 'Editar Paciente', 'slug' => 'pacientes.editar', 'group' => 'Pacientes']);

        $response = $this->getJson('/api/accesos/permisos?paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data' => [
                    '*' => ['id', 'name', 'slug', 'group', 'is_active', 'roles_count'],
                ],
                'total',
            ]);
    }

    public function test_can_list_permissions_grouped(): void
    {
        Permission::create(['name' => 'Crear Paciente', 'slug' => 'pacientes.crear', 'group' => 'Pacientes']);
        Permission::create(['name' => 'Crear Orden', 'slug' => 'ordenes.crear', 'group' => 'Ordenes']);

        $response = $this->getJson('/api/accesos/permisos?grouped=true');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'Pacientes',
                'Ordenes',
            ]);
    }

    public function test_can_create_permission(): void
    {
        $payload = [
            'name' => 'Eliminar Examen',
            'slug' => 'examenes.eliminar',
            'group' => 'Examenes',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/accesos/permisos', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Eliminar Examen')
            ->assertJsonPath('slug', 'examenes.eliminar');

        $this->assertDatabaseHas('permissions', ['slug' => 'examenes.eliminar']);
    }

    public function test_create_permission_validates_unique_slug(): void
    {
        Permission::create(['name' => 'Ver Todo', 'slug' => 'general.ver']);

        $response = $this->postJson('/api/accesos/permisos', [
            'name' => 'Ver Todo 2',
            'slug' => 'general.ver',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['slug']);
    }

    public function test_can_update_permission(): void
    {
        $perm = Permission::create(['name' => 'Descargar PDF', 'slug' => 'ordenes.pdf', 'group' => 'Ordenes']);

        $response = $this->putJson("/api/accesos/permisos/{$perm->id}", [
            'name' => 'Descargar Reporte PDF',
            'slug' => 'ordenes.pdf',
            'group' => 'Reportes',
        ]);

        $response->assertStatus(200)->assertJsonPath('name', 'Descargar Reporte PDF');
        $this->assertDatabaseHas('permissions', ['id' => $perm->id, 'name' => 'Descargar Reporte PDF', 'group' => 'Reportes']);
    }

    public function test_update_permission_invalidates_cache(): void
    {
        $perm = Permission::create(['name' => 'Acceso Admin', 'slug' => 'admin.access']);
        $role = Role::create(['name' => 'Superadmin', 'slug' => 'superadmin']);
        $role->permissions()->attach($perm->id);

        $targetUser = User::factory()->create();
        $targetUser->roles()->attach($role->id);

        Cache::put("user_data_{$targetUser->id}", ['cached' => true], 3600);
        $this->assertTrue(Cache::has("user_data_{$targetUser->id}"));

        $this->putJson("/api/accesos/permisos/{$perm->id}", [
            'name' => 'Acceso Superadmin',
            'slug' => 'admin.access',
        ]);

        $this->assertFalse(Cache::has("user_data_{$targetUser->id}"));
    }

    public function test_can_soft_delete_permission(): void
    {
        $perm = Permission::create(['name' => 'Temporal', 'slug' => 'temp.perm']);

        $response = $this->deleteJson("/api/accesos/permisos/{$perm->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('permissions', ['id' => $perm->id]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function permissionRoutes(): array
    {
        return [
            'index' => ['getJson', '/api/accesos/permisos'],
            'show' => ['getJson', '/api/accesos/permisos/{permiso}'],
            'store' => ['postJson', '/api/accesos/permisos'],
            'update' => ['putJson', '/api/accesos/permisos/{permiso}'],
            'destroy' => ['deleteJson', '/api/accesos/permisos/{permiso}'],
        ];
    }

    #[DataProvider('permissionRoutes')]
    public function test_user_without_permisos_permissions_gets_403(string $method, string $uri): void
    {
        $permiso = Permission::create(['name' => 'Ver Reportes', 'slug' => 'reportes.ver']);
        Sanctum::actingAs(User::factory()->create());

        $this->{$method}(str_replace('{permiso}', (string) $permiso->id, $uri))
            ->assertForbidden();
    }
}
