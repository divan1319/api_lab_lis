<?php

namespace Tests\Feature;

use App\Filament\Resources\ItemCatalogos\Pages\GestionarEstructuraExamen;
use App\Filament\Resources\Ordens\Pages\CapturarResultados;
use App\Filament\Resources\Ordens\Pages\ListOrdens;
use App\Filament\Resources\Pacientes\Pages\EditPaciente;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RelationManagers\MenusRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Paciente;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Database\Seeders\RolSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PermisosPersonalPanelTest extends TestCase
{
    use RefreshDatabase;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolSeeder::class, PermissionsSeeder::class, RolePermissionsSeeder::class]);

        $usuarioPaciente = User::factory()->create();
        $this->paciente = Paciente::create([
            'user_id' => $usuarioPaciente->id,
            'nombres' => 'Juan',
            'apellidos' => 'Pérez',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'M',
        ]);
    }

    private function createUsuarioConRol(string $rolSlug): User
    {
        $user = User::factory()->create();
        $user->roles()->sync([Role::where('slug', $rolSlug)->value('id')]);

        return $user;
    }

    private function createOrden(string $estado, ?User $tecnico = null): Orden
    {
        return Orden::create([
            'paciente_id' => $this->paciente->id,
            'recepcionista_id' => $this->paciente->user_id,
            'tecnico_id' => $tecnico?->id,
            'estado' => $estado,
            'total_bruto' => 10.00,
            'total_neto' => 10.00,
        ]);
    }

    /**
     * Orden con un examen de un parámetro, para capturar resultados.
     *
     * @return array{orden: Orden, parametro: EstructuraExamen}
     */
    private function createOrdenConExamen(string $estado, ?User $tecnico = null): array
    {
        $examen = ItemCatalogo::create(['nombre' => 'Glucosa', 'tipo' => 'examen', 'precio' => 8.00, 'activo' => true]);
        $parametro = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'nombre' => 'Glucosa en Suero',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);

        $orden = $this->createOrden($estado, $tecnico);
        OrdenDetalle::create(['orden_id' => $orden->id, 'item_id' => $examen->id, 'precio_aplicado' => 8.00]);

        return ['orden' => $orden, 'parametro' => $parametro];
    }

    public function test_secretaria_gestiona_ordenes_y_pacientes_desde_el_panel(): void
    {
        $orden = $this->createOrden('pendiente');

        $this->actingAs($this->createUsuarioConRol('secretaria'));

        $this->get('/dashboard/ordens')->assertOk();
        $this->get('/dashboard/ordens/create')->assertOk();
        $this->get("/dashboard/ordens/{$orden->id}/edit")->assertOk();
        $this->get('/dashboard/pacientes')->assertOk();
        $this->get('/dashboard/pacientes/create')->assertOk();
        $this->get("/dashboard/pacientes/{$this->paciente->id}/edit")->assertOk();
    }

    public function test_secretaria_ve_las_acciones_de_recepcion_en_ordenes(): void
    {
        $pendiente = $this->createOrden('pendiente');
        $validada = $this->createOrden('validada');

        $this->actingAs($this->createUsuarioConRol('secretaria'));

        Livewire::test(ListOrdens::class)
            ->assertCanSeeTableRecords([$pendiente, $validada])
            ->assertActionVisible(TestAction::make('asignarTecnico')->table($pendiente))
            ->assertActionVisible(TestAction::make('delete')->table($pendiente))
            ->assertActionVisible(TestAction::make('entregarCobro')->table($validada));
    }

    public function test_secretaria_no_puede_eliminar_pacientes(): void
    {
        $this->actingAs($this->createUsuarioConRol('secretaria'));

        Livewire::test(EditPaciente::class, ['record' => $this->paciente->getRouteKey()])
            ->assertActionHidden('delete');
    }

    public function test_secretaria_captura_y_valida_resultados(): void
    {
        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConExamen('pendiente');

        $this->actingAs($this->createUsuarioConRol('secretaria'));

        Livewire::test(CapturarResultados::class, ['record' => $orden->id])
            ->set("resultsForm.{$parametro->id}", '95')
            ->call('guardarResultados')
            ->assertNotified('Resultados clínicos guardados exitosamente')
            ->call('finalizarOrden')
            ->assertNotified('Orden finalizada y validada exitosamente');

        $this->assertDatabaseHas('resultados', [
            'orden_id' => $orden->id,
            'estructura_examen_id' => $parametro->id,
            'valor_resultado' => '95',
        ]);
        $this->assertSame('validada', $orden->fresh()->estado);
    }

    public function test_secretaria_ve_el_catalogo_en_solo_lectura_y_no_accede_a_accesos(): void
    {
        $this->actingAs($this->createUsuarioConRol('secretaria'));

        $this->get('/dashboard/item-catalogos')->assertOk();
        $this->get('/dashboard/categoria-item-catalogos')->assertOk();
        $this->get('/dashboard/item-catalogos/create')->assertForbidden();
        $this->get('/dashboard/roles')->assertForbidden();
    }

    public function test_tecnico_solo_ve_las_ordenes_que_tiene_asignadas(): void
    {
        $tecnico = $this->createUsuarioConRol('tecnico');
        $asignada = $this->createOrden('asignada', $tecnico);
        $ajena = $this->createOrden('asignada', $this->createUsuarioConRol('tecnico'));

        $this->actingAs($tecnico);

        Livewire::test(ListOrdens::class)
            ->assertCanSeeTableRecords([$asignada])
            ->assertCanNotSeeTableRecords([$ajena]);
    }

    public function test_tecnico_no_ve_las_acciones_de_recepcion_en_ordenes(): void
    {
        $tecnico = $this->createUsuarioConRol('tecnico');
        $asignada = $this->createOrden('asignada', $tecnico);
        $validada = $this->createOrden('validada', $tecnico);

        $this->actingAs($tecnico);

        Livewire::test(ListOrdens::class)
            ->assertActionVisible(TestAction::make('capturarResultados')->table($asignada))
            ->assertActionVisible(TestAction::make('descargarPdf')->table($asignada))
            ->assertActionHidden(TestAction::make('asignarTecnico')->table($asignada))
            ->assertActionHidden(TestAction::make('edit')->table($asignada))
            ->assertActionHidden(TestAction::make('delete')->table($asignada))
            ->assertActionHidden(TestAction::make('entregarCobro')->table($validada));
    }

    public function test_tecnico_recibe_403_al_crear_o_editar_ordenes(): void
    {
        $tecnico = $this->createUsuarioConRol('tecnico');
        $orden = $this->createOrden('asignada', $tecnico);

        $this->actingAs($tecnico);

        $this->get('/dashboard/ordens/create')->assertForbidden();
        $this->get("/dashboard/ordens/{$orden->id}/edit")->assertForbidden();
    }

    public function test_tecnico_captura_resultados_de_su_orden(): void
    {
        $tecnico = $this->createUsuarioConRol('tecnico');
        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConExamen('asignada', $tecnico);

        $this->actingAs($tecnico);

        Livewire::test(CapturarResultados::class, ['record' => $orden->id])
            ->set("resultsForm.{$parametro->id}", '102')
            ->call('guardarResultados')
            ->assertNotified('Resultados clínicos guardados exitosamente');

        $this->assertDatabaseHas('resultados', [
            'orden_id' => $orden->id,
            'valor_resultado' => '102',
            'validado_por' => $tecnico->id,
        ]);
    }

    public function test_tecnico_consulta_pacientes_en_solo_lectura(): void
    {
        $this->actingAs($this->createUsuarioConRol('tecnico'));

        $this->get('/dashboard/pacientes')->assertOk();
        $this->get("/dashboard/pacientes/{$this->paciente->id}")
            ->assertOk()
            ->assertSee('Juan');
        $this->get("/dashboard/pacientes/{$this->paciente->id}/edit")->assertForbidden();
        $this->get('/dashboard/pacientes/create')->assertForbidden();
    }

    public function test_tecnico_recibe_403_al_eliminar_nodos_de_estructura(): void
    {
        ['parametro' => $parametro] = $this->createOrdenConExamen('pendiente');

        $this->actingAs($this->createUsuarioConRol('tecnico'));

        Livewire::test(GestionarEstructuraExamen::class, ['record' => $parametro->examen_id])
            ->assertActionHidden('crearSeccion')
            ->assertActionHidden('crearParametro')
            ->call('eliminarNodo', $parametro->id)
            ->assertForbidden();

        $this->assertModelExists($parametro);
    }

    public function test_personal_sin_permiso_de_captura_ve_resultados_en_solo_lectura(): void
    {
        Role::where('slug', 'secretaria')->first()->permissions()->detach(
            Permission::whereIn('slug', ['resultados.capture', 'resultados.validate'])->pluck('id')
        );
        $user = $this->createUsuarioConRol('secretaria');

        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConExamen('en_proceso');

        $this->actingAs($user);

        $this->get("/dashboard/ordens/{$orden->id}/resultados")
            ->assertOk()
            ->assertDontSee('Guardar Resultados')
            ->assertDontSee('Finalizar y Validar Orden');

        Livewire::test(CapturarResultados::class, ['record' => $orden->id])
            ->set("resultsForm.{$parametro->id}", '1')
            ->call('guardarResultados')
            ->assertForbidden();

        $this->assertDatabaseCount('resultados', 0);
    }

    public function test_secretaria_sin_permisos_granulares_no_ve_asignar_entregar_ni_pdf(): void
    {
        Role::where('slug', 'secretaria')->first()->permissions()->detach(
            Permission::whereIn('slug', ['ordenes.assign-technician', 'ordenes.deliver', 'ordenes.download-report'])->pluck('id')
        );
        $pendiente = $this->createOrden('pendiente');
        $validada = $this->createOrden('validada');

        $this->actingAs($this->createUsuarioConRol('secretaria'));

        Livewire::test(ListOrdens::class)
            ->assertActionVisible(TestAction::make('edit')->table($pendiente))
            ->assertActionHidden(TestAction::make('asignarTecnico')->table($pendiente))
            ->assertActionHidden(TestAction::make('entregarCobro')->table($validada))
            ->assertActionHidden(TestAction::make('descargarPdf')->table($validada));
    }

    public function test_tecnico_sin_permisos_de_resultados_no_accede_a_ellos(): void
    {
        Role::where('slug', 'tecnico')->first()->permissions()->detach(
            Permission::whereIn('slug', ['resultados.view', 'resultados.capture'])->pluck('id')
        );
        $tecnico = $this->createUsuarioConRol('tecnico');
        $orden = $this->createOrden('asignada', $tecnico);

        $this->actingAs($tecnico);

        Livewire::test(ListOrdens::class)
            ->assertActionHidden(TestAction::make('capturarResultados')->table($orden));

        $this->get("/dashboard/ordens/{$orden->id}/resultados")->assertForbidden();
    }

    /**
     * @param  array<int, string>  $permisoSlugs
     */
    private function darPermisosAlRol(string $rolSlug, array $permisoSlugs): void
    {
        $this->seed(PermissionsSeeder::class);

        Role::where('slug', $rolSlug)->first()->permissions()->syncWithoutDetaching(
            Permission::whereIn('slug', $permisoSlugs)->pluck('id')
        );
    }

    public function test_las_categorias_usan_su_propio_permiso(): void
    {
        Role::where('slug', 'secretaria')->first()->permissions()->detach(
            Permission::where('slug', 'categorias.view')->pluck('id')
        );

        $this->actingAs($this->createUsuarioConRol('secretaria'));

        $this->get('/dashboard/item-catalogos')->assertOk();
        $this->get('/dashboard/categoria-item-catalogos')->assertForbidden();
    }

    public function test_un_modulo_de_accesos_se_habilita_con_su_permiso(): void
    {
        $this->darPermisosAlRol('secretaria', ['roles.view']);

        $this->actingAs($this->createUsuarioConRol('secretaria'));

        $this->get('/dashboard/roles')->assertOk();
        $this->get('/dashboard/roles/create')->assertForbidden();
        $this->get('/dashboard/permissions')->assertForbidden();
    }

    public function test_el_campo_de_roles_del_usuario_requiere_asignar_roles(): void
    {
        $this->darPermisosAlRol('secretaria', ['usuarios.view', 'usuarios.create']);
        $this->actingAs($this->createUsuarioConRol('secretaria'));

        Livewire::test(CreateUser::class)->assertFormFieldHidden('roles');

        $this->darPermisosAlRol('secretaria', ['usuarios.assign-roles']);

        Livewire::test(CreateUser::class)->assertFormFieldVisible('roles');
    }

    public function test_vincular_menus_a_un_rol_requiere_editar_roles(): void
    {
        $rol = Role::where('slug', 'tecnico')->first();
        $this->darPermisosAlRol('secretaria', ['roles.view']);
        $this->actingAs($this->createUsuarioConRol('secretaria'));

        Livewire::test(MenusRelationManager::class, ['ownerRecord' => $rol, 'pageClass' => EditRole::class])
            ->assertActionHidden(TestAction::make('attach')->table());

        $this->darPermisosAlRol('secretaria', ['roles.edit']);

        Livewire::test(MenusRelationManager::class, ['ownerRecord' => $rol, 'pageClass' => EditRole::class])
            ->assertActionVisible(TestAction::make('attach')->table());
    }
}
