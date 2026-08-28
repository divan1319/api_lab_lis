<?php

namespace Tests\Feature;

use App\Models\Antibiotico;
use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Paciente;
use App\Models\ParametroConfig;
use App\Models\Resultado;
use App\Models\ResultadoAntibiograma;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReporteLaboratorioPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private Role $adminRole;

    private Role $pacienteRole;

    private Role $tecnicoRole;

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

        $this->tecnicoRole = Role::firstOrCreate(
            ['slug' => 'tecnico'],
            ['name' => 'Técnico', 'is_active' => true]
        );

        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->sync([$this->adminRole->id]);
    }

    private function createPaciente(?string $nombre = 'Carlos', ?string $apellido = 'Gómez'): Paciente
    {
        $user = User::factory()->create();
        $user->roles()->sync([$this->pacienteRole->id]);

        return Paciente::create([
            'user_id' => $user->id,
            'nombres' => $nombre,
            'apellidos' => $apellido,
            'fecha_nacimiento' => '1995-06-15',
            'genero' => 'M',
            'dui' => fake()->unique()->numerify('########-#'),
            'telefono' => '71234567',
            'email' => $user->email,
            'direccion' => 'San Salvador',
            'activo' => true,
        ]);
    }

    public function test_descargar_pdf_requiere_autenticacion(): void
    {
        $response = $this->getJson('/api/orden/1/reporte-pdf');
        $response->assertStatus(401);
    }

    public function test_descargar_pdf_falla_si_orden_no_esta_validada_para_paciente(): void
    {
        $paciente = $this->createPaciente();
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 20.00,
            'estado' => 'pendiente',
        ]);

        Sanctum::actingAs($paciente->user);

        $response = $this->getJson("/api/orden/{$orden->id}/reporte-pdf");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Los resultados aún no han sido validados por el personal facultativo.');
    }

    public function test_descargar_pdf_exitoso_para_orden_validada(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente('María', 'Rodríguez');

        $examen = ItemCatalogo::create([
            'nombre' => 'Glucosa en Ayunas',
            'tipo' => 'examen',
            'precio' => 6.00,
            'codigo_interno' => 'EXM-000100',
        ]);

        $param = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'nombre' => 'Glucosa Sérica',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $param->id,
            'unidad_medida' => 'mg/dL',
            'rango_referencia_texto' => '70.0 - 100.0',
            'tipo_dato' => 'numerico',
        ]);

        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'tecnico_id' => $this->adminUser->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 6.00,
            'estado' => 'validada',
        ]);

        OrdenDetalle::create([
            'orden_id' => $orden->id,
            'item_id' => $examen->id,
            'precio_aplicado' => 6.00,
        ]);

        Resultado::create([
            'orden_id' => $orden->id,
            'estructura_examen_id' => $param->id,
            'valor_resultado' => '92.5',
            'alerta_fuera_rango' => false,
            'validado_por' => $this->adminUser->id,
        ]);

        $response = $this->get("/api/orden/{$orden->id}/reporte-pdf");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline; filename="resultado-orden-', $response->headers->get('Content-Disposition') ?? '');

        // Validar cabecera mágica de PDF
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_descargar_pdf_con_parametro_download_agrega_attachment_header(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente();
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 10.00,
            'estado' => 'validada',
        ]);

        $response = $this->get("/api/orden/{$orden->id}/reporte-pdf?download=1");

        $response->assertStatus(200);
        $this->assertStringContainsString('attachment; filename="resultado-orden-', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_descargar_pdf_con_perfiles_secciones_y_antibiogramas(): void
    {
        Sanctum::actingAs($this->adminUser);

        $paciente = $this->createPaciente('Roberto', 'Fernández');

        // 1. Examen 1: Urocultivo
        $urocultivo = ItemCatalogo::create([
            'nombre' => 'Urocultivo General',
            'tipo' => 'examen',
            'precio' => 15.00,
            'codigo_interno' => 'EXM-000201',
        ]);

        $paramGermen = EstructuraExamen::create([
            'examen_id' => $urocultivo->id,
            'nombre' => 'Germen Aislado',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $paramGermen->id,
            'rango_referencia_texto' => 'Negativo',
            'tipo_dato' => 'texto',
        ]);

        // 2. Examen 2: Hemograma con sección
        $hemograma = ItemCatalogo::create([
            'nombre' => 'Hemograma Completo',
            'tipo' => 'examen',
            'precio' => 12.00,
            'codigo_interno' => 'EXM-000202',
        ]);

        $secFormulaRoja = EstructuraExamen::create([
            'examen_id' => $hemograma->id,
            'nombre' => 'Fórmula Roja',
            'tipo' => 'seccion',
            'orden' => 1,
        ]);

        $paramHb = EstructuraExamen::create([
            'examen_id' => $hemograma->id,
            'parent_id' => $secFormulaRoja->id,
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

        // 3. Perfil que incluye Urocultivo y Hemograma
        $perfil = ItemCatalogo::create([
            'nombre' => 'Perfil Completo Pre-Operatorio',
            'tipo' => 'perfil',
            'precio' => 25.00,
            'codigo_interno' => 'PRF-000050',
        ]);
        $perfil->examenes()->sync([$urocultivo->id, $hemograma->id]);

        // 4. Crear Orden
        $orden = Orden::create([
            'paciente_id' => $paciente->id,
            'tecnico_id' => $this->adminUser->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 25.00,
            'estado' => 'validada',
        ]);

        OrdenDetalle::create([
            'orden_id' => $orden->id,
            'item_id' => $perfil->id,
            'precio_aplicado' => 25.00,
        ]);

        // 5. Registrar Resultados
        $resGermen = Resultado::create([
            'orden_id' => $orden->id,
            'estructura_examen_id' => $paramGermen->id,
            'valor_resultado' => 'Escherichia coli > 100,000 UFC/ml',
            'alerta_fuera_rango' => true,
            'validado_por' => $this->adminUser->id,
        ]);

        // Antibiograma
        $abCipro = Antibiotico::create(['nombre' => 'Ciprofloxacina']);
        $abAmoxi = Antibiotico::create(['nombre' => 'Amoxicilina + Ác. Clavulánico']);

        ResultadoAntibiograma::create([
            'resultado_id' => $resGermen->id,
            'antibiotico_id' => $abCipro->id,
            'sensibilidad' => 'S',
        ]);

        ResultadoAntibiograma::create([
            'resultado_id' => $resGermen->id,
            'antibiotico_id' => $abAmoxi->id,
            'sensibilidad' => 'R',
        ]);

        Resultado::create([
            'orden_id' => $orden->id,
            'estructura_examen_id' => $paramHb->id,
            'valor_resultado' => '13.8',
            'alerta_fuera_rango' => false,
            'validado_por' => $this->adminUser->id,
        ]);

        $response = $this->get("/api/orden/{$orden->id}/reporte-pdf");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $content = $response->getContent();
        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_paciente_solo_puede_descargar_su_propia_orden(): void
    {
        $paciente1 = $this->createPaciente('Paciente', 'Uno');
        $paciente2 = $this->createPaciente('Paciente', 'Dos');

        $orden2 = Orden::create([
            'paciente_id' => $paciente2->id,
            'recepcionista_id' => $this->adminUser->id,
            'total_neto' => 10.00,
            'estado' => 'validada',
        ]);

        // Paciente 1 intenta descargar la orden de Paciente 2
        Sanctum::actingAs($paciente1->user);

        $response = $this->getJson("/api/orden/{$orden2->id}/reporte-pdf");
        $response->assertStatus(404);

        // Paciente 2 sí puede descargar su orden
        Sanctum::actingAs($paciente2->user);
        $responseValida = $this->get("/api/orden/{$orden2->id}/reporte-pdf");
        $responseValida->assertStatus(200);
    }
}
