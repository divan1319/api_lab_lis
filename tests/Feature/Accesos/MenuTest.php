<?php

namespace Tests\Feature\Accesos;

use App\Models\Menu;
use App\Models\User;
use Database\Seeders\MenusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Salvaguarda estricta: asegurar que la conexión activa sea SQLite en memoria y jamás una BD real
        $connection = DB::connection();
        if ($connection->getName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Seguridad: Este test está bloqueado porque no está utilizando SQLite en memoria (:memory:).');
        }

        $this->user = $this->createUserWithPermissions(['menus.view', 'menus.create', 'menus.edit', 'menus.delete']);
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_menus_as_tree(): void
    {
        $parent = Menu::create([
            'name' => 'Configuración',
            'slug' => 'configuracion',
            'type' => 'dropdown',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'parent_id' => $parent->id,
            'name' => 'Accesos',
            'slug' => 'accesos',
            'route' => '/dashboard/accesos',
            'type' => 'link',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/accesos/menus?tree=true');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.slug', 'configuracion')
            ->assertJsonPath('0.children.0.slug', 'accesos');
    }

    public function test_can_list_menus_paginated(): void
    {
        Menu::create(['name' => 'Dashboard', 'slug' => 'dashboard', 'type' => 'link']);
        Menu::create(['name' => 'Pacientes', 'slug' => 'pacientes', 'type' => 'link']);

        $response = $this->getJson('/api/accesos/menus?paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data' => [
                    '*' => ['id', 'name', 'slug', 'type', 'is_active', 'roles_count'],
                ],
                'total',
            ]);
    }

    public function test_can_create_menu(): void
    {
        $payload = [
            'name' => 'Exámenes',
            'slug' => 'examenes',
            'route' => '/dashboard/examenes',
            'icon' => 'i-heroicons-clipboard-document-list',
            'type' => 'link',
            'sort_order' => 2,
            'is_active' => true,
        ];

        $response = $this->postJson('/api/accesos/menus', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('slug', 'examenes')
            ->assertJsonPath('type', 'link');

        $this->assertDatabaseHas('menus', ['slug' => 'examenes', 'route' => '/dashboard/examenes']);
    }

    public function test_can_create_child_menu(): void
    {
        $parent = Menu::create(['name' => 'Catálogos', 'slug' => 'catalogos', 'type' => 'dropdown']);

        $payload = [
            'parent_id' => $parent->id,
            'name' => 'Perfiles',
            'slug' => 'perfiles',
            'route' => '/dashboard/perfiles',
            'type' => 'link',
        ];

        $response = $this->postJson('/api/accesos/menus', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('parent_id', $parent->id);

        $this->assertDatabaseHas('menus', ['slug' => 'perfiles', 'parent_id' => $parent->id]);
    }

    public function test_create_menu_validates_type_enum(): void
    {
        $response = $this->postJson('/api/accesos/menus', [
            'name' => 'Test',
            'slug' => 'test',
            'type' => 'invalid_type',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_can_update_menu(): void
    {
        $menu = Menu::create(['name' => 'Órdenes', 'slug' => 'ordenes', 'type' => 'link']);

        $response = $this->putJson("/api/accesos/menus/{$menu->id}", [
            'name' => 'Órdenes de Trabajo',
            'slug' => 'ordenes',
            'route' => '/dashboard/ordenes',
        ]);

        $response->assertStatus(200)->assertJsonPath('name', 'Órdenes de Trabajo');
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'name' => 'Órdenes de Trabajo']);
    }

    public function test_can_soft_delete_menu(): void
    {
        $menu = Menu::create(['name' => 'Menu Borrar', 'slug' => 'menu-borrar', 'type' => 'link']);

        $response = $this->deleteJson("/api/accesos/menus/{$menu->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('menus', ['id' => $menu->id]);
    }

    public function test_menus_seeder_seeds_all_frontend_menus(): void
    {
        $this->seed(MenusSeeder::class);

        $this->assertDatabaseHas('menus', ['slug' => 'dashboard', 'route' => '/dashboard', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'ordenes', 'route' => '/dashboard/ordenes', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'examenes', 'route' => '/dashboard/examenes', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'perfiles', 'route' => '/dashboard/perfiles', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'pacientes', 'route' => '/dashboard/pacientes', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'tecnicos', 'route' => '/dashboard/tecnicos', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'secretarias', 'route' => '/dashboard/secretarias', 'type' => 'link']);
        $this->assertDatabaseHas('menus', ['slug' => 'perfil', 'route' => '/dashboard/perfil', 'type' => 'dropdown']);
        $this->assertDatabaseHas('menus', ['slug' => 'accesos', 'route' => '/dashboard/accesos', 'type' => 'dropdown']);

        // Submenús detail
        $this->assertDatabaseHas('menus', ['slug' => 'ordenes.detalle', 'route' => '/dashboard/ordenes/[id]', 'type' => 'detail']);
        $this->assertDatabaseHas('menus', ['slug' => 'examenes.estructura', 'route' => '/dashboard/examenes/[id]/estructura', 'type' => 'detail']);

        // Asegurar que el menú obsoleto 'cliente' no exista
        $this->assertDatabaseMissing('menus', ['slug' => 'cliente']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function menuRoutes(): array
    {
        return [
            'index' => ['getJson', '/api/accesos/menus'],
            'show' => ['getJson', '/api/accesos/menus/{menu}'],
            'store' => ['postJson', '/api/accesos/menus'],
            'update' => ['putJson', '/api/accesos/menus/{menu}'],
            'destroy' => ['deleteJson', '/api/accesos/menus/{menu}'],
        ];
    }

    #[DataProvider('menuRoutes')]
    public function test_user_without_menus_permissions_gets_403(string $method, string $uri): void
    {
        $menu = Menu::create(['name' => 'Reportes', 'slug' => 'reportes', 'type' => 'link']);
        Sanctum::actingAs(User::factory()->create());

        $this->{$method}(str_replace('{menu}', (string) $menu->id, $uri))
            ->assertForbidden();
    }
}
