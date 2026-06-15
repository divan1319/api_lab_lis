<?php

namespace Database\Seeders;

use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PacienteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email_maria = 'maria.martinez@test.com';
        //crear 2 paciente de prueba
        $user1 = User::create([
            'name' => 'Maria Martinez',
            'email' => $email_maria,
            'password' => Hash::make('password')
        ]);

        $paciente1 = Paciente::create([
            'user_id' => $user1->id,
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
        $user2 = User::create([
            'name' => 'Juan Perez',
            'email' => $email_juan,
            'password' => Hash::make('password')
        ]);

        $paciente2 = Paciente::create([
            'user_id' => $user2->id,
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
