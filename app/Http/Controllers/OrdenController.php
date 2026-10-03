<?php

namespace App\Http\Controllers;

use App\Actions\Orden\AsignarTecnicoAction;
use App\Actions\Orden\EditarDetallesOrdenAction;
use App\Actions\Orden\EntregarOrdenAction;
use App\Http\Resources\Ordenes\ObtenerOrdenResource;
use App\Http\Resources\Ordenes\OrdenDetalleResource;
use App\Models\Orden;
use App\Models\User;
use App\Services\OrdenService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrdenController extends Controller implements HasMiddleware
{
    /**
     * Finalizar una orden requiere 'resultados.validate'.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:resultados.validate', only: ['finalizar']),
        ];
    }

    public function __construct(
        private readonly OrdenService $ordenService
    ) {}

    public function index(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 5);
            $search = $request->query('search', '');
            $user = $request->user();

            $ordenes = $this->ordenService->get(
                params: [
                    'perPage' => $perPage,
                    'search' => $search,
                ],
                user: $user
            );

            $ordenes->through(fn ($orden) => (new ObtenerOrdenResource($orden)));

            return response()->json($ordenes, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        if (! $request->user()->hasRole('paciente')) {
            Gate::authorize('ordenes.create');
        }

        try {
            $orden = $this->ordenService->create($request->all(), $request->user());

            return response()->json($orden, 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function update(Request $request, $id)
    {
        $this->autorizarActualizacion($request->all());

        try {
            $user = $request->user();
            $orden = $this->ordenService->update((int) $id, $request->all(), $user);

            return response()->json(new OrdenDetalleResource($orden), 200);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al actualizar la orden',
                'error' => $th->getMessage(),
            ], 400);
        }
    }

    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();
            $orden = $this->ordenService->find((int) $id, $user);

            return response()->json(new OrdenDetalleResource($orden), 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al obtener la orden',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function finalizar(Request $request, $id)
    {
        try {
            $user = $request->user();
            $orden = $this->ordenService->finalizar((int) $id, $user);

            return response()->json([
                'message' => 'Orden finalizada y validada correctamente',
                'orden' => new OrdenDetalleResource($orden),
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al finalizar la orden',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        $this->autorizarEliminacion($request->user(), (int) $id);

        try {
            $user = $request->user();
            $this->ordenService->destroy((int) $id, $user);

            return response()->json([
                'message' => 'Orden eliminada correctamente',
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al eliminar la orden',
                'error' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Exige el permiso de cada cambio que pide el payload: asignar técnico, entregar y cobrar,
     * o editar los detalles. Sin un cambio reconocido se exige 'ordenes.edit'.
     *
     * @param  array<string, mixed>  $data
     */
    private function autorizarActualizacion(array $data): void
    {
        $permisos = array_keys(array_filter([
            'ordenes.assign-technician' => AsignarTecnicoAction::shouldExecute($data),
            'ordenes.deliver' => EntregarOrdenAction::shouldExecute($data),
            'ordenes.edit' => EditarDetallesOrdenAction::shouldExecute($data),
        ]));

        foreach ($permisos ?: ['ordenes.edit'] as $permiso) {
            Gate::authorize($permiso);
        }
    }

    /**
     * El paciente solo cancela sus órdenes pendientes; el personal necesita 'ordenes.delete'.
     */
    private function autorizarEliminacion(User $user, int $ordenId): void
    {
        if (! $user->hasRole('paciente')) {
            Gate::authorize('ordenes.delete');

            return;
        }

        $orden = Orden::query()->forUser($user)->find($ordenId);

        abort_if($orden && ! $orden->puedeCancelarlaElPaciente(), 403, 'Solo puedes cancelar órdenes pendientes.');
    }
}
