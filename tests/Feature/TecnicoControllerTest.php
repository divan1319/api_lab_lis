<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TecnicoControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Role $tecnicoRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->tecnicoRole = Role::create([
            'name' => 'Tecnico Laboratorio',
            'slug' => 'tecnico',
            'description' => 'Tecnico Laboratorio del sistema',
            'is_active' => true,
        ]);
    }

    private function createTecnico(array $overrides = []): User
    {
        $tecnico = User::factory()->create($overrides);
        $tecnico->roles()->attach($this->tecnicoRole->id);

        return $tecnico;
    }

    // ==========================================
    // INDEX
    // ==========================================

    public function test_unauthenticated_user_gets_401(): void
    {
        $response = $this->getJson('/api/tecnicos');
        $response->assertStatus(401);
    }

    public function test_can_list_tecnicos_paginated(): void
    {
        Sanctum::actingAs($this->user);

        $this->createTecnico();
        $this->createTecnico();

        $response = $this->getJson('/api/tecnicos?key=table&paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data',
                'total',
            ]);
    }

    public function test_can_list_tecnicos_without_pagination(): void
    {
        Sanctum::actingAs($this->user);

        $this->createTecnico();

        $response = $this->getJson('/api/tecnicos?key=table&paginado=false');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_can_search_tecnicos(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico = $this->createTecnico(['name' => 'Juan Pérez']);

        $response = $this->getJson('/api/tecnicos?key=search&paginado=false');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $tecnico->id,
                'nombre_completo' => 'Juan Pérez',
            ]);
    }

    public function test_index_does_not_return_non_tecnico_users(): void
    {
        Sanctum::actingAs($this->user);

        // User sin rol de técnico
        User::factory()->create(['name' => 'No Tecnico']);

        $this->createTecnico(['name' => 'Si Tecnico']);

        $response = $this->getJson('/api/tecnicos?key=table&paginado=false');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_index_fails_with_invalid_key(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/tecnicos?key=invalid');

        $response->assertStatus(500);
    }

    // ==========================================
    // STORE
    // ==========================================

    public function test_can_create_tecnico(): void
    {
        Sanctum::actingAs($this->user);

        $payload = [
            'name' => 'Nuevo Tecnico',
            'email' => 'tecnico@lab.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/tecnicos', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Nuevo Tecnico')
            ->assertJsonPath('email', 'tecnico@lab.com');

        $this->assertDatabaseHas('users', ['email' => 'tecnico@lab.com']);

        $created = User::where('email', 'tecnico@lab.com')->first();
        $this->assertTrue($created->hasRole('tecnico'));
    }

    public function test_store_validates_required_fields(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/tecnicos', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_store_validates_unique_email(): void
    {
        Sanctum::actingAs($this->user);

        User::factory()->create(['email' => 'duplicado@lab.com']);

        $response = $this->postJson('/api/tecnicos', [
            'name' => 'Otro Tecnico',
            'email' => 'duplicado@lab.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_validates_password_min_length(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/tecnicos', [
            'name' => 'Tecnico',
            'email' => 'tecnico@lab.com',
            'password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    // ==========================================
    // SHOW
    // ==========================================

    public function test_can_show_tecnico(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico = $this->createTecnico(['name' => 'Tecnico Visible']);

        $response = $this->getJson("/api/tecnicos/{$tecnico->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $tecnico->id)
            ->assertJsonPath('name', 'Tecnico Visible')
            ->assertJsonStructure(['roles']);
    }

    // ==========================================
    // UPDATE
    // ==========================================

    public function test_can_update_tecnico(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico = $this->createTecnico(['name' => 'Nombre Viejo']);

        $response = $this->putJson("/api/tecnicos/{$tecnico->id}", [
            'name' => 'Nombre Nuevo',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Nombre Nuevo');

        $this->assertDatabaseHas('users', ['id' => $tecnico->id, 'name' => 'Nombre Nuevo']);
    }

    public function test_can_update_tecnico_email(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico = $this->createTecnico();

        $response = $this->putJson("/api/tecnicos/{$tecnico->id}", [
            'email' => 'nuevo@lab.com',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('email', 'nuevo@lab.com');
    }

    public function test_update_validates_unique_email_except_self(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico1 = $this->createTecnico(['email' => 'tecnico1@lab.com']);
        $tecnico2 = $this->createTecnico(['email' => 'tecnico2@lab.com']);

        $response = $this->putJson("/api/tecnicos/{$tecnico2->id}", [
            'email' => 'tecnico1@lab.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_update_allows_keeping_same_email(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico = $this->createTecnico(['email' => 'mismo@lab.com']);

        $response = $this->putJson("/api/tecnicos/{$tecnico->id}", [
            'email' => 'mismo@lab.com',
            'name' => 'Nombre Cambiado',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Nombre Cambiado');
    }

    // ==========================================
    // DESTROY
    // ==========================================

    public function test_can_delete_tecnico(): void
    {
        Sanctum::actingAs($this->user);

        $tecnico = $this->createTecnico();

        $response = $this->deleteJson("/api/tecnicos/{$tecnico->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('users', ['id' => $tecnico->id]);
    }
}
