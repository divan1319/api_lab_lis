<?php

namespace App\Http\Controllers;

use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Services\OrdenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

            return response()->json($ordenes, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $orden = DB::transaction(function () use ($request) {

                $data = [
                    'paciente_id' => $request->paciente_id,
                    'recepcionista_id' => $request->recepcionista_id,
                    'codigo_orden' => 'ORD-'.strtoupper(bin2hex(random_bytes(8))),
                    'total_neto' => $request->total,
                ];
                $ordenCreated = Orden::create($data);

                // Pre-cargamos todos los items en una sola consulta para evitar el problema N+1
                $itemIds = collect($request->items)->pluck('id');
                $itemsCatalogo = ItemCatalogo::whereIn('id', $itemIds)->get()->keyBy('id');

                $detalles = [];

                foreach ($request->items as $item) {
                    $itemCatalogo = $itemsCatalogo->get($item['id']);

                    // valida que el item exista, si no puede fallar silenciosamente
                    if (! $itemCatalogo) {
                        throw new \Exception("Item de catálogo no encontrado: {$item['id']}");
                    }

                    $detalles[] = [
                        'orden_id' => $ordenCreated->id,
                        'item_id' => $itemCatalogo->id,
                        'precio_aplicado' => $itemCatalogo->precio,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Una sola inserción masiva
                OrdenDetalle::insert($detalles);

                return $ordenCreated;
            });

            return response()->json($orden, 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
