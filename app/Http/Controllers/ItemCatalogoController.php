<?php

namespace App\Http\Controllers;

use App\Models\ItemCatalogo;
use App\Services\ItemCatalogoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemCatalogoController extends Controller
{
    public function __construct(private readonly ItemCatalogoService $itemCatalogoService)
    {
        
    }
    public function index(Request $request)
    {
        try {
            $tipo = $request->query('tipo');
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);

            $items = $this->itemCatalogoService->get([
                'tipo' => $tipo,
                'paginado' => $paginado,
                'perPage' => $perPage
            ]);


            return response()->json($items, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'nombre' => 'required|string|max:150',
                'descripcion' => 'nullable|string',
                'tipo' => 'required|in:perfil,examen',
                'precio' => 'required|numeric|min:0',
                'codigo_interno' => 'nullable|string|unique:items_catalogo,codigo_interno'
            ]);

            return DB::transaction(function () use ($data, $request) {
                $item = ItemCatalogo::create($data);

                // Si es perfil, vinculamos exámenes iniciales si existen
                if ($data['tipo'] === 'perfil' && $request->has('examenes_ids')) {
                    $item->examenes()->sync($request->examenes_ids);
                }

                return response()->json($item, 201);
            });
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al crear el item del catálogo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $item = ItemCatalogo::findOrFail($id);

            $data = $request->validate([
                'nombre' => 'string|max:150',
                'precio' => 'numeric|min:0',
                'activo' => 'boolean',
                'examenes_ids' => 'array'
            ]);

            $item->update($data);

            if ($item->tipo === 'perfil' && isset($data['examenes_ids'])) {
                $item->examenes()->sync($data['examenes_ids']);
            }

            return response()->json($item, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al actualizar el item del catálogo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $item = ItemCatalogo::findOrFail($id);
            $item->delete();
            return response()->json('Item del catálogo eliminado exitosamente', 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al eliminar el item del catálogo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
