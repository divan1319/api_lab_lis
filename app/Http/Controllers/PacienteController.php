<?php

namespace App\Http\Controllers;

use App\Http\Resources\Pacientes\ObtenerPacienteBusquedaResource;
use App\Services\PacienteService;
use Illuminate\Http\Request;

class PacienteController extends Controller
{
    public function __construct(
        private readonly PacienteService $pacienteService
    )
    {
    }

    public function index(Request $request){
        try {
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);
            $tipo = $request->query('tipo', null);

            $pacientes = $this->pacienteService->get([
                'paginado' => $paginado,
                'perPage' => $perPage,
            ]);

            if($paginado){
                return response()->json($pacientes,200);
            }

            if(!$paginado && $tipo === 'search'){
                return response()->json(ObtenerPacienteBusquedaResource::collection($pacientes),200);
            }

            return response()->json($pacientes, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
