<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Administrador',
                'slug' => 'admin',
                'description' => 'Administrador del sistema',
            ],
            [
                'name' => 'Paciente',
                'slug' => 'paciente',
                'description' => 'Paciente del sistema',
            ],
            [
                'name' => 'Secretaria',
                'slug' => 'secretaria',
                'description' => 'Secretaria del sistema',
            ],
            [
                'name' => 'Tecnico Laboratorio',
                'slug' => 'tecnico',
                'description' => 'Tecnico Laboratorio del sistema',
            ]
        ];

        DB::table('roles')->insert($data);
    }
}
