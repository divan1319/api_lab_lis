<?php

namespace Database\Seeders;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PacienteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rolPaciente = Role::query()->firstOrCreate(
            ['slug' => 'paciente'],
            [
                'name' => 'Paciente',
                'description' => 'Paciente del sistema',
                'is_active' => true,
            ]
        );

        $email_maria = 'maria.martinez@test.com';
        // crear 2 paciente de prueba
        $user1 = User::firstOrCreate(['email' => $email_maria], [
            'name' => 'Maria Martinez',
            'password' => Hash::make('password'),
        ]);
        $user1->roles()->syncWithoutDetaching([$rolPaciente->id]);

        $paciente1 = Paciente::firstOrCreate(['user_id' => $user1->id], [
            'nombres' => 'Maria',
            'apellidos' => 'Martinez',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'F',
            'dui' => '12345678-0',
            'telefono' => '12345678',
            'email' => $email_maria,
            'direccion' => '123 Main St',
        ]);

        $email_juan = 'juan.perez@test.com';
        $user2 = User::firstOrCreate(['email' => $email_juan], [
            'name' => 'Juan Perez',
            'password' => Hash::make('password'),
        ]);
        $user2->roles()->syncWithoutDetaching([$rolPaciente->id]);

        $paciente2 = Paciente::firstOrCreate(['user_id' => $user2->id], [
            'nombres' => 'Juan',
            'apellidos' => 'Perez',
            'fecha_nacimiento' => '1994-05-15',
            'genero' => 'M',
            'dui' => '12345678-1',
            'telefono' => '12345678',
            'email' => $email_juan,
            'direccion' => '123 Main St',
        ]);
    }
}
