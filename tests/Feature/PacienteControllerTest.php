<?php

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PacienteControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $authUser;

    private Role $pacienteRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser = $this->createUserWithPermissions(['pacientes.view', 'pacientes.create', 'pacientes.edit', 'pacientes.delete']);
        $this->pacienteRole = Role::firstOrCreate(
            ['slug' => 'paciente'],
            [
                'name' => 'Paciente',
                'description' => 'Paciente del sistema',
                'is_active' => true,
            ]
        );
    }

    private function createPaciente(array $pacienteOverrides = [], array $userOverrides = []): Paciente
    {
        $user = User::factory()->create($userOverrides);
        $user->roles()->syncWithoutDetaching([$this->pacienteRole->id]);

        return Paciente::create(array_merge([
            'user_id' => $user->id,
            'nombres' => 'Carlos',
            'apellidos' => 'Gómez',
            'fecha_nacimiento' => '1995-04-12',
            'genero' => 'M',
            'dui' => '05123456-7',
            'telefono' => '78901234',
            'email' => $user->email,
            'direccion' => 'Colonia Médica #123',
            'activo' => true,
        ], $pacienteOverrides));
    }

    // ==========================================
    // INDEX
    // ==========================================

    public function test_unauthenticated_user_gets_401(): void
    {
        $response = $this->getJson('/api/pacientes');
        $response->assertStatus(401);
    }

    public function test_can_list_pacientes_paginated(): void
    {
        Sanctum::actingAs($this->authUser);

        $this->createPaciente(['dui' => '00000001-1']);
        $this->createPaciente(['dui' => '00000002-2']);

        $response = $this->getJson('/api/pacientes?key=table&paginado=true&per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'current_page',
                'data',
                'total',
            ]);
    }

    public function test_can_list_pacientes_without_pagination(): void
    {
        Sanctum::actingAs($this->authUser);

        $this->createPaciente();

        $response = $this->getJson('/api/pacientes?key=table&paginado=false');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_can_search_pacientes(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente = $this->createPaciente([
            'nombres' => 'Fernando',
            'apellidos' => 'Torres',
            'dui' => '09876543-2',
        ]);

        $response = $this->getJson('/api/pacientes?key=search&search=Torres&paginado=false');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $paciente->id,
                'user_id' => $paciente->user_id,
                'nombre_completo' => 'Fernando Torres',
            ]);
    }

    public function test_index_fails_with_invalid_key(): void
    {
        Sanctum::actingAs($this->authUser);

        $response = $this->getJson('/api/pacientes?key=invalid');

        $response->assertStatus(500);
    }

    // ==========================================
    // STORE
    // ==========================================

    public function test_can_create_paciente_and_syncs_user_and_role(): void
    {
        Sanctum::actingAs($this->authUser);

        $payload = [
            'nombres' => 'Ana',
            'apellidos' => 'Martínez',
            'fecha_nacimiento' => '1998-08-20',
            'genero' => 'F',
            'dui' => '01234567-8',
            'telefono' => '71234567',
            'email' => 'ana.martinez@test.com',
            'password' => 'password123',
            'direccion' => 'San Salvador, El Salvador',
            'activo' => true,
        ];

        $response = $this->postJson('/api/pacientes', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('nombres', 'Ana')
            ->assertJsonPath('apellidos', 'Martínez')
            ->assertJsonPath('nombre_completo', 'Ana Martínez')
            ->assertJsonPath('email', 'ana.martinez@test.com');

        $this->assertDatabaseHas('pacientes', [
            'email' => 'ana.martinez@test.com',
            'nombres' => 'Ana',
            'apellidos' => 'Martínez',
            'dui' => '01234567-8',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Ana Martínez',
            'email' => 'ana.martinez@test.com',
        ]);

        $user = User::where('email', 'ana.martinez@test.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertTrue($user->hasRole('paciente'));
    }

    public function test_api_messages_are_in_spanish(): void
    {
        $this->getJson('/api/pacientes')
            ->assertStatus(401)
            ->assertJsonPath('message', 'No autenticado.');

        Sanctum::actingAs($this->authUser);

        $this->postJson('/api/pacientes', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'email' => 'El campo correo electrónico es obligatorio.',
                'fecha_nacimiento' => 'El campo fecha de nacimiento es obligatorio.',
            ]);
    }

    public function test_store_validates_required_fields(): void
    {
        Sanctum::actingAs($this->authUser);

        $response = $this->postJson('/api/pacientes', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nombres', 'apellidos', 'fecha_nacimiento', 'genero', 'email', 'password']);
    }

    public function test_store_validates_unique_email(): void
    {
        Sanctum::actingAs($this->authUser);

        User::factory()->create(['email' => 'duplicado@test.com']);

        $response = $this->postJson('/api/pacientes', [
            'nombres' => 'Mario',
            'apellidos' => 'López',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'M',
            'email' => 'duplicado@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_validates_unique_dui(): void
    {
        Sanctum::actingAs($this->authUser);

        $this->createPaciente(['dui' => '05555555-5']);

        $response = $this->postJson('/api/pacientes', [
            'nombres' => 'Otro',
            'apellidos' => 'Paciente',
            'fecha_nacimiento' => '1992-02-02',
            'genero' => 'M',
            'dui' => '05555555-5',
            'email' => 'otro@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dui']);
    }

    // ==========================================
    // SHOW
    // ==========================================

    public function test_can_show_paciente(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente = $this->createPaciente([
            'nombres' => 'Roberto',
            'apellidos' => 'Castillo',
        ]);

        $response = $this->getJson("/api/pacientes/{$paciente->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $paciente->id)
            ->assertJsonPath('nombres', 'Roberto')
            ->assertJsonPath('apellidos', 'Castillo')
            ->assertJsonPath('nombre_completo', 'Roberto Castillo')
            ->assertJsonStructure(['user' => ['roles']]);
    }

    // ==========================================
    // UPDATE
    // ==========================================

    public function test_can_update_paciente_and_syncs_user_data_and_password(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente = $this->createPaciente([
            'nombres' => 'NombreViejo',
            'apellidos' => 'ApellidoViejo',
        ]);

        $response = $this->putJson("/api/pacientes/{$paciente->id}", [
            'nombres' => 'NombreNuevo',
            'apellidos' => 'ApellidoNuevo',
            'email' => 'nuevo.email@test.com',
            'password' => 'nuevapassword123',
            'telefono' => '79998888',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('nombres', 'NombreNuevo')
            ->assertJsonPath('apellidos', 'ApellidoNuevo')
            ->assertJsonPath('nombre_completo', 'NombreNuevo ApellidoNuevo')
            ->assertJsonPath('email', 'nuevo.email@test.com')
            ->assertJsonPath('telefono', '79998888');

        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'nombres' => 'NombreNuevo',
            'apellidos' => 'ApellidoNuevo',
            'email' => 'nuevo.email@test.com',
            'telefono' => '79998888',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $paciente->user_id,
            'name' => 'NombreNuevo ApellidoNuevo',
            'email' => 'nuevo.email@test.com',
        ]);

        $updatedUser = User::find($paciente->user_id);
        $this->assertTrue(Hash::check('nuevapassword123', $updatedUser->password));
    }

    public function test_update_validates_unique_email_and_dui_except_self(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente1 = $this->createPaciente(['dui' => '01111111-1'], ['email' => 'paciente1@test.com']);
        $paciente2 = $this->createPaciente(['dui' => '02222222-2'], ['email' => 'paciente2@test.com']);

        $response = $this->putJson("/api/pacientes/{$paciente2->id}", [
            'email' => 'paciente1@test.com',
            'dui' => '01111111-1',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'dui']);
    }

    public function test_update_allows_keeping_same_email_and_dui(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente = $this->createPaciente(['dui' => '03333333-3'], ['email' => 'mismo@test.com']);

        $response = $this->putJson("/api/pacientes/{$paciente->id}", [
            'email' => 'mismo@test.com',
            'dui' => '03333333-3',
            'nombres' => 'NombreActualizado',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('nombres', 'NombreActualizado')
            ->assertJsonPath('email', 'mismo@test.com');
    }

    public function test_update_deactivates_paciente(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente = $this->createPaciente();

        $this->putJson("/api/pacientes/{$paciente->id}", ['activo' => false])
            ->assertStatus(200)
            ->assertJsonPath('activo', false);

        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'activo' => false,
        ]);
    }

    public function test_store_persists_inactive_paciente(): void
    {
        Sanctum::actingAs($this->authUser);

        $response = $this->postJson('/api/pacientes', [
            'nombres' => 'Lucía',
            'apellidos' => 'Rivas',
            'fecha_nacimiento' => '1988-07-21',
            'genero' => 'F',
            'email' => 'lucia.rivas@test.com',
            'password' => 'password123',
            'activo' => false,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pacientes', [
            'email' => 'lucia.rivas@test.com',
            'activo' => false,
        ]);
    }

    // ==========================================
    // DESTROY
    // ==========================================

    public function test_can_delete_paciente_and_user(): void
    {
        Sanctum::actingAs($this->authUser);

        $paciente = $this->createPaciente();
        $userId = $paciente->user_id;

        $response = $this->deleteJson("/api/pacientes/{$paciente->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('pacientes', ['id' => $paciente->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function patientRoutes(): array
    {
        return [
            'index' => ['getJson', '/api/pacientes?key=table'],
            'show' => ['getJson', '/api/pacientes/{paciente}'],
            'store' => ['postJson', '/api/pacientes'],
            'update' => ['putJson', '/api/pacientes/{paciente}'],
            'destroy' => ['deleteJson', '/api/pacientes/{paciente}'],
        ];
    }

    #[DataProvider('patientRoutes')]
    public function test_patient_user_gets_403_on_patient_endpoints(string $method, string $uri): void
    {
        $otroPaciente = $this->createPaciente(['dui' => '01111111-1', 'nombres' => 'Original']);
        $pacienteAutenticado = $this->createPaciente(['dui' => '02222222-2']);
        Sanctum::actingAs($pacienteAutenticado->user);

        $this->{$method}(str_replace('{paciente}', (string) $otroPaciente->id, $uri), ['nombres' => 'Cambiado'])
            ->assertForbidden();

        $this->assertDatabaseHas('pacientes', ['id' => $otroPaciente->id, 'nombres' => 'Original']);
    }
}
