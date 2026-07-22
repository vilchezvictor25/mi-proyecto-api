<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarreraController;
use App\Http\Controllers\CarpetaController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\EncargadoController;
use App\Http\Controllers\EstudianteController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\SupervisorController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::apiResource('carreras', CarreraController::class);
    Route::apiResource('estudiantes', EstudianteController::class);
    Route::apiResource('supervisores', SupervisorController::class);
    Route::apiResource('carpetas', CarpetaController::class);
    Route::apiResource('modulos', ModuloController::class);
    Route::apiResource('empresas', EmpresaController::class);
    Route::apiResource('documentos', DocumentoController::class);
    Route::apiResource('encargados', EncargadoController::class);
});
