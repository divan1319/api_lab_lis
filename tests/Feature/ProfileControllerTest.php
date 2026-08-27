<?php

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    private Role $pacienteRole;

    private Role $tecnicoRole;

    private Role $secretariaRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pacienteRole = Role::firstOrCreate(
            ['slug' => 'paciente'],
            ['name' => 'Paciente', 'description' => 'Rol Paciente', 'is_active' => true]
        );

        $this->tecnicoRole = Role::firstOrCreate(
            ['slug' => 'tecnico'],
            ['name' => 'Tecnico', 'description' => 'Rol Tecnico', 'is_active' => true]
        );

        $this->secretariaRole = Role::firstOrCreate(
            ['slug' => 'secretaria'],
            ['name' => 'Secretaria', 'description' => 'Rol Secretaria', 'is_active' => true]
        );
    }

    private function createStaffUser(string $roleSlug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    private function createPacienteUser(array $userAttributes = [], array $pacienteAttributes = []): array
    {
        $user = User::factory()->create($userAttributes);
        $user->roles()->attach($this->pacienteRole->id);

        $paciente = Paciente::create(array_merge([
            'user_id' => $user->id,
            'nombres' => 'Juan',
            'apellidos' => 'Pérez',
            'fecha_nacimiento' => '1990-05-15',
            'genero' => 'M',
            'dui' => '12345678-9',
            'telefono' => '70001122',
            'email' => $user->email,
            'direccion' => 'San Salvador',
            'activo' => true,
        ], $pacienteAttributes));

        return [$user, $paciente];
    }

    public function test_unauthenticated_user_cannot_update_profile(): void
    {
        $response = $this->putJson('/api/user', [
            'name' => 'Nuevo Nombre',
        ]);

        $response->assertStatus(401);
    }

    public function test_tecnico_can_update_own_profile_info(): void
    {
        $user = $this->createStaffUser('tecnico', [
            'name' => 'Técnico Original',
            'email' => 'tecnico@lab.com',
        ]);

        Sanctum::actingAs($user);
        Cache::put("user_data_{$user->id}", ['dummy' => 'cache'], 3600);

        $response = $this->putJson('/api/user', [
            'name' => 'Técnico Actualizado',
            'email' => 'tecnico.nuevo@lab.com',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $user->id,
                'name' => 'Técnico Actualizado',
                'email' => 'tecnico.nuevo@lab.com',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Técnico Actualizado',
            'email' => 'tecnico.nuevo@lab.com',
        ]);

        $this->assertFalse(Cache::has("user_data_{$user->id}"));
    }

    public function test_secretaria_can_update_password(): void
    {
        $user = $this->createStaffUser('secretaria', [
            'name' => 'Secretaria Original',
            'email' => 'secretaria@lab.com',
            'password' => Hash::make('old_password123'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user', [
            'password' => 'new_secret_pass_123',
        ]);

        $response->assertStatus(200);

        $user->refresh();
        $this->assertTrue(Hash::check('new_secret_pass_123', $user->password));
    }

    public function test_staff_cannot_take_another_users_email(): void
    {
        $otherUser = User::factory()->create(['email' => 'existing@lab.com']);
        $user = $this->createStaffUser('tecnico', ['email' => 'myemail@lab.com']);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user', [
            'email' => 'existing@lab.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_staff_can_keep_own_email(): void
    {
        $user = $this->createStaffUser('tecnico', ['email' => 'myemail@lab.com', 'name' => 'Nombre Antiguo']);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user', [
            'name' => 'Nombre Nuevo',
            'email' => 'myemail@lab.com',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'name' => 'Nombre Nuevo',
                'email' => 'myemail@lab.com',
            ]);
    }

    public function test_paciente_can_update_own_profile_and_syncs_user_table(): void
    {
        /** @var User $user */
        /** @var Paciente $paciente */
        [$user, $paciente] = $this->createPacienteUser(
            ['name' => 'Juan Pérez', 'email' => 'juan@example.com'],
            ['nombres' => 'Juan', 'apellidos' => 'Pérez', 'dui' => '11223344-5']
        );

        Sanctum::actingAs($user);
        Cache::put("user_data_{$user->id}", ['cached' => 'value'], 3600);

        $response = $this->putJson('/api/user', [
            'nombres' => 'Juan Carlos',
            'apellidos' => 'Pérez Rodríguez',
            'dui' => '99887766-5',
            'telefono' => '71112233',
            'email' => 'juancarlos@example.com',
            'direccion' => 'Nueva Dirección #456',
            'password' => 'new_paciente_password',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $paciente->id,
                'user_id' => $user->id,
                'nombres' => 'Juan Carlos',
                'apellidos' => 'Pérez Rodríguez',
                'nombre_completo' => 'Juan Carlos Pérez Rodríguez',
                'dui' => '99887766-5',
                'telefono' => '71112233',
                'email' => 'juancarlos@example.com',
                'direccion' => 'Nueva Dirección #456',
            ]);

        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'nombres' => 'Juan Carlos',
            'apellidos' => 'Pérez Rodríguez',
            'dui' => '99887766-5',
            'email' => 'juancarlos@example.com',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Juan Carlos Pérez Rodríguez',
            'email' => 'juancarlos@example.com',
        ]);

        $user->refresh();
        $this->assertTrue(Hash::check('new_paciente_password', $user->password));
        $this->assertFalse(Cache::has("user_data_{$user->id}"));
    }

    public function test_paciente_cannot_take_another_users_email_or_dui(): void
    {
        $otherUser = User::factory()->create(['email' => 'occupied@example.com']);
        $this->createPacienteUser([], ['dui' => '33333333-3', 'email' => 'paciente2@example.com']);

        [$user, $paciente] = $this->createPacienteUser(
            ['email' => 'mypaciente@example.com'],
            ['dui' => '44444444-4', 'email' => 'mypaciente@example.com']
        );

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user', [
            'email' => 'occupied@example.com',
            'dui' => '33333333-3',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'dui']);
    }

    public function test_paciente_can_keep_own_dui_and_email(): void
    {
        [$user, $paciente] = $this->createPacienteUser(
            ['email' => 'mypaciente@example.com'],
            ['dui' => '44444444-4', 'email' => 'mypaciente@example.com']
        );

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user', [
            'dui' => '44444444-4',
            'email' => 'mypaciente@example.com',
            'telefono' => '79998877',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $paciente->id,
                'telefono' => '79998877',
            ]);
    }
}
