<?php

use App\Http\Controllers\Accesos\MenuController;
use App\Http\Controllers\Accesos\PermissionController;
use App\Http\Controllers\Accesos\RoleController;
use App\Http\Controllers\Accesos\UserRoleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoTreeController;
use App\Http\Controllers\CategoriaItemCatalogoController;
use App\Http\Controllers\ItemCatalogoController;
use App\Http\Controllers\OrdenController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResultadoController;
use App\Http\Controllers\SecretariaController;
use App\Http\Controllers\TecnicoController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [ProfileController::class, 'update']);
});

Route::middleware('auth:sanctum')->prefix('catalogo')->group(function () {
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

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('pacientes', PacienteController::class);
    Route::apiResource('secretarias', SecretariaController::class);
    Route::apiResource('tecnicos', TecnicoController::class);
    Route::apiResource('orden', OrdenController::class);
    Route::apiResource('categoria-item-catalogo', CategoriaItemCatalogoController::class);
    Route::get('orden/{orden}/reporte-pdf', [ReporteController::class, 'descargarPdf']);
    Route::post('orden/{orden}/finalizar', [OrdenController::class, 'finalizar']);
    Route::get('orden/{orden}/examenes/{examen}/resultados', [ResultadoController::class, 'getEstructura']);
    Route::post('orden/{orden}/resultados', [ResultadoController::class, 'store']);
    Route::prefix('accesos')->group(function () {
        Route::apiResource('roles', RoleController::class);
        Route::apiResource('permisos', PermissionController::class);
        Route::apiResource('menus', MenuController::class);
        Route::get('usuarios', [UserRoleController::class, 'index']);
        Route::put('usuarios/{user}/roles', [UserRoleController::class, 'update']);
    });
});
