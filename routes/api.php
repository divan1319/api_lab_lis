<?php

use App\Http\Controllers\CatalogoTreeController;
use App\Http\Controllers\ItemCatalogoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('catalogo')->group(function () {
    // CRUD Comercial
    Route::get('/', [ItemCatalogoController::class, 'index']);
    Route::post('/', [ItemCatalogoController::class, 'store']);
    Route::put('/{item}', [ItemCatalogoController::class, 'update']);
    Route::delete('/{id}', [ItemCatalogoController::class, 'destroy']);

    // Gestión de la Estructura Clínica (Heces, Hemogramas, etc.)
    Route::prefix('{examenId}/estructura')->group(function () {
        Route::get('/', [CatalogoTreeController::class, 'show']);
        Route::post('/', [CatalogoTreeController::class, 'store']);
        Route::put('/{estructuraExamenId}', [CatalogoTreeController::class, 'update']);
    });


    // Eliminar nodo individual
    Route::delete('nodos/{id}', [CatalogoTreeController::class, 'deleteNode']);
});
