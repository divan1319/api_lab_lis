<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Limpiar posible menú desactualizado de iteraciones anteriores
        DB::table('menus')->where('slug', 'cliente')->delete();

        // 1. Menús principales (nivel raíz)
        $rootMenus = [
            [
                'name' => 'Dashboard',
                'slug' => 'dashboard',
                'route' => '/dashboard',
                'icon' => 'i-lucide-house',
                'type' => 'link',
                'sort_order' => 1,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Órdenes',
                'slug' => 'ordenes',
                'route' => '/dashboard/ordenes',
                'icon' => 'i-lucide-clipboard-list',
                'type' => 'link',
                'sort_order' => 2,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Exámenes',
                'slug' => 'examenes',
                'route' => '/dashboard/examenes',
                'icon' => 'i-lucide-file',
                'type' => 'link',
                'sort_order' => 3,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Perfiles',
                'slug' => 'perfiles',
                'route' => '/dashboard/perfiles',
                'icon' => 'i-lucide-file-stack',
                'type' => 'link',
                'sort_order' => 4,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Pacientes',
                'slug' => 'pacientes',
                'route' => '/dashboard/pacientes',
                'icon' => 'fluent:folder-person-20-filled',
                'type' => 'link',
                'sort_order' => 5,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Técnicos',
                'slug' => 'tecnicos',
                'route' => '/dashboard/tecnicos',
                'icon' => 'fluent:person-accounts-20-filled',
                'type' => 'link',
                'sort_order' => 6,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Secretarias',
                'slug' => 'secretarias',
                'route' => '/dashboard/secretarias',
                'icon' => 'fluent:person-note-20-filled',
                'type' => 'link',
                'sort_order' => 7,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Mi Perfil',
                'slug' => 'perfil',
                'route' => '/dashboard/perfil',
                'icon' => 'i-lucide-user',
                'type' => 'dropdown',
                'sort_order' => 8,
                'parent_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Accesos',
                'slug' => 'accesos',
                'route' => '/dashboard/accesos',
                'icon' => 'i-lucide-key',
                'type' => 'dropdown',
                'sort_order' => 9,
                'parent_id' => null,
                'is_active' => true,
            ],
        ];

        DB::table('menus')->upsert(
            $rootMenus,
            ['slug'],
            ['name', 'route', 'icon', 'type', 'sort_order', 'parent_id', 'is_active']
        );

        // 2. Submenús y rutas dinámicas de detalle (hijos)
        $ordenesId = DB::table('menus')->where('slug', 'ordenes')->value('id');
        $examenesId = DB::table('menus')->where('slug', 'examenes')->value('id');

        $detailMenus = [
            [
                'name' => 'Resultados de Orden',
                'slug' => 'ordenes.detalle',
                'route' => '/dashboard/ordenes/[id]',
                'icon' => 'i-heroicons-beaker',
                'type' => 'detail',
                'sort_order' => 1,
                'parent_id' => $ordenesId,
                'is_active' => true,
            ],
            [
                'name' => 'Estructura de Examen',
                'slug' => 'examenes.estructura',
                'route' => '/dashboard/examenes/[id]/estructura',
                'icon' => 'i-heroicons-cube-transparent',
                'type' => 'detail',
                'sort_order' => 1,
                'parent_id' => $examenesId,
                'is_active' => true,
            ],
        ];

        DB::table('menus')->upsert(
            $detailMenus,
            ['slug'],
            ['name', 'route', 'icon', 'type', 'sort_order', 'parent_id', 'is_active']
        );
    }
}
