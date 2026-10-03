<?php

namespace App\Http\Controllers;

use App\Services\ReporteLaboratorioService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReporteController extends Controller
{
    public function __construct(
        private readonly ReporteLaboratorioService $reporteLaboratorioService
    ) {}

    /**
     * Genera y descarga o visualiza en línea el comprobante/reporte de resultados en formato PDF.
     */
    public function descargarPdf(Request $request, int|string $ordenId): Response|JsonResponse
    {
        // El paciente descarga sus reportes validados (lo controla el servicio); el personal necesita el permiso.
        if (! $request->user()->hasRole('paciente')) {
            Gate::authorize('ordenes.download-report');
        }

        try {
            $user = $request->user();
            $resultado = $this->reporteLaboratorioService->generarReportePdf($ordenId, $user);

            $esDescarga = $request->boolean('download', false);
            $disposition = $esDescarga ? 'attachment' : 'inline';

            return response($resultado['pdf'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "{$disposition}; filename=\"{$resultado['filename']}\"",
                'Content-Length' => strlen($resultado['pdf']),
                'Cache-Control' => 'private, max-age=0, must-revalidate',
                'Pragma' => 'public',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (ModelNotFoundException) {
            return response()->json([
                'message' => 'Orden de laboratorio no encontrada o sin autorización para acceder a ella.',
            ], 404);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al generar el reporte en PDF',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
