<?php

namespace App\Services;

use App\Models\Paciente;
use Illuminate\Pagination\LengthAwarePaginator;

class PacienteService{

    public function __construct() {}


    /**
     * Obtiene los pacientes
     * @param array $params
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection
     */
    public function get(array $params){
        $pacientes = Paciente::query()
        ->where('activo', true)
        ->orderBy('id', 'desc');

        if($params['paginado']){
            return $pacientes->paginate($params['perPage']);
        }

        return $pacientes->get();
    }
}