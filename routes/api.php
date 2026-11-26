<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarreraController;
use App\Http\Controllers\CarpetaController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\DocumentoEstudianteController;
use App\Http\Controllers\EfsrtController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\EncargadoController;
use App\Http\Controllers\EstudianteController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\AccesosController;
use App\Http\Controllers\SupervisorController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // --- NUEVO SISTEMA EFSRT MODULAR ---
    // 1. Línea de Tiempo del Estudiante y Estructura
    Route::get('/efsrt/linea-tiempo', [EfsrtController::class, 'getLineaTiempo']);
    Route::get('/efsrt/linea-tiempo/{estudiante_id}', [EfsrtController::class, 'getLineaTiempo']);
    Route::get('/efsrt/estructura', [EfsrtController::class, 'getEstructuraAcademica']);
    Route::get('/efsrt/empresas', [EfsrtController::class, 'listarEmpresas']);

    // 2. Apertura y Entregas (Estudiante)
    Route::post('/efsrt/carpetas/solicitar', [EfsrtController::class, 'solicitarAperturaCarpeta']);
    Route::post('/efsrt/carpetas/{id}/requisitos/{id_requisito}/subir', [EfsrtController::class, 'subirEntrega']);

    // 3. Gestión y Evaluación (Docente Supervisor & Responsable EFSRT)
    Route::middleware('role:admin,supervisor,responsable_efsrt')->group(function () {
        Route::put('/efsrt/empresas/{id}/convenio', [EfsrtController::class, 'actualizarConvenioEmpresa']);
        Route::get('/efsrt/programas', [EfsrtController::class, 'listarProgramas']);
        Route::get('/efsrt/programas/{id}', [EfsrtController::class, 'obtenerPrograma']);
        Route::post('/efsrt/programas', [EfsrtController::class, 'crearPrograma']);
        Route::put('/efsrt/programas/{id}', [EfsrtController::class, 'actualizarPrograma']);
        Route::post('/efsrt/programas/{id}/modulos', [EfsrtController::class, 'agregarModuloPrograma']);
        Route::put('/efsrt/modulos-formativos/{id}', [EfsrtController::class, 'actualizarModuloFormativo']);
        Route::post('/efsrt/modulos/{id}/lineas', [EfsrtController::class, 'agregarLineaPractica']);
        Route::put('/efsrt/lineas/{id}', [EfsrtController::class, 'actualizarLineaPractica']);
        Route::delete('/efsrt/lineas/{id}', [EfsrtController::class, 'eliminarLineaPractica']);
        Route::get('/efsrt/asignaciones', [EfsrtController::class, 'listarAsignaciones']);
        Route::post('/efsrt/asignaciones', [EfsrtController::class, 'asignarSupervisor']);
        Route::post('/efsrt/entregas/{id}/evaluar', [EfsrtController::class, 'evaluarEntrega']);
        Route::post('/efsrt/carpetas/{id}/cerrar', [EfsrtController::class, 'cerrarCarpeta']);
        Route::post('/efsrt/carpetas/{id}/supervision', [EfsrtController::class, 'registrarSupervision']);
        Route::put('/efsrt/carpetas/{id}/datos-practicas', [EfsrtController::class, 'actualizarDatosPracticas']);
        Route::put('/efsrt/carpetas/{id}/empresa', [EfsrtController::class, 'asignarEmpresaACarpeta']);
        Route::get('/efsrt/carpetas-gestion', [EfsrtController::class, 'listarCarpetasGestion']);
        Route::get('/efsrt/avisos', [EfsrtController::class, 'avisos']);
        Route::get('/efsrt/estadisticas', [EfsrtController::class, 'estadisticas']);
    });

    Route::get('/documentos-estudiante/mis-documentos', [DocumentoEstudianteController::class, 'getMisDocumentos']);
    Route::post('/documentos-estudiante/upload', [DocumentoEstudianteController::class, 'uploadDocumento']);
    Route::post('/documentos-estudiante/{id}/eliminar', [DocumentoEstudianteController::class, 'deleteDocumento']);

    Route::apiResource('carreras', CarreraController::class)->only(['index', 'show']);
    Route::apiResource('estudiantes', EstudianteController::class)->only(['index', 'show']);
    Route::apiResource('supervisores', SupervisorController::class)->only(['index', 'show']);
    Route::apiResource('carpetas', CarpetaController::class)->only(['index', 'show']);
    Route::apiResource('modulos', ModuloController::class)->only(['index', 'show']);
    Route::apiResource('empresas', EmpresaController::class)->only(['index', 'show']);
    Route::apiResource('documentos', DocumentoController::class)->only(['index', 'show']);
    Route::apiResource('encargados', EncargadoController::class)->only(['index', 'show']);

    Route::middleware('role:admin,responsable_efsrt')->group(function () {
        Route::get('/accesos', [AccesosController::class, 'index']);
    });

    Route::middleware('role:admin,supervisor,responsable_efsrt')->group(function () {
        Route::apiResource('carreras', CarreraController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('estudiantes', EstudianteController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('supervisores', SupervisorController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('carpetas', CarpetaController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('modulos', ModuloController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('empresas', EmpresaController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('documentos', DocumentoController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('encargados', EncargadoController::class)->only(['store', 'update', 'destroy']);

        Route::get('/documentos-estudiante/estudiantes', [DocumentoEstudianteController::class, 'listaEstudiantes']);
        Route::post('/documentos-estudiante/{id}/evaluar', [DocumentoEstudianteController::class, 'evaluarDocumento']);
        Route::get('/documentos-estudiante/expediente/{estudiante_id}', [DocumentoEstudianteController::class, 'getDocumentosPorEstudiante']);
        Route::post('/documentos-estudiante/expediente/{estudiante_id}/asegurar', [DocumentoEstudianteController::class, 'asegurarEntregas']);
    });
});
