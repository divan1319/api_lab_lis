<?php

namespace App\Http\Controllers;

use App\Factories\ItemCatalogoFactory;
use App\Models\ItemCatalogo;
use App\Services\ItemCatalogoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ItemCatalogoController extends Controller
{
    public function __construct(private readonly ItemCatalogoService $itemCatalogoService)
    {
        
    }
    public function index(Request $request)
    {
        try {
            $tipo = $request->query('tipo',null);
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);
            $llave = $request->query('key',null);
            $ids = $request->query('ids',null);
            $maintenance = $request->boolean('maintenance', false);

            $strategy = ItemCatalogoFactory::make(key: $llave);

            $items = $strategy->apply(data:[
                'tipo' => $tipo,
                'paginado' => $paginado,
                'perPage' => $perPage,
                'ids' => $ids,
                'maintenance' => $maintenance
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
                'codigo_interno' => 'nullable|string|unique:items_catalogo,codigo_interno',
                'examenes_ids' => 'nullable|array'
            ]);

            $item = $this->itemCatalogoService->store($data);
            return response()->json($item, 201);

        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al crear el item del catálogo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, ItemCatalogo $item)
    {
        try {
            $request->validate([
                'nombre' => 'string|max:150',
                'descripcion' => 'nullable|string',
                'precio' => 'numeric|min:0',
                'activo' => 'boolean',
                'codigo_interno' => ['nullable', 'string', Rule::unique('items_catalogo', 'codigo_interno')->ignore($item->id)], //para que no valide el mismo registro
                'examenes_ids' => 'nullable|array'
            ]);

            $data = $request->all();
            

            $item = $this->itemCatalogoService->update(item: $item, data: $data);

            return response()->json($item, 200);
        } catch (\Throwable $th) {
            Log::error('error al actualizar', [$th]);
            return response()->json([
                'message' => 'Error al actualizar el item del catálogo',
                'error' => $th,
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
