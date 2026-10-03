<?php

namespace Tests\Feature;

use App\Filament\Resources\Ordens\Pages\CapturarResultados;
use App\Filament\Resources\Ordens\Pages\CreateOrden;
use App\Filament\Resources\Ordens\Pages\ListOrdens;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class PacienteOrdenesTest extends TestCase
{
    use RefreshDatabase;

    private Role $pacienteRole;

    private User $pacienteUser;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pacienteRole = Role::firstOrCreate(
            ['slug' => 'paciente'],
            ['name' => 'Paciente', 'is_active' => true]
        );

        $this->paciente = $this->createPaciente('12345678-9');
        $this->pacienteUser = $this->paciente->user;
    }

    private function createPaciente(string $dui): Paciente
    {
        $user = User::factory()->create();
        $user->roles()->sync([$this->pacienteRole->id]);

        return Paciente::create([
            'user_id' => $user->id,
            'nombres' => 'Juan',
            'apellidos' => 'Pérez',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'M',
            'dui' => $dui,
            'email' => $user->email,
        ]);
    }

    private function createExamen(string $nombre, float $precio, bool $activo = true): ItemCatalogo
    {
        return ItemCatalogo::create([
            'nombre' => $nombre,
            'tipo' => 'examen',
            'precio' => $precio,
            'activo' => $activo,
        ]);
    }

    private function createOrden(Paciente $paciente, string $estado): Orden
    {
        return Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $paciente->user_id,
            'estado' => $estado,
            'total_bruto' => 10.00,
            'total_neto' => 10.00,
            'total_pagado' => 0,
        ]);
    }

    public function test_paciente_ve_solo_sus_ordenes_en_el_listado(): void
    {
        $ordenPropia = $this->createOrden($this->paciente, 'pendiente');
        $ordenAjena = $this->createOrden($this->createPaciente('98765432-1'), 'pendiente');

        $this->actingAs($this->pacienteUser);

        Livewire::test(ListOrdens::class)
            ->assertCanSeeTableRecords([$ordenPropia])
            ->assertCanNotSeeTableRecords([$ordenAjena]);
    }

    public function test_paciente_crea_su_orden_pendiente_de_pago_con_precios_del_catalogo(): void
    {
        $glucosa = $this->createExamen('Glucosa', 8.00);
        $hemograma = $this->createExamen('Hemograma', 12.50);

        $this->actingAs($this->pacienteUser);

        Livewire::test(CreateOrden::class)
            ->fillForm(['items' => [$glucosa->id, $hemograma->id]])
            ->call('create')
            ->assertHasNoFormErrors();

        $orden = Orden::sole();

        $this->assertSame($this->paciente->id, $orden->paciente_id);
        $this->assertSame($this->pacienteUser->id, $orden->recepcionista_id);
        $this->assertSame('pendiente', $orden->estado);
        $this->assertEquals(20.50, $orden->total_bruto);
        $this->assertEquals(0, $orden->porcentaje_descuento);
        $this->assertEquals(20.50, $orden->total_neto);
        $this->assertEquals(0, $orden->total_pagado);
        $this->assertFalse($orden->pago_parcial);
        $this->assertEqualsCanonicalizing(
            [$glucosa->id, $hemograma->id],
            $orden->detalles()->pluck('item_id')->all()
        );
    }

    public function test_paciente_no_puede_elegir_otro_paciente_ni_montos_al_crear_por_api(): void
    {
        $otroPaciente = $this->createPaciente('98765432-1');
        $examen = $this->createExamen('Glucosa', 8.00);

        Sanctum::actingAs($this->pacienteUser);

        $response = $this->postJson('/api/orden', [
            'paciente_id' => $otroPaciente->id,
            'recepcionista_id' => $otroPaciente->user_id,
            'total_bruto' => 1.00,
            'porcentaje_descuento' => 50,
            'total_neto' => 0.50,
            'total_pagado' => 0.50,
            'items' => [['id' => $examen->id]],
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('ordenes', [
            'id' => $response->json('id'),
            'paciente_id' => $this->paciente->id,
            'recepcionista_id' => $this->pacienteUser->id,
            'total_bruto' => 8.00,
            'porcentaje_descuento' => 0,
            'total_neto' => 8.00,
            'total_pagado' => 0,
        ]);
    }

    public function test_paciente_no_puede_solicitar_analisis_inactivos(): void
    {
        $inactivo = $this->createExamen('Examen Descontinuado', 5.00, activo: false);

        Sanctum::actingAs($this->pacienteUser);

        $response = $this->postJson('/api/orden', ['items' => [['id' => $inactivo->id]]]);

        $response->assertStatus(500);
        $this->assertSame('Uno o más análisis seleccionados no están disponibles.', $response->json());
        $this->assertDatabaseCount('ordenes', 0);
    }

    public function test_usuario_paciente_sin_ficha_recibe_403_al_abrir_crear_orden(): void
    {
        $usuarioSinFicha = User::factory()->create();
        $usuarioSinFicha->roles()->sync([$this->pacienteRole->id]);

        $this->actingAs($usuarioSinFicha)
            ->get('/dashboard/ordens/create')
            ->assertForbidden();
    }

    public function test_paciente_recibe_403_al_abrir_edicion_de_su_orden(): void
    {
        $orden = $this->createOrden($this->paciente, 'pendiente');

        $this->actingAs($this->pacienteUser)
            ->get("/dashboard/ordens/{$orden->id}/edit")
            ->assertForbidden();
    }

    public function test_paciente_cancela_su_orden_pendiente(): void
    {
        $orden = $this->createOrden($this->paciente, 'pendiente');

        $this->actingAs($this->pacienteUser);

        Livewire::test(ListOrdens::class)
            ->callAction(TestAction::make('delete')->table($orden))
            ->assertNotified('Orden cancelada');

        $this->assertModelMissing($orden);
    }

    public function test_paciente_no_puede_cancelar_orden_asignada(): void
    {
        $orden = $this->createOrden($this->paciente, 'asignada');

        $this->actingAs($this->pacienteUser);

        Livewire::test(ListOrdens::class)
            ->assertActionHidden(TestAction::make('delete')->table($orden));
    }

    public function test_paciente_no_ve_acciones_del_personal_en_sus_ordenes(): void
    {
        $orden = $this->createOrden($this->paciente, 'validada');

        $this->actingAs($this->pacienteUser);

        Livewire::test(ListOrdens::class)
            ->assertActionVisible(TestAction::make('capturarResultados')->table($orden))
            ->assertActionVisible(TestAction::make('descargarPdf')->table($orden))
            ->assertActionHidden(TestAction::make('asignarTecnico')->table($orden))
            ->assertActionHidden(TestAction::make('entregarCobro')->table($orden))
            ->assertActionHidden(TestAction::make('edit')->table($orden));
    }

    public function test_paciente_recibe_403_al_ver_resultados_de_orden_no_validada(): void
    {
        $orden = $this->createOrden($this->paciente, 'en_proceso');

        $this->actingAs($this->pacienteUser)
            ->get("/dashboard/ordens/{$orden->id}/resultados")
            ->assertForbidden();
    }

    public function test_paciente_ve_resultados_validados_en_solo_lectura(): void
    {
        $orden = $this->createOrden($this->paciente, 'validada');

        $this->actingAs($this->pacienteUser)
            ->get("/dashboard/ordens/{$orden->id}/resultados")
            ->assertOk()
            ->assertSee("Resultados: {$orden->codigo_orden}")
            ->assertDontSee('Guardar Resultados')
            ->assertDontSee('Finalizar y Validar Orden');
    }

    public function test_paciente_recibe_403_al_intentar_guardar_resultados(): void
    {
        $orden = $this->createOrden($this->paciente, 'validada');

        $this->actingAs($this->pacienteUser);

        Livewire::test(CapturarResultados::class, ['record' => $orden->id])
            ->set('resultsForm', [1 => '100'])
            ->call('guardarResultados')
            ->assertForbidden();

        $this->assertDatabaseCount('resultados', 0);
    }
}
