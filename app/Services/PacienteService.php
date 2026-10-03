<?php

namespace App\Services;

use App\Models\Paciente;
use App\Pipelines\Paciente\PacienteStorePayload;
use App\Pipelines\Paciente\PacienteUpdatePayload;
use App\Pipelines\Paciente\Pipes\AssignPacienteRolePipe;
use App\Pipelines\Paciente\Pipes\CreatePacienteProfilePipe;
use App\Pipelines\Paciente\Pipes\CreateUserAccountPipe;
use App\Pipelines\Paciente\Pipes\SyncUserDataPipe;
use App\Pipelines\Paciente\Pipes\UpdatePacienteProfilePipe;
use App\Pipelines\Paciente\Pipes\UpdateUserPasswordPipe;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\DB;

class PacienteService
{
    public function __construct(
        private readonly Pipeline $pipeline
    ) {}

    /**
     * Obtiene los pacientes con filtros de búsqueda y paginación.
     *
     * @param  array{paginado?: bool, perPage?: int, limit?: int, search?: string|null}  $params
     */
    public function get(array $params): LengthAwarePaginator|Collection
    {
        $query = Paciente::query()
            // ->with(['user.roles'])
            ->where('activo', true)
            ->when(! empty($params['search']), function ($q) use ($params) {
                $search = $params['search'];
                $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $q->where(function ($sub) use ($search, $like) {
                    $sub->where('nombres', $like, "%{$search}%")
                        ->orWhere('apellidos', $like, "%{$search}%")
                        ->orWhere('dui', $like, "%{$search}%")
                        ->orWhere('email', $like, "%{$search}%")
                        ->orWhere('telefono', $like, "%{$search}%");
                });
            })
            ->orderBy('id', 'desc');

        if (! empty($params['paginado'])) {
            return $query->paginate($params['perPage'] ?? 10);
        }

        if (isset($params['limit'])) {
            return $query->limit($params['limit'])->get();
        }

        return $query->get();
    }

    /**
     * Registra un nuevo paciente y su usuario asociado usando una cadena de pipes.
     *
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Paciente
    {
        return DB::transaction(function () use ($data) {
            $payload = new PacienteStorePayload($data);

            $result = $this->pipeline
                ->send($payload)
                ->through([
                    CreateUserAccountPipe::class,
                    AssignPacienteRolePipe::class,
                    CreatePacienteProfilePipe::class,
                ])
                ->thenReturn();

            return $result->paciente->load(['user.roles']);
        });
    }

    /**
     * Actualiza la ficha del paciente y sincroniza su usuario asociado usando una cadena de pipes.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Paciente $paciente, array $data): Paciente
    {
        return DB::transaction(function () use ($paciente, $data) {
            $payload = new PacienteUpdatePayload($paciente, $data);

            $result = $this->pipeline
                ->send($payload)
                ->through([
                    UpdatePacienteProfilePipe::class,
                    SyncUserDataPipe::class,
                    UpdateUserPasswordPipe::class,
                ])
                ->thenReturn();

            return $result->paciente->fresh(['user.roles']);
        });
    }

    /**
     * Elimina el paciente y su cuenta de usuario vinculada.
     */
    public function destroy(Paciente $paciente): void
    {
        DB::transaction(function () use ($paciente) {
            $user = $paciente->user;
            $paciente->delete();
            $user?->delete();
        });
    }
}
