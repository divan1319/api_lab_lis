<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/dashboard/login');

        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/dashboard/login');
    }

    public function test_admin_user_can_access_dashboard_and_resources(): void
    {
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Administrador',
                'description' => 'Administrador del sistema',
                'is_active' => true,
            ]
        );

        $admin = User::factory()->create();
        $admin->roles()->sync([$adminRole->id]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/dashboard/pacientes')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/dashboard/ordens')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/dashboard/item-catalogos')
            ->assertStatus(200);
    }

    public function test_user_without_valid_role_cannot_access_dashboard(): void
    {
        $userWithoutRole = User::factory()->create();

        $this->actingAs($userWithoutRole)
            ->get('/dashboard')
            ->assertStatus(403);
    }
}
