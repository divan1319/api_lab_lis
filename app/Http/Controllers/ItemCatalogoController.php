<?php

namespace App\Http\Controllers;

use App\Factories\ItemCatalogoFactory;
use App\Models\ItemCatalogo;
use App\Services\ItemCatalogoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ItemCatalogoController extends Controller
{
    public function __construct(private readonly ItemCatalogoService $itemCatalogoService) {}

    public function index(Request $request)
    {
        try {
            $tipo = $request->query('tipo', null);
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);
            $llave = $request->query('key', null);
            $ids = $request->query('ids', null);
            $maintenance = $request->boolean('maintenance', false);
            $search = $request->query('search', null);

            $strategy = ItemCatalogoFactory::make(key: $llave);

            $items = $strategy->apply(data: [
                'tipo' => $tipo,
                'paginado' => $paginado,
                'perPage' => $perPage,
                'ids' => $ids,
                'maintenance' => $maintenance,
                'search' => $search,
            ]);

            return response()->json($items, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        $this->autorizarPorTipo('create', $request->input('tipo'));

        try {
            $data = $request->validate([
                'categoria_item_catalogo_id' => 'nullable|exists:categoria_item_catalogo,id',
                'nombre' => 'required|string|max:150',
                'descripcion' => 'nullable|string',
                'tipo' => 'required|in:perfil,examen',
                'precio' => 'required|numeric|min:0',
                'examenes_ids' => 'nullable|array',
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
        $this->autorizarPorTipo('edit', $item->tipo);

        try {
            $request->validate([
                'nombre' => 'string|max:150',
                'descripcion' => 'nullable|string',
                'precio' => 'numeric|min:0',
                'activo' => 'boolean',
                'examenes_ids' => 'nullable|array',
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
        $this->autorizarPorTipo('delete', ItemCatalogo::query()->whereKey($id)->value('tipo'));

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

    /**
     * Los exámenes usan los permisos 'exams.*' y los perfiles 'profiles.*', igual que en el panel.
     */
    private function autorizarPorTipo(string $verbo, ?string $tipo): void
    {
        $prefijo = $tipo === 'perfil' ? 'profiles' : 'exams';

        Gate::authorize("{$prefijo}.{$verbo}");
    }
}
