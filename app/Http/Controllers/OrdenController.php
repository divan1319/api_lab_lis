<?php

namespace App\Http\Controllers;

use App\Models\ItemCatalogo;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrdenController extends Controller
{
    public function __construct(){}

    public function store(Request $request){
        try {
            $orden = DB::transaction(function() use ($request){
                
            $data = [
                'paciente_id' => $request->paciente_id,
                'recepcionista_id' => $request->recepcionista_id,
                'codigo_orden' => 'ORD-'.strtoupper(bin2hex(random_bytes(8))),
                'total_neto' => $request->total,
            ];
            $ordenCreated = Orden::create($data);

            foreach ($request->items as $item) {
                $item_catalogo = ItemCatalogo::find($item['id']);
                OrdenDetalle::create([
                    'orden_id' => $ordenCreated->id,
                    'item_id' => $item_catalogo->id,
                    'precio_aplicado' => $item_catalogo->precio,
                ]);
                
            }

            return $ordenCreated;
            
            });

            
            return response()->json($orden, 200);
        } catch (\Throwable $th) {
            return  response()->json($th->getMessage(), 500);
        }
    }
}
