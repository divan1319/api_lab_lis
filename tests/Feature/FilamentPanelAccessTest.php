<?php

namespace Tests\Feature;

use App\Models\ItemCatalogo;
use App\Models\Menu;
use App\Models\Orden;
use App\Models\Paciente;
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

        $response->assertStatus(200)
            ->assertSee('Entre a su cuenta')
            ->assertSee('Correo electrónico');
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

    public function test_admin_can_access_gestionar_estructura_examen(): void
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

        $examen = ItemCatalogo::create([
            'nombre' => 'Hemograma Completo',
            'tipo' => 'examen',
            'precio' => 15.00,
            'activo' => true,
        ]);

        $this->actingAs($admin)
            ->get("/dashboard/item-catalogos/{$examen->id}/estructura")
            ->assertStatus(200)
            ->assertSee('Estructura Técnica: Hemograma Completo');
    }

    public function test_gestionar_estructura_examen_returns_404_if_not_examen(): void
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

        $perfil = ItemCatalogo::create([
            'nombre' => 'Perfil Lipídico',
            'tipo' => 'perfil',
            'precio' => 25.00,
            'activo' => true,
        ]);

        $this->actingAs($admin)
            ->get("/dashboard/item-catalogos/{$perfil->id}/estructura")
            ->assertStatus(404);
    }

    public function test_admin_can_access_capturar_resultados_of_an_orden(): void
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

        $paciente = Paciente::create([
            'user_id' => $admin->id,
            'nombres' => 'Ana',
            'apellidos' => 'López',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'F',
        ]);

        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $admin->id,
            'total_bruto' => 10.00,
            'total_neto' => 10.00,
        ]);

        $this->actingAs($admin)
            ->get("/dashboard/ordens/{$orden->id}/resultados")
            ->assertStatus(200)
            ->assertSee("Resultados Clínicos: {$orden->codigo_orden}");
    }

    public function test_admin_can_access_menus_resource(): void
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
            ->get('/dashboard/menus')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/dashboard/menus/create')
            ->assertStatus(200);
    }

    public function test_non_admin_cannot_access_menus_resource(): void
    {
        $tecnicoRole = Role::firstOrCreate(
            ['slug' => 'tecnico'],
            [
                'name' => 'Técnico',
                'description' => 'Técnico de laboratorio',
                'is_active' => true,
            ]
        );

        $tecnico = User::factory()->create();
        $tecnico->roles()->sync([$tecnicoRole->id]);

        $this->actingAs($tecnico)
            ->get('/dashboard/menus')
            ->assertStatus(403);
    }

    public function test_can_assign_menu_to_role(): void
    {
        $role = Role::firstOrCreate(
            ['slug' => 'secretaria'],
            [
                'name' => 'Secretaria',
                'description' => 'Recepcionista',
                'is_active' => true,
            ]
        );

        $menu = Menu::create([
            'name' => 'Pacientes',
            'slug' => 'pacientes',
            'route' => '/dashboard/pacientes',
            'icon' => 'heroicon-o-users',
            'type' => 'link',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $role->menus()->sync([$menu->id]);

        $this->assertDatabaseHas('menu_role', [
            'role_id' => $role->id,
            'menu_id' => $menu->id,
        ]);
        $this->assertTrue($role->menus->contains($menu));
        $this->assertTrue($menu->fresh()->roles->contains($role));
    }

    public function test_menus_with_nuxt_or_arbitrary_icons_render_without_svg_not_found_exception(): void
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

        // Create menus with Nuxt/Lucide icon, Fluent icon, and unknown icon string
        Menu::create([
            'name' => 'Dashboard',
            'slug' => 'dashboard',
            'route' => '/dashboard',
            'icon' => 'i-lucide-house',
            'type' => 'link',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'name' => 'Pacientes',
            'slug' => 'pacientes-test',
            'route' => '/dashboard/pacientes',
            'icon' => 'fluent:folder-person-20-filled',
            'type' => 'link',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        Menu::create([
            'name' => 'Custom Unknown Icon',
            'slug' => 'custom-unknown',
            'route' => '/dashboard/custom',
            'icon' => 'non-existent-svg-icon-name',
            'type' => 'link',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        // Must return 200 without throwing SvgNotFound exception
        $this->actingAs($admin)
            ->get('/dashboard/menus')
            ->assertStatus(200)
            ->assertSee('Dashboard')
            ->assertSee('Pacientes')
            ->assertSee('Custom Unknown Icon');
    }
}
