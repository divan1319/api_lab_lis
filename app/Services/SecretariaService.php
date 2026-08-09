<?php

namespace App\Services;

use App\Models\User;

class SecretariaService{

    public function __construct()
    {
    }

    public function get(array $params){
        $secretaria = User::query()
            ->whereHas('roles', function($query){
                $query->where('slug', 'secretaria');
            })
            ->orderBy('id', 'desc')
            ->limit($params['limit'] ?? 5);

        if($params['paginado']){
            return $secretaria->paginate($params['perPage']);
        }

        return $secretaria->get();
    }
        
}