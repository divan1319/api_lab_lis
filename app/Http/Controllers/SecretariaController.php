<?php

namespace App\Http\Controllers;

use App\Http\Resources\Secretarias\ObtenerSecretariaBusquedaResource;
use App\Services\SecretariaService;
use Illuminate\Http\Request;

class SecretariaController extends Controller
{
    public function __construct(
        private readonly SecretariaService $secretariaService
    ){}

    public function index(Request $request){
        try {
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);
            $tipo = $request->query('tipo', null);

            $secretaria = $this->secretariaService->get([
                'paginado' => $paginado,
                'perPage' => $perPage
            ]);

            if($paginado){
                return response()->json($secretaria,200);
            }

            if(!$paginado && $tipo === 'search'){
                return response()->json(ObtenerSecretariaBusquedaResource::collection($secretaria),200);
            }

            return response()->json($secretaria, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
