<?php

namespace Tests\Feature\Accesos;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUserWithPermissions(['usuarios.view', 'usuarios.assign-roles']);
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_users_with_roles(): void
    {
        $role = Role::create(['name' => 'Recepcionista', 'slug' => 'recepcionista']);
        $targetUser = User::factory()->create(['name' => 'Maria Lopez']);
        $targetUser->roles()->attach($role->id);

        $response = $this->getJson('/api/accesos/usuarios?paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data' => [
                    '*' => ['id', 'name', 'email', 'roles'],
                ],
                'total',
            ]);
    }

    public function test_can_assign_roles_to_user(): void
    {
        $role1 = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $role2 = Role::create(['name' => 'Tecnico', 'slug' => 'tecnico']);

        $targetUser = User::factory()->create();

        $response = $this->putJson("/api/accesos/usuarios/{$targetUser->id}/roles", [
            'role_ids' => [$role1->id, $role2->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Roles asignados exitosamente');

        $this->assertDatabaseHas('role_user', ['user_id' => $targetUser->id, 'role_id' => $role1->id]);
        $this->assertDatabaseHas('role_user', ['user_id' => $targetUser->id, 'role_id' => $role2->id]);
    }

    public function test_assign_roles_invalidates_user_cache(): void
    {
        $role = Role::create(['name' => 'Editor', 'slug' => 'editor']);
        $targetUser = User::factory()->create();

        Cache::put("user_data_{$targetUser->id}", ['user' => 'cached'], 3600);
        $this->assertTrue(Cache::has("user_data_{$targetUser->id}"));

        $this->putJson("/api/accesos/usuarios/{$targetUser->id}/roles", [
            'role_ids' => [$role->id],
        ]);

        $this->assertFalse(Cache::has("user_data_{$targetUser->id}"));
    }

    public function test_assign_roles_validates_existing_role_ids(): void
    {
        $targetUser = User::factory()->create();

        $response = $this->putJson("/api/accesos/usuarios/{$targetUser->id}/roles", [
            'role_ids' => [99999],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['role_ids.0']);
    }

    public function test_user_without_permissions_gets_403_when_listing_users(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/accesos/usuarios')->assertForbidden();
    }

    public function test_user_without_permissions_cannot_assign_themselves_the_admin_role(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $paciente = User::factory()->create();
        Sanctum::actingAs($paciente);

        $this->putJson("/api/accesos/usuarios/{$paciente->id}/roles", [
            'role_ids' => [$adminRole->id],
        ])->assertForbidden();

        $this->assertDatabaseMissing('role_user', ['user_id' => $paciente->id, 'role_id' => $adminRole->id]);
    }
}
