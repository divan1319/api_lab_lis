<?php

namespace Tests\Feature;

use App\Filament\Resources\Ordens\Pages\CreateOrden;
use App\Filament\Resources\Ordens\Pages\EditOrden;
use App\Filament\Resources\Ordens\Pages\ListOrdens;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use App\Services\OrdenService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrdenPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->roles()->sync([Role::create(['name' => 'Administrador', 'slug' => 'admin', 'is_active' => true])->id]);

        $this->paciente = Paciente::create([
            'user_id' => User::factory()->create()->id,
            'nombres' => 'Ana',
            'apellidos' => 'López',
            'fecha_nacimiento' => '1990-01-01',
            'genero' => 'F',
        ]);

        $this->actingAs($this->admin);
    }

    private function createExamen(string $nombre, float $precio): ItemCatalogo
    {
        return ItemCatalogo::create(['nombre' => $nombre, 'tipo' => 'examen', 'precio' => $precio, 'activo' => true]);
    }

    /**
     * @param  array<int, ItemCatalogo>  $items
     */
    private function createOrdenCon(array $items): Orden
    {
        $totalBruto = collect($items)->sum('precio');

        return app(OrdenService::class)->create([
            'paciente_id' => $this->paciente->id,
            'recepcionista_id' => $this->admin->id,
            'total_bruto' => $totalBruto,
            'items' => collect($items)->map(fn (ItemCatalogo $item): array => ['id' => $item->id])->all(),
        ], $this->admin);
    }

    public function test_crear_orden_sin_abono_queda_pendiente_de_pago(): void
    {
        $glucosa = $this->createExamen('Glucosa', 8.00);
        $hemograma = $this->createExamen('Hemograma', 12.00);

        Livewire::test(CreateOrden::class)
            ->fillForm([
                'paciente_id' => $this->paciente->id,
                'recepcionista_id' => $this->admin->id,
                'items' => [$glucosa->id, $hemograma->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $orden = Orden::sole();
        $this->assertEquals(20.00, $orden->total_neto);
        $this->assertEquals(0, $orden->total_pagado);
    }

    public function test_crear_orden_con_abono_registra_solo_el_abono(): void
    {
        $hemograma = $this->createExamen('Hemograma', 30.00);

        Livewire::test(CreateOrden::class)
            ->fillForm([
                'paciente_id' => $this->paciente->id,
                'recepcionista_id' => $this->admin->id,
                'items' => [$hemograma->id],
                'pago_parcial' => true,
                'cantidad_pago_parcial' => 10,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(10.00, Orden::sole()->total_pagado);
    }

    public function test_editar_orden_muestra_los_analisis_que_tiene(): void
    {
        $glucosa = $this->createExamen('Glucosa', 8.00);
        $hemograma = $this->createExamen('Hemograma', 12.00);
        $orden = $this->createOrdenCon([$glucosa, $hemograma]);

        Livewire::test(EditOrden::class, ['record' => $orden->getRouteKey()])
            ->assertSchemaStateSet([
                'items' => [$glucosa->id, $hemograma->id],
                'total_bruto' => '20.00',
                'total_neto' => '20.00',
            ]);
    }

    public function test_editar_orden_actualiza_los_analisis_y_los_totales(): void
    {
        $glucosa = $this->createExamen('Glucosa', 8.00);
        $hemograma = $this->createExamen('Hemograma', 12.00);
        $orina = $this->createExamen('Orina', 5.00);
        $orden = $this->createOrdenCon([$glucosa, $hemograma]);

        Livewire::test(EditOrden::class, ['record' => $orden->getRouteKey()])
            ->fillForm(['items' => [$glucosa->id, $orina->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([$glucosa->id, $orina->id], $orden->detalles()->pluck('item_id')->all());
        $this->assertEquals(13.00, $orden->fresh()->total_bruto);
        $this->assertEquals(13.00, $orden->fresh()->total_neto);
    }

    public function test_no_se_puede_editar_una_orden_validada(): void
    {
        $orden = $this->createOrdenCon([$this->createExamen('Glucosa', 8.00)]);
        $orden->update(['estado' => 'validada']);

        $this->get("/dashboard/ordens/{$orden->id}/edit")->assertForbidden();
    }

    public function test_entregar_y_cobrar_muestra_el_saldo_y_liquida_la_orden(): void
    {
        $orden = app(OrdenService::class)->create([
            'paciente_id' => $this->paciente->id,
            'recepcionista_id' => $this->admin->id,
            'total_bruto' => 30.00,
            'pago_parcial' => true,
            'cantidad_pago_parcial' => 10.00,
            'items' => [['id' => $this->createExamen('Hemograma', 30.00)->id]],
        ], $this->admin);
        $orden->update(['estado' => 'validada']);

        Livewire::test(ListOrdens::class)
            ->mountAction(TestAction::make('entregarCobro')->table($orden))
            ->assertSee('$20.00')
            ->callMountedAction();

        $orden->refresh();
        $this->assertSame('entregada', $orden->estado);
        $this->assertEquals(30.00, $orden->total_pagado);
    }
}
