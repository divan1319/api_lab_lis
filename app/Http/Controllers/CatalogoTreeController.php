<?php

namespace App\Http\Controllers;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\ParametroConfig;
use App\Services\CatalogoTreeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogoTreeController extends Controller
{

    public function __construct(private readonly CatalogoTreeService $catalogoTreeService){}
    
    public function show(Request $request, $id)
    {
        try {

            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);

            $estructura = $this->catalogoTreeService->getTree(params:[
                'id' => $id,
                'paginado' => $paginado,
                'perPage' => $perPage
            ]);

            return response()->json($estructura, 200);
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
                'parent_id' => 'nullable|exists:estructura_examen,id',
                'nombre' => 'required|string|max:150',
                'tipo' => 'required|in:seccion,parametro',
                'orden' => 'integer',
                'config' => 'nullable|array',
                'config.unidad_medida' => 'nullable|string',
                'config.tipo_dato' => 'nullable|string',
                'config.opciones_seleccion' => 'nullable|array',
                'config.formula' => 'nullable|string',
                'config.decimales' => 'nullable|integer',
                'config.rango_referencia_texto' => 'nullable|string',
            ]);

            $node = DB::transaction(function () use ($data, $examenId) {
                $node = EstructuraExamen::query()->create(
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
                    ParametroConfig::query()->create(
                        [
                            'estructura_examen_id' => $node->id,
                            'unidad_medida' => $data['config']['unidad_medida'] ?? null,
                            'tipo_dato' => $data['config']['tipo_dato'],
                            'opciones_seleccion' => $data['config']['opciones_seleccion'] ?? null,
                            'formula' => $data['config']['formula'] ?? null,
                            'decimales' => $data['config']['decimales'] ?? 2,
                            'rango_referencia_texto' => $data['config']['rango_referencia_texto'] ?? null,
                        ]
                    );
                }

                return $node->load('parametroConfig');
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
