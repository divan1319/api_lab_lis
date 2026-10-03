<?php

namespace App\Http\Controllers;

use App\Factories\PacienteFactory;
use App\Http\Requests\StorePacienteRequest;
use App\Http\Requests\UpdatePacienteRequest;
use App\Http\Resources\Pacientes\PacienteResource;
use App\Models\Paciente;
use App\Services\PacienteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PacienteController extends Controller implements HasMiddleware
{
    /**
     * Cada acción requiere el permiso 'pacientes.*' correspondiente.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:pacientes.view', only: ['index', 'show']),
            new Middleware('can:pacientes.create', only: ['store']),
            new Middleware('can:pacientes.edit', only: ['update']),
            new Middleware('can:pacientes.delete', only: ['destroy']),
        ];
    }

    public function __construct(
        private readonly PacienteService $pacienteService
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $paginado = $request->boolean('paginado', false);
            $perPage = $request->query('per_page', 10);
            $key = $request->query('key', null);
            $search = $request->query('search', null);

            $strategy = PacienteFactory::make(key: $key);

            $pacientes = $strategy->apply([
                'paginado' => $paginado,
                'perPage' => $perPage,
                'search' => $search,
            ]);

            return response()->json($pacientes, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function store(StorePacienteRequest $request): JsonResponse
    {
        try {
            $paciente = $this->pacienteService->store($request->validated());

            return response()->json(new PacienteResource($paciente), 201);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function show(Paciente $paciente): JsonResponse
    {
        try {
            return response()->json(new PacienteResource($paciente->load(['user.roles'])), 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function update(UpdatePacienteRequest $request, Paciente $paciente): JsonResponse
    {
        try {
            $updated = $this->pacienteService->update($paciente, $request->validated());

            return response()->json(new PacienteResource($updated), 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function destroy(Paciente $paciente): JsonResponse
    {
        try {
            $this->pacienteService->destroy($paciente);

            return response()->json(null, 204);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
