<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_volver_a_ejecutarlo_conserva_los_permisos_asignados_manualmente(): void
    {
        $this->seed([RolSeeder::class, PermissionsSeeder::class, RolePermissionsSeeder::class]);

        $tecnico = Role::where('slug', 'tecnico')->first();
        $permisoManual = Permission::where('slug', 'exams.edit')->first();
        $tecnico->permissions()->attach($permisoManual->id);
        $totalAntes = $tecnico->permissions()->count();

        $this->seed(RolePermissionsSeeder::class);

        $this->assertTrue($tecnico->permissions()->whereKey($permisoManual->id)->exists());
        $this->assertSame($totalAntes, $tecnico->permissions()->count());
    }
}
