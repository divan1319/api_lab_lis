<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $user = User::create([
            'name' => 'Daniel Ivan Lopez',
            'email' => 'lopez.garcia1319@gmail.com',
            'password' => Hash::make('password'),
        ]);

        $user2 = User::create([
            'name' => 'Usuario Prueba',
            'email' => 'usuario@prueba.com',
            'password' => Hash::make('password'),
        ]);

        // Asigna el rol de administrador
        $user->roles()->sync([Role::query()->where('slug', 'admin')->first()->id]);
        $user2->roles()->sync([Role::query()->where('slug', 'admin')->first()->id]);

        // Asigna los menús activos al rol de administrador
        $rolId = Role::query()->where('slug', 'admin')->first()->id;
        // Obtener los menús activos
        $menuIds = Menu::query()->where('is_active', true)->pluck('id');
        // Obtener los permisos activos
        $permissionIds = Permission::query()->where('is_active', true)->pluck('id');
        // Insertar los menús activos al rol de administrador
        $menuIds->each(function ($menuId) use ($rolId) {
            DB::table('menu_role')->insert([
                'menu_id' => $menuId,
                'role_id' => $rolId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        // Insertar los permisos activos al rol de administrador
        $permissionIds->each(function ($permissionId) use ($rolId) {
            DB::table('permission_role')->insert([
                'permission_id' => $permissionId,
                'role_id' => $rolId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
