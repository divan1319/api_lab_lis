<?php

namespace Tests\Feature;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Paciente;
use App\Models\ParametroConfig;
use App\Models\Resultado;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrdenResultadosTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private Role $adminRole;

    private Role $pacienteRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrador', 'is_active' => true]
        );

        $this->pacienteRole = Role::firstOrCreate(
            ['slug' => 'paciente'],
            ['name' => 'Paciente', 'is_active' => true]
        );

        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->sync([$this->adminRole->id]);
    }

    private function createPaciente(): Paciente
    {
        $user = User::factory()->create();
        $user->roles()->sync([$this->pacienteRole->id]);

        return Paciente::create([
            'user_id' => $user->id,
            'nombres' => 'Juan',
            'apellidos' => 'Pérez',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'M',
            'dui' => '12345678-9',
            'telefono' => '70000000',
            'email' => $user->email,
            'direccion' => 'San Salvador',
            'activo' => true,
        ]);
    }

    public function test_rutas_requieren_autenticacion(): void
    {
        $this->getJson('/api/orden/1')->assertStatus(401);
        $this->getJson('/api/orden/1/examenes/1/resultados')->assertStatus(401);
        $this->postJson('/api/orden/1/resultados', [])->assertStatus(401);
    }

    public function test_show_orden_retorna_arbol_con_perfiles_y_examenes(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();

        // 1. Exámenes individuales
        $ex1 = ItemCatalogo::create([
            'nombre' => 'Glucosa en Ayunas',
            'tipo' => 'examen',
            'precio' => 5.00,
            'codigo_interno' => 'EXM-000001',
        ]);

        $ex2 = ItemCatalogo::create([
            'nombre' => 'Colesterol Total',
            'tipo' => 'examen',
            'precio' => 6.00,
            'codigo_interno' => 'EXM-000002',
        ]);

        $ex3 = ItemCatalogo::create([
            'nombre' => 'General de Orina',
            'tipo' => 'examen',
            'precio' => 8.00,
            'codigo_interno' => 'EXM-000003',
        ]);

        // 2. Perfil con ex1 y ex2
        $perfil = ItemCatalogo::create([
            'nombre' => 'Perfil Lipídico',
            'tipo' => 'perfil',
            'precio' => 10.00,
            'codigo_interno' => 'PRF-000001',
        ]);
        $perfil->examenes()->sync([$ex1->id, $ex2->id]);

        // 3. Orden con el perfil y con un examen suelto (ex3)
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 18.00,
            'estado' => 'pendiente',
        ]);

        OrdenDetalle::create([
            'orden_id' => $orden->id,
            'item_id' => $perfil->id,
            'precio_aplicado' => 10.00,
        ]);

        OrdenDetalle::create([
            'orden_id' => $orden->id,
            'item_id' => $ex3->id,
            'precio_aplicado' => 8.00,
        ]);

        $response = $this->getJson("/api/orden/{$orden->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $orden->id)
            ->assertJsonPath('paciente.nombre_completo', 'Juan Pérez')
            ->assertJsonPath('arbol_examenes.0.tipo', 'perfil')
            ->assertJsonPath('arbol_examenes.0.label', 'Perfil Lipídico')
            ->assertJsonPath('arbol_examenes.0.icon', 'i-lucide-folder')
            ->assertJsonCount(2, 'arbol_examenes.0.children')
            ->assertJsonPath('arbol_examenes.0.children.0.label', 'Glucosa en Ayunas')
            ->assertJsonPath('arbol_examenes.0.children.0.tipo', 'examen')
            ->assertJsonPath('arbol_examenes.1.tipo', 'examen')
            ->assertJsonPath('arbol_examenes.1.label', 'General de Orina')
            ->assertJsonPath('arbol_examenes.1.icon', 'i-lucide-flask-conical');
    }

    public function test_get_estructura_con_resultados_retorna_arbol_y_valores_previos(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();

        $examen = ItemCatalogo::create([
            'nombre' => 'Hemograma Completo',
            'tipo' => 'examen',
            'precio' => 15.00,
            'codigo_interno' => 'EXM-000010',
        ]);

        $sec = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'nombre' => 'Fórmula Roja',
            'tipo' => 'seccion',
            'orden' => 1,
        ]);

        $paramHb = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'parent_id' => $sec->id,
            'nombre' => 'Hemoglobina',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $paramHb->id,
            'unidad_medida' => 'g/dL',
            'rango_referencia_texto' => '12.0 - 16.0',
            'tipo_dato' => 'numerico',
        ]);

        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 15.00,
            'estado' => 'pendiente',
        ]);

        // Registrar un resultado existente
        Resultado::create([
            'orden_id' => $orden->id,
            'estructura_examen_id' => $paramHb->id,
            'valor_resultado' => '14.2',
            'alerta_fuera_rango' => false,
            'validado_por' => $this->adminUser->id,
        ]);

        $response = $this->getJson("/api/orden/{$orden->id}/examenes/{$examen->id}/resultados");

        $response->assertStatus(200)
            ->assertJsonPath('orden.id', $orden->id)
            ->assertJsonPath('examen.id', $examen->id)
            ->assertJsonPath('estructura.0.nombre', 'Fórmula Roja')
            ->assertJsonPath('estructura.0.children.0.nombre', 'Hemoglobina')
            ->assertJsonPath('estructura.0.children.0.parametro_config.unidad_medida', 'g/dL')
            ->assertJsonPath('estructura.0.children.0.resultado.valor_resultado', '14.2');
    }

    public function test_guardar_resultados_crea_o_actualiza_y_cambia_estado(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();

        $examen = ItemCatalogo::create([
            'nombre' => 'Glucosa',
            'tipo' => 'examen',
            'precio' => 5.00,
            'codigo_interno' => 'EXM-000020',
        ]);

        $param = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'nombre' => 'Glucosa en Suero',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $param->id,
            'unidad_medida' => 'mg/dL',
            'tipo_dato' => 'numerico',
        ]);

        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 5.00,
            'estado' => 'pendiente',
        ]);

        $payload = [
            'resultados' => [
                [
                    'estructura_examen_id' => $param->id,
                    'valor_resultado' => '105',
                    'alerta_fuera_rango' => false,
                ],
            ],
        ];

        $response = $this->postJson("/api/orden/{$orden->id}/resultados", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Resultados guardados correctamente');

        $this->assertDatabaseHas('resultados', [
            'orden_id' => $orden->id,
            'estructura_examen_id' => $param->id,
            'valor_resultado' => '105',
            'alerta_fuera_rango' => false,
            'validado_por' => $this->adminUser->id,
        ]);

        // La orden debe haber pasado a 'en_proceso'
        $this->assertEquals('en_proceso', $orden->fresh()->estado);

        // Actualización de resultados existentes
        $payloadUpdate = [
            'resultados' => [
                [
                    'estructura_examen_id' => $param->id,
                    'valor_resultado' => '130',
                    'alerta_fuera_rango' => true,
                ],
            ],
        ];

        $responseUpdate = $this->postJson("/api/orden/{$orden->id}/resultados", $payloadUpdate);
        $responseUpdate->assertStatus(200);

        $this->assertDatabaseHas('resultados', [
            'orden_id' => $orden->id,
            'estructura_examen_id' => $param->id,
            'valor_resultado' => '130',
            'alerta_fuera_rango' => true,
        ]);

        // No debe duplicar el registro
        $this->assertEquals(1, Resultado::where('orden_id', $orden->id)->count());
    }

    public function test_guardar_resultados_valida_payload(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 5.00,
            'estado' => 'pendiente',
        ]);

        $this->postJson("/api/orden/{$orden->id}/resultados", [
            'resultados' => [],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['resultados']);

        $this->postJson("/api/orden/{$orden->id}/resultados", [
            'resultados' => [
                ['estructura_examen_id' => 99999],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['resultados.0.estructura_examen_id']);
    }

    /**
     * @return array{orden: Orden, parametro: EstructuraExamen}
     */
    private function createOrdenConParametro(Paciente $paciente, ?User $tecnico = null): array
    {
        $examen = ItemCatalogo::create([
            'nombre' => 'Glucosa',
            'tipo' => 'examen',
            'precio' => 5.00,
        ]);

        $parametro = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'nombre' => 'Glucosa en Suero',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);

        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'tecnico_id' => $tecnico?->id,
            'total_neto' => 5.00,
            'estado' => 'en_proceso',
        ]);

        return ['orden' => $orden, 'parametro' => $parametro];
    }

    public function test_paciente_recibe_403_al_guardar_resultados_de_su_orden(): void
    {
        $paciente = $this->createPaciente();
        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConParametro($paciente);

        Sanctum::actingAs($paciente->user);

        $this->postJson("/api/orden/{$orden->id}/resultados", [
            'resultados' => [
                ['estructura_examen_id' => $parametro->id, 'valor_resultado' => '90'],
            ],
        ])->assertForbidden()
            ->assertJsonPath('message', 'No cuentas con los permisos necesarios para realizar esta acción.');

        $this->assertDatabaseCount('resultados', 0);
    }

    public function test_paciente_recibe_403_al_finalizar_su_orden(): void
    {
        $paciente = $this->createPaciente();
        ['orden' => $orden] = $this->createOrdenConParametro($paciente);

        Sanctum::actingAs($paciente->user);

        $this->postJson("/api/orden/{$orden->id}/finalizar")
            ->assertForbidden()
            ->assertJsonPath('message', 'No cuentas con los permisos necesarios para realizar esta acción.');

        $this->assertSame('en_proceso', $orden->fresh()->estado);
    }

    public function test_tecnico_con_permisos_guarda_resultados_y_finaliza_su_orden(): void
    {
        $tecnicoRole = Role::firstOrCreate(
            ['slug' => 'tecnico'],
            ['name' => 'Técnico', 'is_active' => true]
        );
        $this->seed([PermissionsSeeder::class, RolePermissionsSeeder::class]);

        $tecnico = User::factory()->create();
        $tecnico->roles()->sync([$tecnicoRole->id]);

        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConParametro($this->createPaciente(), $tecnico);

        Sanctum::actingAs($tecnico);

        $this->postJson("/api/orden/{$orden->id}/resultados", [
            'resultados' => [
                ['estructura_examen_id' => $parametro->id, 'valor_resultado' => '90'],
            ],
        ])->assertOk();

        $this->postJson("/api/orden/{$orden->id}/finalizar")
            ->assertOk()
            ->assertJsonPath('orden.estado', 'validada');

        $this->assertDatabaseHas('resultados', [
            'orden_id' => $orden->id,
            'estructura_examen_id' => $parametro->id,
            'valor_resultado' => '90',
            'validado_por' => $tecnico->id,
        ]);
    }

    public function test_paciente_recibe_403_al_editar_su_orden(): void
    {
        $paciente = $this->createPaciente();
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_bruto' => 100.00,
            'total_neto' => 100.00,
            'estado' => 'pendiente',
        ]);

        Sanctum::actingAs($paciente->user);

        $this->putJson("/api/orden/{$orden->id}", ['porcentaje_descuento' => 100])
            ->assertForbidden();

        $this->assertEquals(100.00, $orden->fresh()->total_neto);
    }

    public function test_usuario_con_permiso_de_edicion_aplica_descuento_a_la_orden(): void
    {
        $paciente = $this->createPaciente();
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_bruto' => 100.00,
            'total_neto' => 100.00,
            'estado' => 'pendiente',
        ]);

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'ordenes.edit']));

        $this->putJson("/api/orden/{$orden->id}", ['porcentaje_descuento' => 10])
            ->assertOk();

        $this->assertEquals(90.00, $orden->fresh()->total_neto);
    }

    private function createOrdenDe(Paciente $paciente, string $estado): Orden
    {
        return Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_bruto' => 10.00,
            'total_neto' => 10.00,
            'estado' => $estado,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadDeOrden(Paciente $paciente): array
    {
        $examen = ItemCatalogo::create(['nombre' => 'Glucosa', 'tipo' => 'examen', 'precio' => 8.00, 'activo' => true]);

        return [
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_bruto' => 8.00,
            'items' => [['id' => $examen->id]],
        ];
    }

    public function test_personal_sin_permiso_recibe_403_al_crear_una_orden(): void
    {
        $payload = $this->payloadDeOrden($this->createPaciente());
        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view']));

        $this->postJson('/api/orden', $payload)->assertForbidden();

        $this->assertDatabaseCount('ordenes', 0);
    }

    public function test_personal_con_permiso_crea_una_orden(): void
    {
        $payload = $this->payloadDeOrden($this->createPaciente());
        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.create']));

        $this->postJson('/api/orden', $payload)->assertCreated();

        $this->assertDatabaseCount('ordenes', 1);
    }

    public function test_paciente_cancela_su_orden_pendiente(): void
    {
        $paciente = $this->createPaciente();
        $orden = $this->createOrdenDe($paciente, 'pendiente');
        Sanctum::actingAs($paciente->user);

        $this->deleteJson("/api/orden/{$orden->id}")->assertOk();

        $this->assertModelMissing($orden);
    }

    public function test_paciente_recibe_403_al_eliminar_su_orden_asignada(): void
    {
        $paciente = $this->createPaciente();
        $orden = $this->createOrdenDe($paciente, 'asignada');
        Sanctum::actingAs($paciente->user);

        $this->deleteJson("/api/orden/{$orden->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Solo puedes cancelar órdenes pendientes.');

        $this->assertModelExists($orden);
    }

    public function test_personal_sin_permiso_recibe_403_al_eliminar_una_orden(): void
    {
        $orden = $this->createOrdenDe($this->createPaciente(), 'pendiente');
        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view']));

        $this->deleteJson("/api/orden/{$orden->id}")->assertForbidden();

        $this->assertModelExists($orden);
    }

    public function test_usuario_sin_rol_ni_permiso_no_ve_ordenes_ni_reportes(): void
    {
        $orden = $this->createOrdenDe($this->createPaciente(), 'validada');
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/orden')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->getJson("/api/orden/{$orden->id}/reporte-pdf")->assertForbidden();
    }

    public function test_asignar_tecnico_por_api_requiere_su_propio_permiso(): void
    {
        $orden = $this->createOrdenDe($this->createPaciente(), 'pendiente');
        $tecnico = User::factory()->create();

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'ordenes.edit']));
        $this->putJson("/api/orden/{$orden->id}", ['tecnico_id' => $tecnico->id])->assertForbidden();
        $this->assertNull($orden->fresh()->tecnico_id);

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'ordenes.assign-technician']));
        $this->putJson("/api/orden/{$orden->id}", ['tecnico_id' => $tecnico->id])->assertOk();
        $this->assertSame($tecnico->id, $orden->fresh()->tecnico_id);
    }

    public function test_entregar_orden_por_api_requiere_su_propio_permiso(): void
    {
        $orden = $this->createOrdenDe($this->createPaciente(), 'validada');

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'ordenes.edit']));
        $this->putJson("/api/orden/{$orden->id}", ['estado' => 'entregada'])->assertForbidden();
        $this->assertSame('validada', $orden->fresh()->estado);

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'ordenes.deliver']));
        $this->putJson("/api/orden/{$orden->id}", ['estado' => 'entregada'])->assertOk();
        $this->assertSame('entregada', $orden->fresh()->estado);
    }

    public function test_personal_necesita_permiso_para_descargar_el_reporte(): void
    {
        $orden = $this->createOrdenDe($this->createPaciente(), 'validada');

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view']));
        $this->get("/api/orden/{$orden->id}/reporte-pdf")->assertForbidden();

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'ordenes.download-report']));
        $this->get("/api/orden/{$orden->id}/reporte-pdf")->assertOk();
    }

    public function test_personal_necesita_permiso_para_ver_la_estructura_de_resultados(): void
    {
        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConParametro($this->createPaciente());
        $uri = "/api/orden/{$orden->id}/examenes/{$parametro->examen_id}/resultados";

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view']));
        $this->getJson($uri)->assertForbidden();

        Sanctum::actingAs($this->createUserWithPermissions(['ordenes.view', 'resultados.view']));
        $this->getJson($uri)->assertOk();
    }

    public function test_paciente_solo_ve_por_api_los_resultados_de_ordenes_validadas(): void
    {
        $paciente = $this->createPaciente();
        ['orden' => $orden, 'parametro' => $parametro] = $this->createOrdenConParametro($paciente);
        $uri = "/api/orden/{$orden->id}/examenes/{$parametro->examen_id}/resultados";

        Sanctum::actingAs($paciente->user);

        $this->getJson($uri)
            ->assertForbidden()
            ->assertJsonPath('message', 'Los resultados aún no han sido validados.');

        $orden->update(['estado' => 'validada']);

        $this->getJson($uri)->assertOk();
    }

    public function test_puede_finalizar_orden(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 10.00,
            'estado' => 'en_proceso',
        ]);

        $response = $this->postJson("/api/orden/{$orden->id}/finalizar");

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Orden finalizada y validada correctamente')
            ->assertJsonPath('orden.estado', 'validada');

        $this->assertEquals('validada', $orden->fresh()->estado);
    }

    public function test_puede_crear_orden_con_pago_parcial(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();
        $examen = ItemCatalogo::create([
            'nombre' => 'Hemograma Completo',
            'tipo' => 'examen',
            'precio' => 15.00,
            'activo' => true,
        ]);

        $payload = [
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total' => 15.00,
            'pago_parcial' => true,
            'cantidad_pago_parcial' => 10.00,
            'items' => [
                ['id' => $examen->id, 'tipo' => 'examen'],
            ],
        ];

        $response = $this->postJson('/api/orden', $payload);

        $response->assertStatus(201);
        $ordenId = $response->json('id');

        $this->assertDatabaseHas('ordenes', [
            'id' => $ordenId,
            'paciente_id' => $paciente->id,
            'total_neto' => 15.00,
            'pago_parcial' => true,
            'cantidad_pago_parcial' => 10.00,
        ]);

        $this->assertDatabaseHas('orden_detalles', [
            'orden_id' => $ordenId,
            'item_id' => $examen->id,
            'precio_aplicado' => 15.00,
        ]);
    }

    public function test_puede_crear_orden_sin_pago_parcial(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();
        $examen = ItemCatalogo::create([
            'nombre' => 'Glucosa en Ayunas',
            'tipo' => 'examen',
            'precio' => 8.00,
            'activo' => true,
        ]);

        $payload = [
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_bruto' => 8.00,
            'porcentaje_descuento' => 0,
            'total_neto' => 8.00,
            'pago_parcial' => false,
            'cantidad_pago_parcial' => null,
            'items' => [
                ['id' => $examen->id, 'tipo' => 'examen'],
            ],
        ];

        $response = $this->postJson('/api/orden', $payload);

        $response->assertStatus(201);
        $ordenId = $response->json('id');

        $this->assertDatabaseHas('ordenes', [
            'id' => $ordenId,
            'paciente_id' => $paciente->id,
            'total_bruto' => 8.00,
            'porcentaje_descuento' => 0,
            'total_neto' => 8.00,
            'total_pagado' => 8.00,
            'pago_parcial' => false,
            'cantidad_pago_parcial' => null,
        ]);
    }

    public function test_puede_crear_orden_con_descuento_y_pago_parcial(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();
        $examen = ItemCatalogo::create([
            'nombre' => 'Perfil Lipídico',
            'tipo' => 'examen',
            'precio' => 100.00,
            'activo' => true,
        ]);

        $payload = [
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_bruto' => 100.00,
            'porcentaje_descuento' => 20.00, // 20% desc -> total_neto = 80.00
            'total_neto' => 80.00,
            'pago_parcial' => true,
            'cantidad_pago_parcial' => 30.00,
            'items' => [
                ['id' => $examen->id, 'tipo' => 'examen'],
            ],
        ];

        $response = $this->postJson('/api/orden', $payload);

        $response->assertStatus(201);
        $ordenId = $response->json('id');

        $this->assertDatabaseHas('ordenes', [
            'id' => $ordenId,
            'paciente_id' => $paciente->id,
            'total_bruto' => 100.00,
            'porcentaje_descuento' => 20.00,
            'total_neto' => 80.00,
            'pago_parcial' => true,
            'cantidad_pago_parcial' => 30.00,
            'total_pagado' => 30.00,
        ]);
    }
}
