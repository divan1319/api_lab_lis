<?php

namespace App\Services;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\Resultado;
use App\Models\User;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ReporteLaboratorioService
{
    /**
     * Genera el contenido binario del PDF y el nombre de archivo para una orden validada.
     *
     * @return array{pdf: string, filename: string, orden: Orden}
     *
     * @throws ValidationException
     */
    public function generarReportePdf(int|string $ordenId, ?User $user = null): array
    {
        $orden = Orden::query()
            ->forUser($user)
            ->with([
                'paciente',
                'tecnico',
                'recepcionista',
                'detalles.item.examenes',
            ])
            ->findOrFail($ordenId);

        // Solo órdenes validadas o entregadas pueden emitir reporte oficial
        // (a menos que un admin/técnico solicite vista previa)
        $esAdminOTecnico = $user && $user->hasRole('admin', 'tecnico');
        if (! in_array($orden->estado, ['validada', 'entregada'], true) && ! $esAdminOTecnico) {
            throw ValidationException::withMessages([
                'orden' => 'Los resultados aún no han sido validados por el personal facultativo.',
            ]);
        }

        $datos = $this->obtenerDatosReporte($orden);

        $html = view('pdf.resultado-laboratorio', $datos)->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Helvetica');
        $options->set('isPhpEnabled', true); // Permite numeración de páginas mediante script embedded

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        $pdfContent = $dompdf->output() ?? '';
        $filename = "resultado-orden-{$orden->codigo_orden}.pdf";

        return [
            'pdf' => $pdfContent,
            'filename' => $filename,
            'orden' => $orden,
        ];
    }

    /**
     * Construye y estructura todos los datos clínicos del reporte para la plantilla.
     *
     * @return array<string, mixed>
     */
    public function obtenerDatosReporte(Orden $orden): array
    {
        // 1. Obtener todos los resultados de la orden con sus antibiogramas
        $resultados = Resultado::where('orden_id', $orden->id)
            ->with(['validadoPor', 'resultadosAntibiograma.antibiotico'])
            ->get()
            ->keyBy('estructura_examen_id');

        // 2. Extraer los ítems y exámenes organizados
        $itemsReporte = [];

        foreach ($orden->detalles as $detalle) {
            $item = $detalle->item;
            if (! $item) {
                continue;
            }

            if ($item->tipo === 'perfil') {
                $examenesPerfil = [];
                foreach ($item->examenes as $examen) {
                    $examenesPerfil[] = $this->estructurarExamen($examen, $resultados);
                }

                $itemsReporte[] = [
                    'tipo' => 'perfil',
                    'nombre' => $item->nombre,
                    'codigo' => $item->codigo_interno,
                    'descripcion' => $item->descripcion,
                    'examenes' => $examenesPerfil,
                ];
            } else {
                $itemsReporte[] = [
                    'tipo' => 'examen',
                    'nombre' => $item->nombre,
                    'codigo' => $item->codigo_interno,
                    'descripcion' => $item->descripcion,
                    'examen' => $this->estructurarExamen($item, $resultados),
                ];
            }
        }

        // 3. Formatear edad del paciente
        $edad = 'N/D';
        if ($orden->paciente && $orden->paciente->fecha_nacimiento) {
            $fechaNac = Carbon::parse($orden->paciente->fecha_nacimiento);
            $edadAnios = $fechaNac->age;
            if ($edadAnios === 0) {
                $meses = (int) $fechaNac->diffInMonths(now());
                $edad = "{$meses} ".($meses === 1 ? 'mes' : 'meses');
            } else {
                $edad = "{$edadAnios} ".($edadAnios === 1 ? 'año' : 'años');
            }
        }

        // 4. Técnico que validó
        $tecnicoValidador = $orden->tecnico?->name;
        if (! $tecnicoValidador && $resultados->isNotEmpty()) {
            $primerValidador = $resultados->first(fn ($r) => $r->validadoPor !== null);
            $tecnicoValidador = $primerValidador?->validadoPor?->name;
        }

        return [
            'laboratorio' => [
                'nombre' => config('app.lab_name', 'LABORATORIO CLÍNICO Y BACTERIOLÓGICO'),
                'subtitulo' => 'Análisis Clínicos Automatizados y Microbiología Especializada',
                'direccion' => config('app.lab_address', 'Av. Roosevelt y 49 Av. Sur, Edificio Médico, San Salvador'),
                'telefono' => config('app.lab_phone', '(503) 2222-0000 / (503) 7890-1234'),
                'email' => config('app.lab_email', 'resultados@laboratoriolab.com'),
                'registro_sanitario' => config('app.lab_registry', 'Reg. CSSP / JVPM No. 1420-LAB'),
            ],
            'orden' => [
                'id' => $orden->id,
                'codigo_orden' => $orden->codigo_orden,
                'estado' => $orden->estado,
                'estado_formateado' => strtoupper($orden->estado),
                'es_borrador' => ! in_array($orden->estado, ['validada', 'entregada'], true),
                'fecha_ingreso' => $orden->created_at ? $orden->created_at->format('d/m/Y h:i A') : 'N/D',
                'fecha_validacion' => in_array($orden->estado, ['validada', 'entregada'], true)
                    ? ($orden->updated_at ? $orden->updated_at->format('d/m/Y h:i A') : now()->format('d/m/Y h:i A'))
                    : 'Pendiente de Validación',
                'tecnico_nombre' => $tecnicoValidador ?? 'Lic. en Laboratorio Clínico',
                'recepcionista_nombre' => $orden->recepcionista?->name ?? 'Recepción Central',
            ],
            'paciente' => [
                'id' => $orden->paciente?->id,
                'nombre_completo' => $orden->paciente ? trim("{$orden->paciente->nombres} {$orden->paciente->apellidos}") : 'Paciente General',
                'dui' => $orden->paciente?->dui ?? 'N/D',
                'genero' => match ($orden->paciente?->genero) {
                    'M' => 'Masculino',
                    'F' => 'Femenino',
                    default => $orden->paciente?->genero ?? 'N/D',
                },
                'fecha_nacimiento' => $orden->paciente?->fecha_nacimiento ? Carbon::parse($orden->paciente->fecha_nacimiento)->format('d/m/Y') : 'N/D',
                'edad' => $edad,
                'telefono' => $orden->paciente?->telefono ?? 'N/D',
                'email' => $orden->paciente?->email ?? 'N/D',
                'direccion' => $orden->paciente?->direccion ?? 'N/D',
            ],
            'items' => $itemsReporte,
            'fecha_impresion' => now()->format('d/m/Y h:i:s A'),
        ];
    }

    /**
     * Estructura un examen clínico con todas sus secciones, parámetros y antibiogramas.
     *
     * @param  Collection<int, Resultado>  $resultados
     * @return array<string, mixed>
     */
    private function estructurarExamen(ItemCatalogo $examen, Collection $resultados): array
    {
        $loadChildren = function ($query) use (&$loadChildren) {
            $query->with([
                'parametroConfig',
                'children' => $loadChildren,
            ])->orderBy('orden');
        };

        $nodosRaiz = EstructuraExamen::query()
            ->where('examen_id', $examen->id)
            ->whereNull('parent_id')
            ->with(['parametroConfig', 'children' => $loadChildren])
            ->orderBy('orden')
            ->get();

        $estructuraPlana = [];
        $this->aplanarEstructura($nodosRaiz, $resultados, $estructuraPlana);

        return [
            'id' => $examen->id,
            'nombre' => $examen->nombre,
            'codigo_interno' => $examen->codigo_interno,
            'descripcion' => $examen->descripcion,
            'elementos' => $estructuraPlana,
        ];
    }

    /**
     * Aplana y formatea recursivamente los nodos de la estructura clínica para renderizado en tabla.
     *
     * @param  Collection<int, EstructuraExamen>  $nodos
     * @param  Collection<int, Resultado>  $resultados
     * @param  array<int, array<string, mixed>>  $salida
     */
    private function aplanarEstructura(Collection $nodos, Collection $resultados, array &$salida, int $nivel = 0): void
    {
        foreach ($nodos as $nodo) {
            if ($nodo->tipo === 'seccion') {
                $salida[] = [
                    'tipo' => 'seccion',
                    'nombre' => $nodo->nombre,
                    'nivel' => $nivel,
                ];

                if ($nodo->children && $nodo->children->isNotEmpty()) {
                    $this->aplanarEstructura($nodo->children, $resultados, $salida, $nivel + 1);
                }
            } else {
                $resultado = $resultados->get($nodo->id);
                $config = $nodo->parametroConfig;

                $antibiogramas = [];
                if ($resultado && $resultado->resultadosAntibiograma && $resultado->resultadosAntibiograma->isNotEmpty()) {
                    foreach ($resultado->resultadosAntibiograma as $ab) {
                        $antibiogramas[] = [
                            'antibiotico' => $ab->antibiotico?->nombre ?? 'Antibiótico',
                            'sensibilidad' => $ab->sensibilidad,
                            'sensibilidad_texto' => match ($ab->sensibilidad) {
                                'S' => 'Sensible',
                                'I' => 'Intermedio',
                                'R' => 'Resistente',
                                default => $ab->sensibilidad,
                            },
                        ];
                    }
                }

                $salida[] = [
                    'tipo' => 'parametro',
                    'id' => $nodo->id,
                    'nombre' => $nodo->nombre,
                    'nivel' => $nivel,
                    'valor' => $resultado?->valor_resultado !== null ? (string) $resultado->valor_resultado : null,
                    'alerta_fuera_rango' => (bool) ($resultado?->alerta_fuera_rango ?? false),
                    'unidad_medida' => $config?->unidad_medida,
                    'rango_referencia' => $config?->rango_referencia_texto,
                    'tipo_dato' => $config?->tipo_dato ?? 'numerico',
                    'antibiogramas' => $antibiogramas,
                ];

                if ($nodo->children && $nodo->children->isNotEmpty()) {
                    $this->aplanarEstructura($nodo->children, $resultados, $salida, $nivel + 1);
                }
            }
        }
    }
}
