<?php

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\User;
use Database\Seeders\PacienteSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacienteSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_patients_get_the_paciente_role(): void
    {
        $this->seed([RolSeeder::class, PacienteSeeder::class]);

        foreach (['maria.martinez@test.com', 'juan.perez@test.com'] as $email) {
            $this->assertTrue(User::where('email', $email)->sole()->hasRole('paciente'), $email);
        }
    }

    public function test_running_it_again_assigns_the_role_to_existing_patients_without_duplicating_them(): void
    {
        $this->seed([RolSeeder::class, PacienteSeeder::class]);
        User::where('email', 'maria.martinez@test.com')->sole()->roles()->detach();

        $this->seed(PacienteSeeder::class);

        $this->assertTrue(User::where('email', 'maria.martinez@test.com')->sole()->hasRole('paciente'));
        $this->assertSame(2, Paciente::count());
        $this->assertSame(2, User::count());
    }
}
