<?php

namespace App\Http\Controllers;

use App\Http\Resources\Ordenes\ObtenerOrdenResource;
use App\Http\Resources\Ordenes\OrdenDetalleResource;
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

            $ordenes->through(fn ($orden) => (new ObtenerOrdenResource($orden)));

            return response()->json($ordenes, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $orden = DB::transaction(function () use ($request) {

                $totalBruto = (float) ($request->input('total_bruto') ?? $request->input('total') ?? 0);
                $porcentajeDescuento = (float) $request->input('porcentaje_descuento', 0);

                $totalNeto = $request->has('total_neto')
                    ? (float) $request->input('total_neto')
                    : round($totalBruto - (($totalBruto * $porcentajeDescuento) / 100), 2);

                $pagoParcial = $request->boolean('pago_parcial', false);
                $cantidadPagoParcial = $pagoParcial ? (float) $request->input('cantidad_pago_parcial') : null;

                $totalPagado = $request->has('total_pagado')
                    ? (float) $request->input('total_pagado')
                    : ($pagoParcial ? ($cantidadPagoParcial ?? 0) : $totalNeto);

                $data = [
                    'paciente_id' => $request->paciente_id,
                    'recepcionista_id' => $request->recepcionista_id,
                    'total_bruto' => $totalBruto,
                    'porcentaje_descuento' => $porcentajeDescuento,
                    'total_neto' => $totalNeto,
                    'pago_parcial' => $pagoParcial,
                    'cantidad_pago_parcial' => $cantidadPagoParcial,
                    'total_pagado' => $totalPagado,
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
