<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarResultadosRequest;
use App\Models\Orden;
use App\Models\User;
use App\Services\OrdenService;
use App\Services\ResultadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultadoController extends Controller
{
    public function __construct(
        private readonly OrdenService $ordenService,
        private readonly ResultadoService $resultadoService,
    ) {}

    /**
     * Obtiene la estructura clínica de un examen con los resultados previos para una orden específica.
     */
    public function getEstructura(Request $request, int|string $ordenId, int|string $examenId): JsonResponse
    {
        $this->autorizarLecturaDeResultados($request->user(), (int) $ordenId);

        try {
            $user = $request->user();
            $data = $this->ordenService->getEstructuraConResultados(
                ordenId: (int) $ordenId,
                examenId: (int) $examenId,
                user: $user
            );

            return response()->json($data, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al obtener la estructura con resultados',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    /**
     * Guarda o actualiza los resultados de parámetros para una orden.
     */
    public function store(GuardarResultadosRequest $request, int|string $ordenId): JsonResponse
    {
        try {
            $user = $request->user();
            $guardados = $this->resultadoService->guardarResultados(
                ordenId: (int) $ordenId,
                resultados: $request->validated('resultados'),
                user: $user
            );

            return response()->json([
                'message' => 'Resultados guardados correctamente',
                'resultados' => $guardados,
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al guardar los resultados',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    /**
     * El paciente solo ve los resultados de sus órdenes validadas o entregadas; el personal
     * necesita 'resultados.view' o 'resultados.capture' (capturar implica consultar).
     */
    private function autorizarLecturaDeResultados(User $user, int $ordenId): void
    {
        if ($user->hasRole('paciente')) {
            $orden = Orden::query()->forUser($user)->find($ordenId);

            abort_if($orden && ! $orden->tieneResultadosValidados(), 403, 'Los resultados aún no han sido validados.');

            return;
        }

        abort_unless(
            Orden::personalPuedeVerResultados($user),
            403,
            'No cuentas con los permisos necesarios para realizar esta acción.'
        );
    }
}
