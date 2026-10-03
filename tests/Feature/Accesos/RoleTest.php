<?php

namespace Tests\Feature\Accesos;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUserWithPermissions(['roles.view', 'roles.create', 'roles.edit', 'roles.delete']);
    }

    public function test_unauthenticated_user_gets_401(): void
    {
        $response = $this->getJson('/api/accesos/roles');
        $response->assertStatus(401);
    }

    public function test_can_list_roles_paginated(): void
    {
        Sanctum::actingAs($this->user);

        Role::create(['name' => 'Admin', 'slug' => 'admin', 'is_active' => true]);
        Role::create(['name' => 'Editor', 'slug' => 'editor', 'is_active' => true]);

        $response = $this->getJson('/api/accesos/roles?paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data' => [
                    '*' => ['id', 'name', 'slug', 'is_active', 'permissions_count', 'menus_count', 'users_count'],
                ],
                'total',
            ]);
    }

    public function test_can_create_role_with_permissions_and_menus(): void
    {
        Sanctum::actingAs($this->user);

        $perm = Permission::create(['name' => 'Ver Reportes', 'slug' => 'reportes.ver', 'group' => 'Reportes']);
        $menu = Menu::create(['name' => 'Reportes', 'slug' => 'menu-reportes', 'type' => 'link']);

        $payload = [
            'name' => 'Supervisor',
            'slug' => 'supervisor',
            'description' => 'Rol de supervisión',
            'is_active' => true,
            'permission_ids' => [$perm->id],
            'menu_ids' => [$menu->id],
        ];

        $response = $this->postJson('/api/accesos/roles', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Supervisor')
            ->assertJsonPath('slug', 'supervisor');

        $this->assertDatabaseHas('roles', ['name' => 'Supervisor', 'slug' => 'supervisor']);
        $this->assertDatabaseHas('permission_role', ['permission_id' => $perm->id]);
        $this->assertDatabaseHas('menu_role', ['menu_id' => $menu->id]);
    }

    public function test_create_role_validates_required_fields(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/accesos/roles', []);
        $response->assertStatus(422)->assertJsonValidationErrors(['name', 'slug']);
    }

    public function test_create_role_validates_unique_slug(): void
    {
        Sanctum::actingAs($this->user);

        Role::create(['name' => 'Admin', 'slug' => 'admin']);

        $response = $this->postJson('/api/accesos/roles', [
            'name' => 'Administrador Nuevo',
            'slug' => 'admin',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['slug']);
    }

    public function test_can_show_role_with_relations(): void
    {
        Sanctum::actingAs($this->user);

        $role = Role::create(['name' => 'Bioquimico', 'slug' => 'bioquimico']);
        $perm = Permission::create(['name' => 'Validar Examen', 'slug' => 'examen.validar']);
        $role->permissions()->attach($perm->id);

        $response = $this->getJson("/api/accesos/roles/{$role->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $role->id)
            ->assertJsonPath('slug', 'bioquimico');
    }

    public function test_can_update_role(): void
    {
        Sanctum::actingAs($this->user);

        $role = Role::create(['name' => 'Cajero', 'slug' => 'cajero']);
        $perm = Permission::create(['name' => 'Cobrar', 'slug' => 'caja.cobrar']);

        $response = $this->putJson("/api/accesos/roles/{$role->id}", [
            'name' => 'Cajero Principal',
            'slug' => 'cajero',
            'permission_ids' => [$perm->id],
        ]);

        $response->assertStatus(200)->assertJsonPath('name', 'Cajero Principal');
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Cajero Principal']);
        $this->assertDatabaseHas('permission_role', ['role_id' => $role->id, 'permission_id' => $perm->id]);
    }

    public function test_update_role_invalidates_affected_users_cache(): void
    {
        Sanctum::actingAs($this->user);

        $role = Role::create(['name' => 'Tecnico', 'slug' => 'tecnico']);
        $targetUser = User::factory()->create();
        $targetUser->roles()->attach($role->id);

        Cache::put("user_data_{$targetUser->id}", ['cached' => true], 3600);
        $this->assertTrue(Cache::has("user_data_{$targetUser->id}"));

        $this->putJson("/api/accesos/roles/{$role->id}", [
            'name' => 'Tecnico Laboratorista',
            'slug' => 'tecnico',
        ]);

        $this->assertFalse(Cache::has("user_data_{$targetUser->id}"));
    }

    public function test_can_soft_delete_role(): void
    {
        Sanctum::actingAs($this->user);

        $role = Role::create(['name' => 'Temporal', 'slug' => 'temporal']);

        $response = $this->deleteJson("/api/accesos/roles/{$role->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('roles', ['id' => $role->id]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function roleRoutes(): array
    {
        return [
            'index' => ['getJson', '/api/accesos/roles'],
            'show' => ['getJson', '/api/accesos/roles/{role}'],
            'store' => ['postJson', '/api/accesos/roles'],
            'update' => ['putJson', '/api/accesos/roles/{role}'],
            'destroy' => ['deleteJson', '/api/accesos/roles/{role}'],
        ];
    }

    #[DataProvider('roleRoutes')]
    public function test_user_without_roles_permissions_gets_403(string $method, string $uri): void
    {
        $role = Role::create(['name' => 'Editor', 'slug' => 'editor']);
        Sanctum::actingAs(User::factory()->create());

        $this->{$method}(str_replace('{role}', (string) $role->id, $uri))
            ->assertForbidden();
    }
}
