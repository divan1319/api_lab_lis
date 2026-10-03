<?php

namespace App\Http\Controllers;

use App\Http\Resources\Ordenes\ObtenerOrdenResource;
use App\Http\Resources\Ordenes\OrdenDetalleResource;
use App\Services\OrdenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrdenController extends Controller
{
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
        try {
            $orden = $this->ordenService->create($request->all(), $request->user());

            return response()->json($orden, 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function update(Request $request, $id)
    {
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
        Gate::authorize('resultados.validate');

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
}
