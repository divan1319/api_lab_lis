<?php

namespace App\Http\Controllers;

use App\Http\Resources\Ordenes\ObtenerOrdenResource;
use App\Http\Resources\Ordenes\OrdenDetalleResource;
use App\Services\OrdenService;
use Illuminate\Http\Request;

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
            $orden = $this->ordenService->create($request->all());

            return response()->json($orden, 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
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
}
