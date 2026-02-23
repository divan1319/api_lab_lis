<?php

namespace App\Http\Controllers;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\ParametroConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogoTreeController extends Controller
{
    public function show($id)
    {
        try {
            $examen = ItemCatalogo::where('tipo', 'examen')->findOrFail($id);

            // Obtenemos los nodos raíz y cargamos recursivamente sus hijos
            $estructura = EstructuraExamen::where('examen_id', $id)
                ->whereNull('parent_id')
                ->with(['children.children.children', 'parametroConfig']) // Hasta 4 niveles de profundidad
                ->orderBy('orden')
                ->get();

            return response()->json([
                'examen' => $examen,
                'arbol' => $estructura
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al obtener el árbol del catálogo',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function storeNode(Request $request, $examenId)
    {
        try {
            $data = $request->validate([
                'id' => 'nullable|exists:estructura_examen,id',
                'parent_id' => 'nullable|exists:estructura_examen,id',
                'nombre' => 'required|string|max:150',
                'tipo' => 'required|in:seccion,parametro',
                'orden' => 'integer',
                'config' => 'nullable|array',
                'config.unidad_medida' => 'nullable|string',
                'config.tipo_dato' => 'required_if:tipo,parametro',
                'config.opciones_seleccion' => 'nullable|array',
                'config.formula' => 'nullable|string'
            ]);

            $node = DB::transaction(function () use ($data, $examenId) {
                $node = EstructuraExamen::updateOrCreate(
                    ['id' => $data['id'] ?? null],
                    [
                        'examen_id' => $examenId,
                        'parent_id' => $data['parent_id'] ?? null,
                        'nombre' => $data['nombre'],
                        'tipo' => $data['tipo'],
                        'orden' => $data['orden'] ?? 0
                    ]
                );

                // Si es parámetro, guardamos su configuración técnica
                if ($data['tipo'] === 'parametro' && isset($data['config'])) {
                    ParametroConfig::updateOrCreate(
                        ['estructura_id' => $node->id],
                        $data['config']
                    );
                }

                return $node->load('config');
            });
            return response()->json($node, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Error al guardar el nodo',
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
