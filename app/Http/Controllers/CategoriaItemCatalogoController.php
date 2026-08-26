<?php

namespace App\Http\Controllers;

use App\Models\CategoriaItemCatalogo;
use Illuminate\Http\Request;

class CategoriaItemCatalogoController extends Controller
{

    public function index(Request $request)
    {
        try {
            $data = CategoriaItemCatalogo::all()->select(
                'id',
                'nombre',
                'activo',
            );

            return $data;
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Error al obtener los catalogos']);
        }
    }
}
