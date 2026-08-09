<?php

namespace App\Http\Controllers;

use App\Factories\PacienteFactory;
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
            $key = $request->query('key', null);

            $strategy = PacienteFactory::make(key:$key);

            $pacientes = $strategy->apply([
                'paginado' => $paginado,
                'perPage' => $perPage,
            ]);

            return response()->json($pacientes, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
