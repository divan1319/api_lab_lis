<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Crear examen',
                'slug' => 'exams.create',
                'group' => 'Examenes',
            ],
            [
                'name' => 'Editar examen',
                'slug' => 'exams.edit',
                'group' => 'Examenes',
            ],
            [
                'name' => 'Eliminar examen',
                'slug' => 'exams.delete',
                'group' => 'Examenes',
            ],
            [
                'name' => 'Ver examen',
                'slug' => 'exams.view',
                'group' => 'Examenes',
            ],
            [
                'name' => 'Crear nodo',
                'slug' => 'nodes.create',
                'group' => 'Examenes',
            ],
            [
                'name' => 'Editar nodo',
                'slug' => 'nodes.edit',
                'group' => 'Examenes'
            ],
            [
                'name' => 'Eliminar nodo',
                'slug' => 'nodes.delete',
                'group' => 'Examenes'
            ],
            [
                'name' => 'Crear perfil',
                'slug' => 'profiles.create',
                'group' => 'Perfiles',
            ],
            [
                'name' => 'Editar perfil',
                'slug' => 'profiles.edit',
                'group' => 'Perfiles',
            ],
            [
                'name' => 'Eliminar perfil',
                'slug' => 'profiles.delete',
                'group' => 'Perfiles',
            ],
            [
                'name' => 'Ver perfil',
                'slug' => 'profiles.view',
                'group' => 'Perfiles',
            ],
        ];

        DB::table('permissions')->insert($data);
    }
}
