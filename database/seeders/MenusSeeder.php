<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Dashboard',
                'route' => '/dashboard',
                'slug' => 'dashboard',
                'icon' => 'i-lucide-house',
                'type' => 'link',
                'sort_order' => 1,
            ],
            [
                'name' => 'Exámenes',
                'slug' => 'examenes',
                'route' => '/dashboard/examenes',
                'icon' => 'i-lucide-file',
                'type' => 'link',
                'sort_order' => 2,
            ],
            [
                'name' => 'Perfiles',
                'slug' => 'perfiles',
                'route' => '/dashboard/perfiles',
                'icon' => 'i-lucide-file-stack',
                'type' => 'link',
                'sort_order' => 3,
            ],
            [
                'name' => 'Técnicos',
                'slug' => 'tecnicos',
                'route' => '/dashboard/tecnicos',
                'icon' => 'fluent:person-accounts-20-filled',
                'type' => 'link',
                'sort_order' => 4,
            ],
            [
                'name' => 'Secretarias',
                'slug' => 'secretarias',
                'route' => '/dashboard/secretarias',
                'icon' => 'fluent:person-note-20-filled',
                'type' => 'link',
                'sort_order' => 5,
            ],
            [
                'name' => 'Clientes',
                'slug' => 'cliente',
                'route' => '/dashboard/cliente',
                'icon' => 'fluent:folder-person-20-filled',
                'type' => 'link',
                'sort_order' => 6,
            ],
            [
                'name' => 'Accesos',
                'slug' => 'accesos',
                'route' => '/dashboard/accesos',
                'icon' => 'i-lucide-key',
                'type' => 'dropdown',
                'sort_order' => 7,
            ]
        ];

        DB::table('menus')->insert($data);
    }
}
