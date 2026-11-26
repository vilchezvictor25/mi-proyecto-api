<?php

namespace App\Http\Controllers;

use App\Models\AsignacionSupervisor;
use App\Models\CarpetaPractica;
use App\Models\Empresa;
use App\Models\EntregaRequisito;
use App\Models\Estudiante;
use App\Models\LineaPractica;
use App\Models\ModuloFormativo;
use App\Models\PeriodoAcademico;
use App\Models\PlanEstudio;
use App\Models\ProgramaEstudio;
use App\Models\RequisitoEtapa;
use App\Models\SupervisionPractica;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EfsrtController extends Controller
{
    private function limiteSubidaKb(): int
    {
        $toKb = function ($val): int {
            $v = trim((string) $val);
            if ($v === '' || $v === '-1') return 51200;
            $unit = strtolower(substr($v, -1));
            $num = (float) $v;
            $bytes = match ($unit) {
                'g' => $num * 1024 * 1024 * 1024,
                'm' => $num * 1024 * 1024,
                'k' => $num * 1024,
                default => (float) $v,
            };
            return max(256, (int) floor($bytes / 1024));
        };
        $upload = $toKb(ini_get('upload_max_filesize'));
        $post = $toKb(ini_get('post_max_size'));
        // margen para overhead multipart/campos
        $efectivo = min($upload, max(256, $post - 256), 51200);
        return max(256, $efectivo);
    }

    private function estudianteActual()
    {
        $user = auth()->user();
        if (!$user) return null;
        return Estudiante::where('user_id', $user->id)->first();
    }

    private function esAdminOResponsable()
    {
        $rol = auth()->user()->roles ?? null;
        return in_array($rol, ['admin', 'responsable_efsrt']);
    }

    private function maxSemestreReferencial($modulo): ?int
    {
        $ref = strtoupper((string) ($modulo->semestres_referenciales ?? ''));
        $romanMap = ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'V'=>5,'VI'=>6,'VII'=>7,'VIII'=>8,'IX'=>9,'X'=>10];
        $nums = [];
        if (preg_match_all('/X|IX|IV|V?I{0,3}/i', str_replace(' ', '', $ref), $matches)) {
            foreach ($matches[0] as $tok) {
                $tok = strtoupper($tok);
                if ($tok !== '' && isset($romanMap[$tok])) $nums[] = $romanMap[$tok];
            }
        }
        return empty($nums) ? null : max($nums);
    }

    private function esRegularizacionModulo($estudiante, $modulo): bool
    {
        $semActual = max(1, (int) ($estudiante->semestre_actual ?? 1));
        $estadoEst = strtolower(trim((string) ($estudiante->estado ?? '')));

        // Egresados del programa que no realizaron prácticas en su momento regularizan.
        if (in_array($estadoEst, ['egresado', 'graduado'], true)) {
            return true;
        }

        $maxSem = $this->maxSemestreReferencial($modulo);
        if ($maxSem !== null && $semActual > $maxSem) {
            return true;
        }

        // Si el estudiante superó la duración total del programa, se considera regularización.
        $programa = $estudiante->relationLoaded('programa') ? $estudiante->programa : $estudiante->programa()->first();
        $duracion = $programa ? (int) ($programa->duracion_semestres ?? 0) : 0;
        if ($duracion > 0 && $semActual > $duracion) {
            return true;
        }

        return false;
    }

    private function esSupervisorOAdmin()
    {
        $rol = auth()->user()->roles ?? null;
        return in_array($rol, ['admin', 'supervisor', 'responsable_efsrt']);
    }

    /**
     * Línea de Tiempo del Estudiante (Timeline)
     * Retorna los 3 módulos formativos, líneas de práctica, estado de avance
     * y validación de secuencialidad (bloqueado si el módulo anterior no está aprobado).
     */
    public function getLineaTiempo(Request $request, $estudiante_id = null)
    {
        if ($estudiante_id && $this->esSupervisorOAdmin()) {
            $estudiante = Estudiante::with(['programa', 'plan'])->find($estudiante_id);
        } else {
            $estudiante = $this->estudianteActual();
            if ($estudiante) {
                $estudiante->load(['programa', 'plan']);
            }
        }

        if (!$estudiante) {
            return response()->json(['message' => 'Estudiante no encontrado'], 404);
        }

        // Resolver plan: plan del estudiante > plan activo de su programa > primer plan activo
        $plan = $estudiante->plan;
        if (!$plan && $estudiante->id_programa) {
            $plan = PlanEstudio::where('id_programa', $estudiante->id_programa)
                ->where('activo', true)
                ->first();
        }
        if (!$plan) {
            $plan = PlanEstudio::where('activo', true)->orderBy('id_plan')->first();
        }
        if (!$plan) {
            return response()->json(['message' => 'No hay planes de estudio activos configurados.'], 404);
        }

        $modulos = ModuloFormativo::with(['lineas' => function ($q) {
            $q->where('estado', 'activo');
        }])
        ->where('id_plan', $plan->id_plan)
        ->orderBy('numero_modulo')
        ->get();

        $periodoActual = PeriodoAcademico::where('activo', true)->first();

        // Obtener todas las carpetas del estudiante para los módulos
        $carpetas = CarpetaPractica::with(['linea', 'empresa', 'supervisor', 'periodo', 'entregas.requisito', 'entregas.evaluador', 'supervisiones.supervisor'])
            ->where('id_estudiante', $estudiante->id_estudiante)
            ->get()
            ->keyBy('id_modulo');

        $requisitosCatalogo = RequisitoEtapa::where('estado', 'activo')->orderBy('orden')->get();

        $lineaTiempo = [];
        $moduloAnteriorAprobado = true; // El módulo 1 siempre puede iniciarse

        foreach ($modulos as $mod) {
            $carpeta = $carpetas->get($mod->id_modulo);

            // Obtener supervisor asignado para este módulo en el periodo actual
            $asignacion = null;
            if ($periodoActual) {
                $asignacion = AsignacionSupervisor::with('docente')
                    ->where('id_modulo', $mod->id_modulo)
                    ->where('id_periodo', $periodoActual->id_periodo)
                    ->where('estado', 'activo')
                    ->first();
            }

            // Determinar estado de la etapa en la línea de tiempo
            $estadoEtapa = 'bloqueado';
            $mensajeBloqueo = null;

            if ($carpeta) {
                $estadoEtapa = $carpeta->estado_carpeta; // solicitada, en_curso, culminada, aprobada, etc.
            } else {
                if ($moduloAnteriorAprobado) {
                    $estadoEtapa = 'disponible_para_iniciar';
                } else {
                    $estadoEtapa = 'bloqueado';
                    $mensajeBloqueo = 'Debes aprobar el Módulo ' . ($mod->numero_modulo - 1) . ' para desbloquear este módulo.';
                }
            }

            // Calcular avance de requisitos (el informe de regularización solo aplica si la carpeta es de regularización)
            $esReg = $carpeta ? (bool) ($carpeta->es_regularizacion ?? false) : false;
            $reqsAplicables = $requisitosCatalogo->filter(function ($r) use ($esReg) {
                if (!empty($r->solo_regularizacion)) return $esReg;
                return true;
            })->values();
            $idsAplicables = $reqsAplicables->pluck('id_requisito')->all();
            $totalRequisitos = $reqsAplicables->count();
            $entregasAprobadas = 0;
            $entregasSubidas = 0;

            if ($carpeta) {
                $entregasSubidas = $carpeta->entregas->whereIn('id_requisito', $idsAplicables)->whereNotNull('ruta_archivo')->count();
                $entregasAprobadas = $carpeta->entregas->whereIn('id_requisito', $idsAplicables)->where('estado', 'aprobado')->count();
            }

            $lineaTiempo[] = [
                'modulo' => $mod,
                'estado_etapa' => $estadoEtapa,
                'mensaje_bloqueo' => $mensajeBloqueo,
                'carpeta' => $carpeta,
                'supervisor_asignado' => $asignacion ? $asignacion->docente : null,
                'total_requisitos' => $totalRequisitos,
                'entregas_subidas' => $entregasSubidas,
                'entregas_aprobadas' => $entregasAprobadas,
            ];

            // Para que el siguiente módulo esté disponible, el actual DEBE estar 'aprobada'
            $moduloAnteriorAprobado = ($carpeta && $carpeta->estado_carpeta === 'aprobada');
        }

        return response()->json([
            'estudiante' => $estudiante,
            'periodo_actual' => $periodoActual,
            'linea_tiempo' => $lineaTiempo,
            'requisitos_catalogo' => $requisitosCatalogo,
        ]);
    }

    /**
     * Apertura de Carpeta y Solicitud Inicial (Estudiante)
     * Con validación estricta de secuencialidad previa.
     */
    public function solicitarAperturaCarpeta(Request $request)
    {
        $estudiante = $this->estudianteActual();
        if (!$estudiante) {
            return response()->json(['message' => 'Estudiante no autenticado'], 403);
        }

        $maxKb = $this->limiteSubidaKb();
        $maxMb = max(1, (int) floor($maxKb / 1024));
        if (!$request->hasFile('archivo_comprobante')) {
            $code = $_FILES['archivo_comprobante']['error'] ?? null;
            if (in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return response()->json(['message' => "El comprobante supera el límite actual del servidor ({$maxMb} MB). Usa un archivo más pequeño o aumenta upload_max_filesize/post_max_size en PHP para permitir hasta 50 MB."], 422);
            }
            if ((int) $code === 6) {
                if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
                return response()->json(['message' => 'PHP no pudo crear el archivo temporal de subida (error 6). Configura upload_tmp_dir en el php.ini de Herd con una carpeta existente y con permisos, y reinicia PHP/Herd.'], 422, [], JSON_UNESCAPED_UNICODE);
            }
        }

        $request->validate([
            'id_modulo' => 'required|exists:modulos_formativos,id_modulo',
            'id_linea' => 'required|exists:lineas_practica,id_linea',
            'nro_comprobante_carpeta' => 'required|string|max:100',
            'archivo_comprobante' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:' . $maxKb,
            'id_empresa' => 'nullable|exists:empresas,id_empresa',
            'empresa_nueva' => 'nullable|array',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'horario_practicas' => 'nullable|string|max:500',
            'horas_planificadas' => 'nullable|integer|min:1',
        ], [
            'archivo_comprobante.mimes' => 'El comprobante debe ser PDF, JPG, JPEG, PNG, DOC o DOCX.',
            'archivo_comprobante.max' => "El comprobante supera el límite permitido ({$maxMb} MB en este servidor).",
        ]);

        $modulo = ModuloFormativo::findOrFail($request->id_modulo);

        // 1. REGLA DE SECUENCIALIDAD:
        // Si el módulo es > 1, verificar que el módulo anterior esté 'aprobada'
        if ($modulo->numero_modulo > 1) {
            $moduloPrevio = ModuloFormativo::where('id_plan', $modulo->id_plan)
                ->where('numero_modulo', $modulo->numero_modulo - 1)
                ->first();

            if ($moduloPrevio) {
                $carpetaPrevia = CarpetaPractica::where('id_estudiante', $estudiante->id_estudiante)
                    ->where('id_modulo', $moduloPrevio->id_modulo)
                    ->where('estado_carpeta', 'aprobada')
                    ->first();

                if (!$carpetaPrevia) {
                    return response()->json([
                        'message' => 'No puedes iniciar las prácticas del Módulo ' . $modulo->numero_modulo . ' porque aún no has aprobado el Módulo ' . ($modulo->numero_modulo - 1) . '.',
                    ], 422);
                }
            }
        }

        // 2. Verificar que no exista ya una carpeta para este módulo
        $carpetaExistente = CarpetaPractica::where('id_estudiante', $estudiante->id_estudiante)
            ->where('id_modulo', $modulo->id_modulo)
            ->first();

        if ($carpetaExistente && in_array($carpetaExistente->estado_carpeta, ['aprobada', 'en_curso', 'solicitada', 'en_tramite'])) {
            return response()->json([
                'message' => 'Ya cuentas con un expediente en trámite o aprobado para este módulo.',
            ], 422);
        }

        return DB::transaction(function () use ($request, $estudiante, $modulo) {
            // Manejar empresa (existente o nueva registrada por el estudiante)
            $idEmpresa = $request->id_empresa;
            if (!$idEmpresa && $request->filled('empresa_nueva.razon_social')) {
                $empresaData = $request->input('empresa_nueva');
                $empresa = Empresa::create([
                    'ruc' => $empresaData['ruc'] ?? null,
                    'razon_social' => $empresaData['razon_social'],
                    'sector_economico' => $empresaData['sector_economico'] ?? null,
                    'direccion' => $empresaData['direccion'] ?? null,
                    'ciudad' => $empresaData['ciudad'] ?? 'Lima',
                    'telefono_empresa' => $empresaData['telefono_empresa'] ?? null,
                    'tiene_convenio' => false,
                    'estado_convenio' => 'en_tramite', // Para que el instituto pueda gestionar convenio
                    'contacto_nombre' => $empresaData['contacto_nombre'] ?? null,
                    'contacto_telefono' => $empresaData['contacto_telefono'] ?? null,
                    'contacto_correo' => $empresaData['contacto_correo'] ?? null,
                    'registrado_por_estudiante_id' => $estudiante->id_estudiante,
                ]);
                $idEmpresa = $empresa->id_empresa;
            }

            // Manejar archivo comprobante de carpeta
            $rutaComprobante = null;
            if ($request->hasFile('archivo_comprobante')) {
                $file = $request->file('archivo_comprobante');
                $rutaComprobante = $file->store('comprobantes/' . $estudiante->id_estudiante, 'public');
            }

            // Asignar supervisor automático si existe asignación en el periodo actual
            $periodoActual = PeriodoAcademico::where('activo', true)->first();
            $idSupervisor = null;
            if ($periodoActual) {
                $asignacion = AsignacionSupervisor::where('id_periodo', $periodoActual->id_periodo)
                    ->where('id_modulo', $modulo->id_modulo)
                    ->where('estado', 'activo')
                    ->first();
                if ($asignacion) {
                    $idSupervisor = $asignacion->user_id;
                }
            }

            $esRegularizacion = $this->esRegularizacionModulo($estudiante, $modulo);

            $carpeta = CarpetaPractica::updateOrCreate(
                [
                    'id_estudiante' => $estudiante->id_estudiante,
                    'id_modulo' => $modulo->id_modulo,
                ],
                [
                    'id_linea' => $request->id_linea,
                    'id_periodo' => $periodoActual ? $periodoActual->id_periodo : null,
                    'id_supervisor' => $idSupervisor,
                    'id_empresa' => $idEmpresa,
                    'nro_comprobante_carpeta' => $request->nro_comprobante_carpeta,
                    'ruta_comprobante' => $rutaComprobante,
                    'estado_carpeta' => 'solicitada',
                    'es_regularizacion' => $esRegularizacion,
                    'fecha_solicitud' => now()->toDateString(),
                    'fecha_inicio' => $request->fecha_inicio,
                    'fecha_fin' => $request->fecha_fin,
                    'horario_practicas' => $request->horario_practicas,
                    'horas_planificadas' => $request->horas_planificadas ?? $modulo->horas_requeridas,
                ]
            );

            // Generar automáticamente las filas de los requisitos del catálogo para esta carpeta
            // (el informe de regularización solo aplica cuando el alumno regulariza prácticas)
            $requisitos = RequisitoEtapa::where('estado', 'activo')
                ->when(!$esRegularizacion, fn($q) => $q->where(function ($w) {
                    $w->where('solo_regularizacion', false)->orWhereNull('solo_regularizacion');
                }))
                ->get();
            foreach ($requisitos as $req) {
                EntregaRequisito::firstOrCreate([
                    'id_carpeta' => $carpeta->id_carpeta,
                    'id_requisito' => $req->id_requisito,
                ]);
            }

            return response()->json([
                'message' => 'Solicitud de prácticas y compra de carpeta registrada correctamente.',
                'carpeta' => $carpeta->load(['modulo', 'linea', 'empresa', 'supervisor']),
            ], 201);
        });
    }

    /**
     * Directorio de Empresas con Convenio y Búsqueda
     */
    public function listarEmpresas(Request $request)
    {
        $query = Empresa::query();

        if ($request->has('solo_convenio') && $request->boolean('solo_convenio')) {
            $query->where('tiene_convenio', true);
        }

        if ($request->filled('buscar')) {
            $q = $request->buscar;
            $query->where(function ($w) use ($q) {
                $w->where('razon_social', 'like', "%$q%")
                  ->orWhere('ruc', 'like', "%$q%")
                  ->orWhere('sector_economico', 'like', "%$q%");
            });
        }

        return $query->orderBy('tiene_convenio', 'desc')
            ->orderBy('razon_social')
            ->get();
    }

    /**
     * Registrar o Actualizar Convenio de Empresa (Responsable EFSRT)
     */
    public function actualizarConvenioEmpresa(Request $request, $id)
    {
        if (!$this->esSupervisorOAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $empresa = Empresa::findOrFail($id);

        $request->validate([
            'tiene_convenio' => 'required|boolean',
            'estado_convenio' => 'required|in:con_convenio,en_tramite,sin_convenio',
            'fecha_convenio_inicio' => 'nullable|date',
            'fecha_convenio_fin' => 'nullable|date|after_or_equal:fecha_convenio_inicio',
        ]);

        $empresa->update($request->only([
            'tiene_convenio',
            'estado_convenio',
            'fecha_convenio_inicio',
            'fecha_convenio_fin',
        ]));

        return response()->json([
            'message' => 'Convenio de empresa actualizado correctamente.',
            'empresa' => $empresa,
        ]);
    }

    private function esSoloSupervisor()
    {
        $rol = auth()->user()->roles ?? null;
        return $rol === 'supervisor';
    }

    private function moduloIdsAsignadosASupervisor(): array
    {
        $userId = auth()->id();
        $periodoActual = PeriodoAcademico::where('activo', true)->first();
        if (!$periodoActual || !$userId) {
            return [];
        }
        return AsignacionSupervisor::where('user_id', $userId)
            ->where('id_periodo', $periodoActual->id_periodo)
            ->where('estado', 'activo')
            ->pluck('id_modulo')
            ->all();
    }

    /**
     * Programas, Módulos y Líneas de Práctica (CRUD y visualización)
     * Los supervisores solo ven los módulos asignados por responsable/admin.
     */
    public function getEstructuraAcademica()
    {
        $moduloIds = null;
        if ($this->esSoloSupervisor() && !$this->esAdminOResponsable()) {
            $moduloIds = $this->moduloIdsAsignadosASupervisor();
        }

        $programas = ProgramaEstudio::with(['planes.modulos.lineas'])->get();

        if (is_array($moduloIds)) {
            $programas = $programas->map(function ($prog) use ($moduloIds) {
                if ($prog->planes) {
                    $prog->planes = $prog->planes->map(function ($plan) use ($moduloIds) {
                        $mods = $plan->modulos ? $plan->modulos->filter(function ($m) use ($moduloIds) {
                            return in_array($m->id_modulo, $moduloIds, true);
                        })->values() : collect();
                        $plan->setRelation('modulos', $mods);
                        return $plan;
                    })->values();
                }
                return $prog;
            })->filter(function ($prog) {
                $plan = $prog->planes ? $prog->planes->first() : null;
                return $plan && $plan->modulos && $plan->modulos->count() > 0;
            })->values();
        }

        return response()->json($programas);
    }

    /**
     * Actualizar datos de un módulo formativo (horas, créditos, nombre, etc.)
     * Solo admin/responsable_efsrt.
     */
    public function actualizarModuloFormativo(Request $request, $id)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado. Solo responsables o administradores pueden editar módulos.'], 403);
        }

        $modulo = ModuloFormativo::findOrFail($id);
        $request->validate([
            'nombre_modulo' => 'sometimes|required|string|max:255',
            'horas_requeridas' => 'sometimes|required|integer|min:1',
            'creditos' => 'sometimes|required|integer|min:0',
            'semestres_referenciales' => 'sometimes|nullable|string|max:50',
            'estado' => 'sometimes|in:activo,inactivo',
        ]);

        $modulo->update($request->only([
            'nombre_modulo',
            'horas_requeridas',
            'creditos',
            'semestres_referenciales',
            'estado',
        ]));

        return response()->json([
            'message' => 'Módulo formativo actualizado correctamente.',
            'modulo' => $modulo->fresh('lineas'),
        ]);
    }

    public function agregarLineaPractica(Request $request, $id_modulo)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado. Solo responsables o administradores pueden gestionar líneas.'], 403);
        }

        $request->validate([
            'nombre_linea' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
        ]);

        $linea = LineaPractica::create([
            'id_modulo' => $id_modulo,
            'nombre_linea' => $request->nombre_linea,
            'descripcion' => $request->descripcion,
            'estado' => 'activo',
        ]);

        return response()->json([
            'message' => 'Línea de práctica agregada exitosamente.',
            'linea' => $linea,
        ], 201);
    }

    public function actualizarLineaPractica(Request $request, $id)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado. Solo responsables o administradores pueden editar líneas.'], 403);
        }

        $linea = LineaPractica::findOrFail($id);
        $request->validate([
            'nombre_linea' => 'sometimes|required|string|max:255',
            'descripcion' => 'nullable|string',
            'estado' => 'sometimes|in:activo,inactivo',
        ]);
        $linea->update($request->only(['nombre_linea', 'descripcion', 'estado']));

        return response()->json([
            'message' => 'Línea de práctica actualizada.',
            'linea' => $linea,
        ]);
    }

    public function eliminarLineaPractica($id)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado. Solo responsables o administradores pueden deshabilitar líneas.'], 403);
        }

        $linea = LineaPractica::findOrFail($id);
        $linea->update(['estado' => 'inactivo']);

        return response()->json(['message' => 'Línea de práctica deshabilitada.']);
    }

    /**
     * Asignar Docente Supervisor a un Módulo y Periodo (Responsable EFSRT)
     */
    public function asignarSupervisor(Request $request)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado. Solo responsables o administradores pueden asignar supervisores.'], 403);
        }

        $request->validate([
            'id_periodo' => 'required|exists:periodos_academicos,id_periodo',
            'id_modulo' => 'required|exists:modulos_formativos,id_modulo',
            'user_id' => 'required|exists:users,id',
        ]);

        $asignacion = AsignacionSupervisor::updateOrCreate(
            [
                'id_periodo' => $request->id_periodo,
                'id_modulo' => $request->id_modulo,
            ],
            [
                'user_id' => $request->user_id,
                'fecha_asignacion' => now()->toDateString(),
                'estado' => 'activo',
            ]
        );

        // Actualizar las carpetas activas de ese módulo y periodo que no tengan supervisor
        CarpetaPractica::where('id_modulo', $request->id_modulo)
            ->where('id_periodo', $request->id_periodo)
            ->whereNull('id_supervisor')
            ->update(['id_supervisor' => $request->user_id]);

        return response()->json([
            'message' => 'Docente supervisor asignado correctamente al módulo.',
            'asignacion' => $asignacion->load(['periodo', 'modulo', 'docente']),
        ]);
    }

    public function listarAsignaciones(Request $request)
    {
        if (!$this->esSupervisorOAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $query = AsignacionSupervisor::with(['periodo', 'modulo', 'docente']);
        if ($request->filled('id_periodo')) {
            $query->where('id_periodo', $request->id_periodo);
        }
        return response()->json($query->get());
    }

    /**
     * Subida de Requisitos de Carpeta (Estudiante)
     */
    public function subirEntrega(Request $request, $id_carpeta, $id_requisito)
    {
        $estudiante = $this->estudianteActual();
        $carpeta = CarpetaPractica::findOrFail($id_carpeta);

        if (!$estudiante || $carpeta->id_estudiante !== $estudiante->id_estudiante) {
            return response()->json(['message' => 'No autorizado para subir archivos en esta carpeta.'], 403);
        }

        $requisito = RequisitoEtapa::find($id_requisito);
        if (!$requisito) {
            return response()->json(['message' => 'El requisito indicado no existe. Actualiza la página e intenta nuevamente.'], 404);
        }

        if (in_array($carpeta->estado_carpeta, ['aprobada', 'desaprobada'])) {
            return response()->json(['message' => 'La carpeta ya ha sido cerrada y no admite modificaciones.'], 403);
        }

        $maxKb = $this->limiteSubidaKb();
        $maxMb = max(1, (int) floor($maxKb / 1024));
        if (!$request->hasFile('archivo')) {
            $code = $_FILES['archivo']['error'] ?? null;
            $contentLength = (int) ($request->server('CONTENT_LENGTH') ?? 0);
            if (in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return response()->json(['message' => "El archivo supera el límite actual del servidor ({$maxMb} MB). Usa un archivo más pequeño o aumenta upload_max_filesize/post_max_size en PHP para permitir hasta 50 MB."], 422);
            }
            if (empty($_FILES) && $contentLength > 0) {
                return response()->json(['message' => "El servidor no recibió el archivo (posible límite post_max_size/upload_max_size). Límite efectivo aprox. {$maxMb} MB. Prueba con un archivo más pequeño (< 1.5 MB) o aumenta upload_max_filesize y post_max_size en PHP."], 422);
            }
            if ($code !== null && $code !== UPLOAD_ERR_OK) {
                if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
                if ((int) $code === 6 /* UPLOAD_ERR_NO_TMP_DIR */) {
                    return response()->json(['message' => 'PHP no pudo crear el archivo temporal de subida (error 6: falta carpeta temporal). En Herd edita php.ini (C:\Users\Erick-PCGAMER\.config\herd\bin\php84\php.ini), configura upload_tmp_dir con una carpeta existente y con permisos (ej. C:\Users\Erick-PCGAMER\AppData\Local\Temp), guarda y reinicia PHP/Herd.'], 422, [], JSON_UNESCAPED_UNICODE);
                }
                return response()->json(['message' => 'No se pudo recibir el archivo (error de carga ' . $code . '). Verifica el formato (PDF/JPG/JPEG/PNG/DOC/DOCX) y el tamaño permitido por el servidor.'], 422, [], JSON_UNESCAPED_UNICODE);
            }
        }

        $request->validate([
            'archivo' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:' . $maxKb,
        ], [
            'archivo.required' => "No se recibió ningún archivo. Verifica el formato (PDF/JPG/JPEG/PNG/DOC/DOCX) y el límite actual del servidor ({$maxMb} MB).",
            'archivo.file' => 'El valor enviado no es un archivo válido.',
            'archivo.mimes' => 'El formato del archivo no es válido. Solo se permiten PDF, JPG, JPEG, PNG, DOC y DOCX.',
            'archivo.max' => "El archivo supera el límite permitido ({$maxMb} MB en este servidor). Para permitir hasta 50 MB, aumenta upload_max_filesize y post_max_size en PHP.",
        ]);

        $entrega = EntregaRequisito::where('id_carpeta', $id_carpeta)
            ->where('id_requisito', $id_requisito)
            ->first();

        if ($entrega && in_array($entrega->estado, ['aprobado'])) {
            return response()->json(['message' => 'Este documento ya se encuentra aprobado y no puede ser reemplazado.'], 403);
        }

        $rutaNueva = null;
        $rutaAnterior = $entrega?->ruta_archivo;
        try {
            $file = $request->file('archivo');
            $nombreOriginal = $file->getClientOriginalName();
            // Evitar errores por longitud en BD (VARCHAR 255)
            if (function_exists('mb_substr')) {
                $nombreOriginal = mb_substr($nombreOriginal, 0, 250);
            } else {
                $nombreOriginal = substr($nombreOriginal, 0, 250);
            }

            $rutaNueva = $file->store('entregas/' . $estudiante->id_estudiante, 'public');
            if (!$rutaNueva) {
                return response()->json(['message' => 'No se pudo guardar el archivo. Verifica permisos de escritura en storage/app/public (y ejecuta php artisan storage:link si aplica).'], 500);
            }
            $rutaNueva = substr((string) $rutaNueva, 0, 250);

            $entrega = EntregaRequisito::updateOrCreate(
                [
                    'id_carpeta' => $id_carpeta,
                    'id_requisito' => $requisito->id_requisito,
                ],
                [
                    'ruta_archivo' => $rutaNueva,
                    'nombre_original' => $nombreOriginal,
                    'estado' => 'entregado',
                    'observaciones' => null,
                    'evaluado_por' => null,
                    'fecha_evaluacion' => null,
                ]
            );

            if ($rutaAnterior && $rutaAnterior !== $rutaNueva) {
                Storage::disk('public')->delete($rutaAnterior);
            }

            return response()->json([
                'message' => 'Documento entregado correctamente.',
                'entrega' => $entrega->load('requisito'),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($rutaNueva) Storage::disk('public')->delete($rutaNueva);
            \Illuminate\Support\Facades\Log::error('Error BD al subir entrega EFSRT', ['error' => $e->getMessage(), 'carpeta' => $id_carpeta, 'requisito' => $id_requisito]);
            $msg = $e->getMessage();
            if (str_contains($msg, 'foreign key') || str_contains($msg, '1452')) {
                return response()->json(['message' => 'No se pudo registrar la entrega: la carpeta o el requisito no son válidos en la base de datos. Actualiza la página e intenta nuevamente.'], 422);
            }
            if (str_contains($msg, 'Data too long') || str_contains($msg, '1406')) {
                return response()->json(['message' => 'El nombre o la ruta del archivo es demasiado largo para la base de datos. Renombra el archivo (nombre corto) e intenta nuevamente.'], 422);
            }
            return response()->json(['message' => 'Error de base de datos al guardar la entrega. Detalle: ' . $e->getMessage()], 500);
        } catch (\Throwable $e) {
            if ($rutaNueva) Storage::disk('public')->delete($rutaNueva);
            \Illuminate\Support\Facades\Log::error('Error al subir entrega EFSRT', ['error' => $e->getMessage(), 'carpeta' => $id_carpeta, 'requisito' => $id_requisito]);
            return response()->json(['message' => 'Error al guardar el archivo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Evaluación de Documento / Requisito: revisión a cargo del supervisor.
     * El administrador/responsable procede después, cuando todos los documentos estén aprobados.
     */
    public function evaluarEntrega(Request $request, $id_entrega)
    {
        $rol = auth()->user()->roles ?? null;
        if ($rol !== 'supervisor') {
            return response()->json(['message' => 'La revisión de documentos la realiza el supervisor. Una vez aprobados todos los documentos, el administrador o responsable podrá cerrar la carpeta.'], 403);
        }

        $request->validate([
            'estado' => 'required|in:revisado,observado,aprobado',
            'observaciones' => 'nullable|string',
        ]);

        $entrega = EntregaRequisito::findOrFail($id_entrega);
        $entrega->update([
            'estado' => $request->estado,
            'observaciones' => $request->observaciones,
            'evaluado_por' => auth()->id(),
            'fecha_evaluacion' => now(),
        ]);

        return response()->json([
            'message' => 'Entrega evaluada correctamente.',
            'entrega' => $entrega->load(['requisito', 'evaluador']),
        ]);
    }

    /**
     * Cierre/acta final de carpeta: lo realiza administrador o responsable
     * después de que el supervisor haya aprobado todos los documentos obligatorios.
     */
    public function cerrarCarpeta(Request $request, $id_carpeta)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'Solo el administrador o responsable puede registrar el cierre/acta final, después de la revisión del supervisor.'], 403);
        }

        $request->validate([
            'estado_carpeta' => 'required|in:aprobada,observada,desaprobada,en_curso',
            'nota_final' => 'nullable|numeric|min:0|max:20',
            'horas_validadas' => 'nullable|integer|min:0',
            'acta_observaciones' => 'nullable|string',
        ]);

        $carpeta = CarpetaPractica::with(['entregas.requisito'])->findOrFail($id_carpeta);

        if ($request->estado_carpeta === 'aprobada') {
            $requisitosObligatorios = RequisitoEtapa::where('estado', 'activo')->where('obligatorio', true)->get();
            $esReg = (bool) ($carpeta->es_regularizacion ?? false);
            $pendientes = [];
            foreach ($requisitosObligatorios as $req) {
                if (!empty($req->solo_regularizacion) && !$esReg) continue;
                $entrega = $carpeta->entregas->firstWhere('id_requisito', $req->id_requisito);
                if (!$entrega || $entrega->estado !== 'aprobado') {
                    $pendientes[] = $req->titulo;
                }
            }
            if (!empty($pendientes)) {
                return response()->json([
                    'message' => 'No se puede aprobar la carpeta: el supervisor debe revisar y aprobar todos los documentos obligatorios antes del cierre final. Pendientes: ' . implode(', ', $pendientes),
                    'pendientes' => $pendientes,
                ], 422);
            }
        }

        $carpeta->update([
            'estado_carpeta' => $request->estado_carpeta,
            'nota_final' => $request->nota_final,
            'horas_validadas' => $request->horas_validadas ?? $carpeta->horas_planificadas,
            'acta_observaciones' => $request->acta_observaciones,
        ]);

        return response()->json([
            'message' => 'Carpeta actualizada exitosamente. Estado actual: ' . $carpeta->estado_carpeta,
            'carpeta' => $carpeta->load(['modulo', 'estudiante']),
        ]);
    }

    /**
     * Supervisor: registra ficha de monitoreo/supervisión de visita al centro laboral y foto con el alumno (y de ser posible con el empresario).
     */
    public function registrarSupervision(Request $request, $id_carpeta)
    {
        if (!$this->esSupervisorOAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $carpeta = CarpetaPractica::with(['estudiante', 'modulo'])->findOrFail($id_carpeta);

        if ($this->esSoloSupervisor() && !$this->esAdminOResponsable()) {
            $ids = $this->moduloIdsAsignadosASupervisor();
            if (!in_array($carpeta->id_modulo, $ids ?: [])) {
                return response()->json(['message' => 'No autorizado para registrar supervisión en esta carpeta.'], 403);
            }
        }

        $maxKb = $this->limiteSubidaKb();
        $maxMb = max(1, (int) floor($maxKb / 1024));

        if (!$request->hasFile('archivo_ficha')) {
            $code = $_FILES['archivo_ficha']['error'] ?? null;
            if (in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return response()->json(['message' => "La ficha supera el límite actual del servidor ({$maxMb} MB)."], 422);
            }
            if ((int) $code === 6) {
                return response()->json(['message' => 'PHP no pudo crear el archivo temporal de subida (error 6). Configura upload_tmp_dir en php.ini y reinicia PHP/Herd.'], 422, [], JSON_UNESCAPED_UNICODE);
            }
        }
        if (!$request->hasFile('archivo_foto')) {
            $code = $_FILES['archivo_foto']['error'] ?? null;
            if ((int) $code === 6) {
                return response()->json(['message' => 'PHP no pudo crear el archivo temporal de subida (error 6). Configura upload_tmp_dir en php.ini y reinicia PHP/Herd.'], 422, [], JSON_UNESCAPED_UNICODE);
            }
        }

        $request->validate([
            'fecha_visita' => 'nullable|date',
            'responsable_empresa' => 'nullable|string|max:255',
            'cargo_responsable' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
            'archivo_ficha' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:' . $maxKb,
            'archivo_foto' => 'required|file|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'archivo_ficha.required' => 'Adjunta la ficha de monitoreo y supervisión al estudiante.',
            'archivo_ficha.mimes' => 'La ficha debe ser PDF, DOC, DOCX, JPG, JPEG o PNG.',
            'archivo_foto.required' => 'Adjunta una foto con el alumno realizando prácticas (de ser posible con el empresario/responsable).',
            'archivo_foto.mimes' => 'La foto debe ser JPG, JPEG, PNG o WEBP.',
            'archivo_foto.max' => 'La foto supera el tamaño máximo permitido (10 MB).',
        ]);

        $rutaFicha = null;
        $rutaFoto = null;
        try {
            $ficha = $request->file('archivo_ficha');
            $nombreFicha = $ficha->getClientOriginalName();
            if (function_exists('mb_substr')) $nombreFicha = mb_substr($nombreFicha, 0, 250); else $nombreFicha = substr($nombreFicha, 0, 250);
            $rutaFicha = $ficha->store('supervisiones/' . $carpeta->id_carpeta, 'public');

            $foto = $request->file('archivo_foto');
            $nombreFoto = $foto->getClientOriginalName();
            if (function_exists('mb_substr')) $nombreFoto = mb_substr($nombreFoto, 0, 250); else $nombreFoto = substr($nombreFoto, 0, 250);
            $rutaFoto = $foto->store('supervisiones/' . $carpeta->id_carpeta, 'public');

            $sup = SupervisionPractica::create([
                'id_carpeta' => $carpeta->id_carpeta,
                'user_id' => auth()->id(),
                'fecha_visita' => $request->fecha_visita,
                'responsable_empresa' => $request->responsable_empresa,
                'cargo_responsable' => $request->cargo_responsable,
                'observaciones' => $request->observaciones,
                'ruta_ficha' => $rutaFicha,
                'nombre_ficha' => $nombreFicha,
                'ruta_foto' => $rutaFoto,
                'nombre_foto' => $nombreFoto,
            ]);

            return response()->json([
                'message' => 'Ficha de monitoreo y supervisión registrada correctamente.',
                'supervision' => $sup->load('supervisor'),
            ], 201);
        } catch (\Throwable $e) {
            if ($rutaFicha) Storage::disk('public')->delete($rutaFicha);
            if ($rutaFoto) Storage::disk('public')->delete($rutaFoto);
            return response()->json(['message' => 'Error al registrar la supervisión: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Actualiza datos operativos de prácticas (inicio, fin, horario) para que el supervisor pueda planificar visitas.
     */
    public function actualizarDatosPracticas(Request $request, $id_carpeta)
    {
        if (!$this->esSupervisorOAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $carpeta = CarpetaPractica::findOrFail($id_carpeta);
        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'horario_practicas' => 'nullable|string|max:500',
            'horas_planificadas' => 'nullable|integer|min:1',
        ]);

        $carpeta->fill($request->only(['fecha_inicio', 'fecha_fin', 'horario_practicas', 'horas_planificadas']));
        $carpeta->save();

        return response()->json([
            'message' => 'Datos de prácticas actualizados.',
            'carpeta' => $carpeta->fresh(['modulo', 'estudiante', 'empresa', 'linea', 'periodo', 'supervisor']),
        ]);
    }

    /**
     * Responsable/Admin: asignar empresa a la carpeta de prácticas de un alumno (y viceversa).
     */
    public function asignarEmpresaACarpeta(Request $request, $id_carpeta)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado. Solo responsables o administradores pueden asignar empresas a estudiantes.'], 403);
        }

        $request->validate([
            'id_empresa' => 'nullable|exists:empresas,id_empresa',
        ]);

        $carpeta = CarpetaPractica::with(['estudiante', 'modulo', 'empresa'])->findOrFail($id_carpeta);
        $carpeta->update(['id_empresa' => $request->id_empresa]);

        return response()->json([
            'message' => $request->id_empresa
                ? 'Empresa asignada correctamente al estudiante.'
                : 'Empresa desvinculada de la carpeta del estudiante.',
            'carpeta' => $carpeta->fresh(['estudiante', 'modulo', 'empresa', 'linea']),
        ]);
    }

    /**
     * Listado de carpetas para gestión (responsable/admin/supervisor con filtro por asignación).
     */
    public function listarCarpetasGestion(Request $request)
    {
        if (!$this->esSupervisorOAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $query = CarpetaPractica::with(['estudiante', 'modulo', 'linea', 'empresa', 'periodo', 'supervisor']);

        if ($this->esSoloSupervisor() && !$this->esAdminOResponsable()) {
            $ids = $this->moduloIdsAsignadosASupervisor();
            $query->whereIn('id_modulo', $ids ?: [-1]);
        }

        if ($request->filled('id_empresa')) {
            $query->where('id_empresa', $request->id_empresa);
        }
        if ($request->filled('id_estudiante')) {
            $query->where('id_estudiante', $request->id_estudiante);
        }
        if ($request->filled('id_modulo')) {
            $query->where('id_modulo', $request->id_modulo);
        }

        $carpetas = $query->orderByDesc('id_carpeta')->get();
        return response()->json($carpetas);
    }

    /**
     * Avisos/notificaciones por rol: supervisor ve evidencias pendientes de revisión;
     * admin/responsable ve carpetas listas para cierre final (todos los obligatorios aprobados).
     */
    public function avisos(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'No autenticado'], 401);
        }

        $data = [
            'pendientes_revision' => ['total' => 0, 'carpetas' => 0, 'items' => []],
            'carpetas_listas_cierre' => ['total' => 0, 'items' => []],
        ];

        // Supervisor: entregas enviadas por alumnos pendientes de revisión
        if ($this->esSoloSupervisor() || $user->roles === 'supervisor') {
            $query = EntregaRequisito::with(['carpeta.estudiante', 'carpeta.modulo', 'requisito'])
                ->where('estado', 'entregado')
                ->whereHas('carpeta', function ($q) {
                    $ids = $this->moduloIdsAsignadosASupervisor();
                    $q->whereIn('id_modulo', $ids ?: [-1])
                      ->whereNotIn('estado_carpeta', ['aprobada', 'desaprobada']);
                });

            $entregas = $query->orderByDesc('id_entrega')->get();
            $carpetasIds = $entregas->pluck('id_carpeta')->unique()->values();
            $data['pendientes_revision'] = [
                'total' => $entregas->count(),
                'carpetas' => $carpetasIds->count(),
                'items' => $entregas->take(15)->map(function ($e) {
                    $c = $e->carpeta;
                    $est = $c ? $c->estudiante : null;
                    return [
                        'id_entrega' => $e->id_entrega,
                        'id_carpeta' => $e->id_carpeta,
                        'estudiante' => $est ? trim(($est->nombres ?? '') . ' ' . ($est->apellidos ?? '')) : null,
                        'modulo' => $c && $c->modulo ? ('Módulo ' . $c->modulo->numero_modulo) : null,
                        'requisito' => $e->requisito ? $e->requisito->titulo : null,
                        'fecha' => $e->updated_at,
                    ];
                })->values(),
            ];
        }

        // Admin/responsable: carpetas con todos los obligatorios aprobados, pendientes de cierre final
        // (considera "Informe de regularización" solo cuando la carpeta es de regularización)
        if ($this->esAdminOResponsable()) {
            $obligatorios = RequisitoEtapa::where('estado', 'activo')->where('obligatorio', true)->get();
            $carpetas = CarpetaPractica::with(['estudiante', 'modulo', 'entregas'])
                ->whereNotIn('estado_carpeta', ['aprobada', 'desaprobada'])
                ->get();

            $listas = $carpetas->filter(function ($c) use ($obligatorios) {
                if ($obligatorios->isEmpty()) return false;
                $esReg = (bool) ($c->es_regularizacion ?? false);
                foreach ($obligatorios as $req) {
                    if (!empty($req->solo_regularizacion) && !$esReg) continue;
                    $ent = $c->entregas->firstWhere('id_requisito', $req->id_requisito);
                    if (!$ent || $ent->estado !== 'aprobado') return false;
                }
                return true;
            })->values();

            $data['carpetas_listas_cierre'] = [
                'total' => $listas->count(),
                'items' => $listas->take(15)->map(function ($c) {
                    $est = $c->estudiante;
                    return [
                        'id_carpeta' => $c->id_carpeta,
                        'estudiante' => $est ? trim(($est->nombres ?? '') . ' ' . ($est->apellidos ?? '')) : null,
                        'modulo' => $c->modulo ? ('Módulo ' . $c->modulo->numero_modulo . ': ' . $c->modulo->nombre_modulo) : null,
                        'estado_carpeta' => $c->estado_carpeta,
                        'es_regularizacion' => (bool) ($c->es_regularizacion ?? false),
                    ];
                })->values(),
            ];
        }

        return response()->json($data);
    }

    /**
     * Estadísticas: todos los alumnos, quiénes hacen prácticas y quiénes no,
     * y cuántos alumnos por módulo hacen prácticas.
     */
    public function estadisticas(Request $request)
    {
        if (!$this->esSupervisorOAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $estadosEnPractica = ['solicitada', 'en_tramite', 'aprobada_para_iniciar', 'en_curso', 'culminada'];
        $moduloIdsFiltro = null;
        if ($this->esSoloSupervisor() && !$this->esAdminOResponsable()) {
            $moduloIdsFiltro = $this->moduloIdsAsignadosASupervisor();
            if (empty($moduloIdsFiltro)) {
                $moduloIdsFiltro = [-1];
            }
        }

        $estudiantes = Estudiante::with(['programa'])->orderBy('apellidos')->orderBy('nombres')->get();
        $carpetasQuery = CarpetaPractica::with(['modulo', 'empresa', 'linea']);
        if ($moduloIdsFiltro) {
            $carpetasQuery->whereIn('id_modulo', $moduloIdsFiltro);
        }
        $carpetas = $carpetasQuery->get();
        $carpetasPorEstudiante = $carpetas->groupBy('id_estudiante');

        $detalleEstudiantes = $estudiantes->map(function ($est) use ($carpetasPorEstudiante, $estadosEnPractica, $moduloIdsFiltro) {
            $susCarpetas = $carpetasPorEstudiante->get($est->id_estudiante, collect());
            $enPractica = $susCarpetas->first(function ($c) use ($estadosEnPractica) {
                return in_array($c->estado_carpeta, $estadosEnPractica, true);
            });
            $algunaAprobada = $susCarpetas->first(function ($c) {
                return $c->estado_carpeta === 'aprobada';
            });

            $estadoPractica = 'sin_practicas';
            if ($enPractica) {
                $estadoPractica = 'en_practicas';
            } elseif ($algunaAprobada) {
                $estadoPractica = 'completado';
            }

            return [
                'id_estudiante' => $est->id_estudiante,
                'codigo_estudiante' => $est->codigo_estudiante,
                'nombres' => $est->nombres,
                'apellidos' => $est->apellidos,
                'dni' => $est->dni,
                'programa' => $est->programa ? $est->programa->nombre : null,
                'estado_practica' => $estadoPractica,
                'carpetas' => $susCarpetas->map(function ($c) {
                    return [
                        'id_carpeta' => $c->id_carpeta,
                        'id_modulo' => $c->id_modulo,
                        'modulo' => $c->modulo ? ('Módulo ' . $c->modulo->numero_modulo . ': ' . $c->modulo->nombre_modulo) : null,
                        'estado_carpeta' => $c->estado_carpeta,
                        'empresa' => $c->empresa ? $c->empresa->razon_social : null,
                        'horas_planificadas' => $c->horas_planificadas,
                        'horas_validadas' => $c->horas_validadas,
                    ];
                })->values(),
            ];
        });

        $total = $detalleEstudiantes->count();
        $enPracticas = $detalleEstudiantes->where('estado_practica', 'en_practicas')->count();
        $completados = $detalleEstudiantes->where('estado_practica', 'completado')->count();
        $sinPracticas = $detalleEstudiantes->where('estado_practica', 'sin_practicas')->count();

        $modulosQuery = ModuloFormativo::with(['plan.programa'])->where('estado', 'activo')->orderBy('numero_modulo');
        if ($moduloIdsFiltro) {
            $modulosQuery->whereIn('id_modulo', $moduloIdsFiltro);
        }
        $modulos = $modulosQuery->get();
        $porModulo = $modulos->map(function ($mod) use ($carpetas, $estadosEnPractica) {
            $carpetasMod = $carpetas->where('id_modulo', $mod->id_modulo);
            $haciendo = $carpetasMod->filter(function ($c) use ($estadosEnPractica) {
                return in_array($c->estado_carpeta, $estadosEnPractica, true);
            })->pluck('id_estudiante')->unique()->count();
            $aprobados = $carpetasMod->where('estado_carpeta', 'aprobada')->pluck('id_estudiante')->unique()->count();
            $totalMod = $carpetasMod->pluck('id_estudiante')->unique()->count();
            $programa = $mod->plan ? $mod->plan->programa : null;
            return [
                'id_modulo' => $mod->id_modulo,
                'id_programa' => $programa ? $programa->id_programa : null,
                'programa' => $programa ? $programa->nombre : null,
                'numero_modulo' => $mod->numero_modulo,
                'nombre_modulo' => $mod->nombre_modulo,
                'horas_requeridas' => $mod->horas_requeridas,
                'creditos' => $mod->creditos,
                'alumnos_en_practicas' => $haciendo,
                'alumnos_aprobados' => $aprobados,
                'alumnos_total' => $totalMod,
            ];
        })->values();

        $porPrograma = $porModulo->groupBy(function ($m) {
            return $m['id_programa'] ? ('p-' . $m['id_programa']) : 'sin-programa';
        })->map(function ($mods, $key) use ($carpetas, $estadosEnPractica) {
            $modsArr = $mods->values();
            $idsModulo = $modsArr->pluck('id_modulo')->all();
            $carpetasProg = $carpetas->whereIn('id_modulo', $idsModulo);
            $haciendo = $carpetasProg->filter(function ($c) use ($estadosEnPractica) {
                return in_array($c->estado_carpeta, $estadosEnPractica, true);
            })->pluck('id_estudiante')->unique()->count();
            $aprobados = $carpetasProg->where('estado_carpeta', 'aprobada')->pluck('id_estudiante')->unique()->count();
            $totalProg = $carpetasProg->pluck('id_estudiante')->unique()->count();
            $first = $modsArr->first();
            return [
                'id_programa' => $first['id_programa'] ?? null,
                'programa' => $first['programa'] ?? 'Sin programa',
                'alumnos_en_practicas' => $haciendo,
                'alumnos_aprobados' => $aprobados,
                'alumnos_con_carpeta' => $totalProg,
                'modulos' => $modsArr->values(),
            ];
        })->values();

        return response()->json([
            'resumen' => [
                'total_alumnos' => $total,
                'alumnos_en_practicas' => $enPracticas,
                'alumnos_completados' => $completados,
                'alumnos_sin_practicas' => $sinPracticas,
            ],
            'por_programa' => $porPrograma,
            'por_modulo' => $porModulo,
            'estudiantes' => $detalleEstudiantes->values(),
            'vista_supervisor' => $this->esSoloSupervisor() && !$this->esAdminOResponsable(),
        ]);
    }

    /**
     * Programas de estudio EFSRT (CRUD). Soporta 3 a 5 módulos formativos.
     */
    public function listarProgramas()
    {
        return response()->json(
            ProgramaEstudio::with(['planes' => function ($q) {
                $q->with(['modulos' => function ($m) { $m->orderBy('numero_modulo'); }])->orderByDesc('activo');
            }])->orderBy('nombre')->get()
        );
    }

    public function obtenerPrograma($id)
    {
        return response()->json(
            ProgramaEstudio::with(['planes.modulos.lineas'])->findOrFail($id)
        );
    }

    public function crearPrograma(Request $request)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $request->validate([
            'codigo' => 'required|string|max:30|unique:programas_estudio,codigo',
            'nombre' => 'required|string|max:255',
            'nivel' => 'nullable|string|max:100',
            'duracion_semestres' => 'nullable|integer|min:1|max:12',
            'estado' => 'nullable|in:activo,inactivo',
            'cantidad_modulos' => 'required|integer|min:1|max:5',
            'nombre_plan' => 'nullable|string|max:255',
            'anio_vigencia' => 'nullable|string|max:10',
            'modulos' => 'nullable|array',
            'modulos.*.nombre_modulo' => 'nullable|string|max:255',
            'modulos.*.horas_requeridas' => 'nullable|integer|min:1',
            'modulos.*.creditos' => 'nullable|integer|min:0',
            'modulos.*.semestres_referenciales' => 'nullable|string|max:50',
        ]);

        $programa = DB::transaction(function () use ($request) {
            $prog = ProgramaEstudio::create([
                'codigo' => $request->codigo,
                'nombre' => $request->nombre,
                'nivel' => $request->nivel ?: 'Profesional Técnico',
                'duracion_semestres' => $request->duracion_semestres ?: 6,
                'estado' => $request->estado ?: 'activo',
            ]);

            $plan = PlanEstudio::create([
                'id_programa' => $prog->id_programa,
                'nombre' => $request->nombre_plan ?: 'Malla Curricular Modular',
                'anio_vigencia' => $request->anio_vigencia ?: date('Y'),
                'activo' => true,
            ]);

            $cantidad = (int) $request->cantidad_modulos;
            $modulosInput = $request->input('modulos', []);
            $rangos = [1 => 'I - II', 2 => 'III - IV', 3 => 'V - VI', 4 => 'VII - VIII', 5 => 'IX - X'];
            for ($i = 1; $i <= $cantidad; $i++) {
                $m = $modulosInput[$i - 1] ?? [];
                ModuloFormativo::create([
                    'id_plan' => $plan->id_plan,
                    'numero_modulo' => $i,
                    'nombre_modulo' => $m['nombre_modulo'] ?? ('Módulo Formativo ' . $i),
                    'horas_requeridas' => $m['horas_requeridas'] ?? 240,
                    'creditos' => $m['creditos'] ?? 6,
                    'semestres_referenciales' => $m['semestres_referenciales'] ?? ($rangos[$i] ?? ''),
                    'estado' => 'activo',
                ]);
            }

            return $prog;
        });

        return response()->json([
            'message' => 'Programa de estudios creado correctamente.',
            'programa' => ProgramaEstudio::with(['planes.modulos'])->find($programa->id_programa),
        ], 201);
    }

    public function actualizarPrograma(Request $request, $id)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $prog = ProgramaEstudio::findOrFail($id);
        $request->validate([
            'codigo' => 'sometimes|required|string|max:30|unique:programas_estudio,codigo,' . $prog->id_programa . ',id_programa',
            'nombre' => 'sometimes|required|string|max:255',
            'nivel' => 'nullable|string|max:100',
            'duracion_semestres' => 'nullable|integer|min:1|max:12',
            'estado' => 'nullable|in:activo,inactivo',
        ]);
        $prog->update($request->only(['codigo', 'nombre', 'nivel', 'duracion_semestres', 'estado']));

        return response()->json([
            'message' => 'Programa de estudios actualizado.',
            'programa' => $prog->fresh(['planes.modulos']),
        ]);
    }

    public function agregarModuloPrograma(Request $request, $id)
    {
        if (!$this->esAdminOResponsable()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $prog = ProgramaEstudio::with(['planes' => fn($q) => $q->where('activo', true)->with('modulos')])->findOrFail($id);
        $plan = $prog->planes->first();
        if (!$plan) {
            return response()->json(['message' => 'El programa no tiene un plan activo.'], 422);
        }

        $actuales = $plan->modulos ? $plan->modulos->count() : 0;
        if ($actuales >= 5) {
            return response()->json(['message' => 'El programa ya tiene el máximo de 5 módulos formativos.'], 422);
        }

        $request->validate([
            'nombre_modulo' => 'required|string|max:255',
            'horas_requeridas' => 'nullable|integer|min:1',
            'creditos' => 'nullable|integer|min:0',
            'semestres_referenciales' => 'nullable|string|max:50',
        ]);

        $rangos = [1 => 'I - II', 2 => 'III - IV', 3 => 'V - VI', 4 => 'VII - VIII', 5 => 'IX - X'];
        $numero = $actuales + 1;
        $mod = ModuloFormativo::create([
            'id_plan' => $plan->id_plan,
            'numero_modulo' => $numero,
            'nombre_modulo' => $request->nombre_modulo,
            'horas_requeridas' => $request->horas_requeridas ?? 240,
            'creditos' => $request->creditos ?? 6,
            'semestres_referenciales' => $request->semestres_referenciales ?? ($rangos[$numero] ?? ''),
            'estado' => 'activo',
        ]);

        return response()->json([
            'message' => 'Módulo formativo agregado al programa.',
            'modulo' => $mod,
            'programa' => $prog->fresh(['planes.modulos']),
        ], 201);
    }
}
