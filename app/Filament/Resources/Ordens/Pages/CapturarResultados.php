<?php

namespace App\Filament\Resources\Ordens\Pages;

use App\Filament\Resources\Ordens\OrdenResource;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\User;
use App\Services\OrdenService;
use App\Services\ReporteLaboratorioService;
use App\Services\ResultadoService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * @property Orden $record
 */
class CapturarResultados extends Page
{
    use InteractsWithRecord;

    protected static string $resource = OrdenResource::class;

    protected string $view = 'filament.resources.ordens.pages.capturar-resultados';

    public ?int $selectedExamenId = null;

    /**
     * Los pacientes y quienes no tienen el permiso 'resultados.capture' solo consultan los resultados.
     */
    #[Locked]
    public bool $soloLectura = false;

    /**
     * Finalizar y validar la orden requiere el permiso 'resultados.validate'.
     */
    #[Locked]
    public bool $puedeValidar = false;

    /**
     * @var array<int, mixed>
     */
    public array $resultsForm = [];

    public function mount(int|string $record): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        $this->record = app(OrdenService::class)->find((int) $record, $user);
        $esPaciente = (bool) $user?->hasRole('paciente');
        $this->soloLectura = $esPaciente || Gate::denies('resultados.capture');
        $this->puedeValidar = ! $esPaciente && Gate::allows('resultados.validate');

        abort_if($esPaciente && ! $this->record->tieneResultadosValidados(), 403);
        abort_unless($esPaciente || Orden::personalPuedeVerResultados($user), 403);

        // Auto-seleccionar el primer examen de la orden
        $primerExamen = $this->obtenerPrimerExamen();
        if ($primerExamen) {
            $this->selectExamen($primerExamen['id']);
        }
    }

    public function getTitle(): string
    {
        if ($this->soloLectura) {
            return "Resultados: {$this->record->codigo_orden}";
        }

        return "Resultados Clínicos: {$this->record->codigo_orden}";
    }

    /**
     * Devuelve el listado estructurado de exámenes y perfiles de la orden.
     */
    public function getArbolExamenesProperty(): array
    {
        $arbol = [];

        foreach ($this->record->detalles as $detalle) {
            $item = $detalle->item;
            if (! $item) {
                continue;
            }

            if ($item->tipo === 'perfil') {
                $children = [];
                foreach ($item->examenes as $examen) {
                    $children[] = [
                        'id' => $examen->id,
                        'nombre' => $examen->nombre,
                        'codigo_interno' => $examen->codigo_interno,
                        'tipo' => 'examen',
                        'perfil_nombre' => $item->nombre,
                    ];
                }

                $arbol[] = [
                    'id' => $item->id,
                    'nombre' => $item->nombre,
                    'codigo_interno' => $item->codigo_interno,
                    'tipo' => 'perfil',
                    'children' => $children,
                ];
            } else {
                $arbol[] = [
                    'id' => $item->id,
                    'nombre' => $item->nombre,
                    'codigo_interno' => $item->codigo_interno,
                    'tipo' => 'examen',
                    'perfil_nombre' => null,
                ];
            }
        }

        return $arbol;
    }

    private function obtenerPrimerExamen(): ?array
    {
        foreach ($this->arbolExamenes as $item) {
            if ($item['tipo'] === 'examen') {
                return $item;
            }
            if ($item['tipo'] === 'perfil' && ! empty($item['children'])) {
                return $item['children'][0];
            }
        }

        return null;
    }

    public function selectExamen(int $examenId): void
    {
        $this->selectedExamenId = $examenId;

        /** @var User|null $user */
        $user = auth()->user();
        $estructuraData = app(OrdenService::class)->getEstructuraConResultados(
            $this->record->id,
            $examenId,
            $user
        );

        $initialValues = [];

        $extract = function ($nodes) use (&$extract, &$initialValues): void {
            foreach ($nodes as $node) {
                if ($node->tipo === 'parametro' && $node->resultado) {
                    $val = $node->resultado->valor_resultado;
                    if ($node->parametroConfig?->tipo_dato === 'booleano') {
                        $initialValues[$node->id] = ($val === '1' || $val === 'true');
                    } else {
                        $initialValues[$node->id] = $val;
                    }
                }

                if ($node->children && $node->children->count()) {
                    $extract($node->children);
                }
            }
        };

        $extract($estructuraData['estructura']);
        $this->resultsForm = $initialValues;
    }

    public function getSelectedExamenProperty(): ?ItemCatalogo
    {
        if (! $this->selectedExamenId) {
            return null;
        }

        return ItemCatalogo::find($this->selectedExamenId);
    }

    public function getEstructuraExamenProperty()
    {
        if (! $this->selectedExamenId) {
            return collect();
        }

        /** @var User|null $user */
        $user = auth()->user();
        $data = app(OrdenService::class)->getEstructuraConResultados(
            $this->record->id,
            $this->selectedExamenId,
            $user
        );

        return $data['estructura'];
    }

    public function guardarResultados(): void
    {
        abort_if($this->soloLectura, 403);

        if (! $this->selectedExamenId) {
            return;
        }

        $payload = [];
        foreach ($this->resultsForm as $estructuraId => $val) {
            $strVal = is_bool($val) ? ($val ? '1' : '0') : (string) $val;
            $payload[] = [
                'estructura_examen_id' => (int) $estructuraId,
                'valor_resultado' => $strVal,
                'alerta_fuera_rango' => false,
            ];
        }

        if (empty($payload)) {
            Notification::make()
                ->title('No hay resultados capturados para guardar')
                ->warning()
                ->send();

            return;
        }

        /** @var User|null $user */
        $user = auth()->user();
        app(ResultadoService::class)->guardarResultados($this->record->id, $payload, $user);

        $this->record->refresh();

        Notification::make()
            ->title('Resultados clínicos guardados exitosamente')
            ->success()
            ->send();
    }

    public function finalizarOrden(): void
    {
        abort_unless($this->puedeValidar, 403);

        /** @var User|null $user */
        $user = auth()->user();
        app(OrdenService::class)->finalizar($this->record->id, $user);

        $this->record->refresh();

        Notification::make()
            ->title('Orden finalizada y validada exitosamente')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('descargarPdf')
                ->label('Descargar Reporte PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => OrdenResource::usuarioEsPaciente() || Gate::allows('ordenes.download-report'))
                ->action(function () {
                    try {
                        /** @var User|null $user */
                        $user = auth()->user();
                        $res = app(ReporteLaboratorioService::class)->generarReportePdf($this->record->id, $user);

                        return response()->streamDownload(function () use ($res): void {
                            echo $res['pdf'];
                        }, $res['filename'], [
                            'Content-Type' => 'application/pdf',
                        ]);
                    } catch (\Throwable $th) {
                        Notification::make()
                            ->title('Error al generar PDF: '.$th->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('volver')
                ->label('Volver a Órdenes')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(OrdenResource::getUrl('index')),
        ];
    }
}
