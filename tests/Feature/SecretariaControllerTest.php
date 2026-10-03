<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecretariaControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Role $secretariaRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUserWithPermissions(['secretarias.view', 'secretarias.create', 'secretarias.edit', 'secretarias.delete']);
        $this->secretariaRole = Role::create([
            'name' => 'Secretaria del Lab',
            'slug' => 'secretaria',
            'description' => 'Secretaria del sistema',
            'is_active' => true,
        ]);
    }

    private function createSecretaria(array $overrides = []): User
    {
        $secretaria = User::factory()->create($overrides);
        $secretaria->roles()->attach($this->secretariaRole->id);

        return $secretaria;
    }

    // ==========================================
    // INDEX
    // ==========================================

    public function test_unauthenticated_user_gets_401(): void
    {
        $response = $this->getJson('/api/secretarias');
        $response->assertStatus(401);
    }

    public function test_can_list_secretarias_paginated(): void
    {
        Sanctum::actingAs($this->user);

        $this->createSecretaria();
        $this->createSecretaria();

        $response = $this->getJson('/api/secretarias?key=table&paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data',
                'total',
            ]);
    }

    public function test_can_list_secretarias_without_pagination(): void
    {
        Sanctum::actingAs($this->user);

        $this->createSecretaria();

        $response = $this->getJson('/api/secretarias?key=table&paginado=false');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_can_search_secretarias(): void
    {
        Sanctum::actingAs($this->user);

        $this->createSecretaria(['name' => 'Ana María', 'email' => 'ana@lab.com']);
        $this->createSecretaria(['name' => 'Carlos Lopez', 'email' => 'carlos@lab.com']);

        $response = $this->getJson('/api/secretarias?key=table&paginado=true&search=Ana');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Ana María']);
    }

    public function test_can_search_secretarias_search_key(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria = $this->createSecretaria(['name' => 'Ana María']);

        $response = $this->getJson('/api/secretarias?key=search&paginado=false');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $secretaria->id,
                'nombre_completo' => 'Ana María',
            ]);
    }

    public function test_index_does_not_return_non_secretaria_users(): void
    {
        Sanctum::actingAs($this->user);

        User::factory()->create(['name' => 'No Secretaria']);
        $this->createSecretaria(['name' => 'Si Secretaria']);

        $response = $this->getJson('/api/secretarias?key=table&paginado=false');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_index_fails_with_invalid_key(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/secretarias?key=invalid');

        $response->assertStatus(500);
    }

    // ==========================================
    // STORE
    // ==========================================

    public function test_can_create_secretaria(): void
    {
        Sanctum::actingAs($this->user);

        $payload = [
            'name' => 'Nueva Secretaria',
            'email' => 'secretaria@lab.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/secretarias', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Nueva Secretaria')
            ->assertJsonPath('email', 'secretaria@lab.com');

        $this->assertDatabaseHas('users', ['email' => 'secretaria@lab.com']);

        $created = User::where('email', 'secretaria@lab.com')->first();
        $this->assertTrue($created->hasRole('secretaria'));
    }

    public function test_store_validates_required_fields(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/secretarias', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_store_validates_unique_email(): void
    {
        Sanctum::actingAs($this->user);

        User::factory()->create(['email' => 'duplicado@lab.com']);

        $response = $this->postJson('/api/secretarias', [
            'name' => 'Otra Secretaria',
            'email' => 'duplicado@lab.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_validates_password_min_length(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/secretarias', [
            'name' => 'Secretaria',
            'email' => 'secretaria@lab.com',
            'password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    // ==========================================
    // SHOW
    // ==========================================

    public function test_can_show_secretaria(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria = $this->createSecretaria(['name' => 'Secretaria Visible']);

        $response = $this->getJson("/api/secretarias/{$secretaria->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $secretaria->id)
            ->assertJsonPath('name', 'Secretaria Visible')
            ->assertJsonStructure(['roles']);
    }

    // ==========================================
    // UPDATE
    // ==========================================

    public function test_can_update_secretaria(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria = $this->createSecretaria(['name' => 'Nombre Viejo']);

        $response = $this->putJson("/api/secretarias/{$secretaria->id}", [
            'name' => 'Nombre Nuevo',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Nombre Nuevo');

        $this->assertDatabaseHas('users', ['id' => $secretaria->id, 'name' => 'Nombre Nuevo']);
    }

    public function test_can_update_secretaria_email(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria = $this->createSecretaria();

        $response = $this->putJson("/api/secretarias/{$secretaria->id}", [
            'email' => 'nuevo@lab.com',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('email', 'nuevo@lab.com');
    }

    public function test_update_validates_unique_email_except_self(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria1 = $this->createSecretaria(['email' => 'secretaria1@lab.com']);
        $secretaria2 = $this->createSecretaria(['email' => 'secretaria2@lab.com']);

        $response = $this->putJson("/api/secretarias/{$secretaria2->id}", [
            'email' => 'secretaria1@lab.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_update_allows_keeping_same_email(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria = $this->createSecretaria(['email' => 'mismo@lab.com']);

        $response = $this->putJson("/api/secretarias/{$secretaria->id}", [
            'email' => 'mismo@lab.com',
            'name' => 'Nombre Cambiado',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Nombre Cambiado');
    }

    // ==========================================
    // DESTROY
    // ==========================================

    public function test_can_delete_secretaria(): void
    {
        Sanctum::actingAs($this->user);

        $secretaria = $this->createSecretaria();

        $response = $this->deleteJson("/api/secretarias/{$secretaria->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('users', ['id' => $secretaria->id]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function secretariaRoutes(): array
    {
        return [
            'index' => ['getJson', '/api/secretarias?key=table'],
            'show' => ['getJson', '/api/secretarias/{secretaria}'],
            'store' => ['postJson', '/api/secretarias'],
            'update' => ['putJson', '/api/secretarias/{secretaria}'],
            'destroy' => ['deleteJson', '/api/secretarias/{secretaria}'],
        ];
    }

    #[DataProvider('secretariaRoutes')]
    public function test_user_without_secretarias_permissions_gets_403(string $method, string $uri): void
    {
        $secretaria = $this->createSecretaria(['name' => 'Original']);
        Sanctum::actingAs(User::factory()->create());

        $this->{$method}(str_replace('{secretaria}', (string) $secretaria->id, $uri), ['name' => 'Cambiado'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $secretaria->id, 'name' => 'Original']);
    }
}
