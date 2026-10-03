<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEstructuraNodeRequest;
use App\Http\Requests\UpdateEstructuraNodeRequest;
use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Services\CatalogoTreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CatalogoTreeController extends Controller implements HasMiddleware
{
    /**
     * Consultar la estructura solo requiere sesión; modificarla, los permisos 'nodes.*'.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:nodes.create', only: ['store']),
            new Middleware('can:nodes.edit', only: ['update']),
            new Middleware('can:nodes.delete', only: ['deleteNode']),
        ];
    }

    public function __construct(private readonly CatalogoTreeService $catalogoTreeService) {}

    public function show(Request $request, $id)
    {
        try {

            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);

            $estructura = $this->catalogoTreeService->getTree(params: [
                'id' => $id,
                'paginado' => $paginado,
                'perPage' => $perPage,
            ]);

            $data = [
                'estructura' => $estructura,
                'examen' => ItemCatalogo::query()->findOrFail($id)->only('id', 'nombre', 'descripcion', 'precio', 'codigo_interno'),
            ];

            return response()->json($data, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al obtener el árbol del catálogo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function store(StoreEstructuraNodeRequest $request, int|string $examenId): JsonResponse
    {
        try {
            $node = $this->catalogoTreeService->store(
                $request->validated(),
                $examenId
            );

            return response()->json($node, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al guardar el nodo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function update(UpdateEstructuraNodeRequest $request, int|string $examenId, int|string $estructuraExamenId): JsonResponse
    {
        try {
            $data = $request->validated();

            $node = $this->catalogoTreeService->update(
                estructuraExamenId: $estructuraExamenId,
                data: $data
            );

            return response()->json($node, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al actualizar el nodo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    /**
     * Elimina un nodo (la cascada en BD borra el resto).
     */
    public function deleteNode($id)
    {
        try {
            $node = EstructuraExamen::findOrFail($id);
            $node->delete();

            return response()->json('Nodo eliminado', 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al eliminar el nodo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
