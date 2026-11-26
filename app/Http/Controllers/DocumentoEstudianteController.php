<?php
namespace App\Http\Controllers;

use App\Models\CarpetaPractica;
use App\Models\Documento;
use App\Models\DocumentoEstudiante;
use App\Models\Estudiante;
use App\Models\Modulo;
use App\Models\ModuloFormativo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentoEstudianteController extends Controller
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
        $efectivo = min($upload, max(256, $post - 256), 51200);
        return max(256, $efectivo);
    }

    private function estudianteDeUsuario()
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }
        return Estudiante::where('user_id', $user->id)->first();
    }

    private function esSupervisorOAdmin()
    {
        $rol = auth()->user()->roles ?? null;
        return in_array($rol, ['supervisor', 'admin', 'responsable_efsrt']);
    }

    private function responderError(string $mensaje, int $status)
    {
        return response()->json(['message' => $mensaje], $status);
    }

    public function getMisDocumentos()
    {
        $estudiante = $this->estudianteDeUsuario();
        if (!$estudiante) {
            return $this->responderError('Estudiante no encontrado para este usuario', 404);
        }

        $documentos = DocumentoEstudiante::with(['documento', 'modulo'])
            ->where('id_estudiante', $estudiante->id_estudiante)
            ->orderBy('id_modulo')
            ->get();

        $catalogo = Documento::where('estado', 'activo')->orderBy('id_documento')->get();

        return response()->json([
            'estudiante' => $estudiante,
            'modulos' => Modulo::where('id_estudiante', $estudiante->id_estudiante)->orderBy('numero_modulo')->get(),
            'catalogo' => $catalogo,
            'documentos' => $documentos,
        ]);
    }

    public function getDocumentosPorEstudiante($estudiante_id)
    {
        if (!$this->esSupervisorOAdmin()) {
            return $this->responderError('No autorizado', 403);
        }

        $estudiante = Estudiante::find($estudiante_id);
        if (!$estudiante) {
            return $this->responderError('Estudiante no encontrado', 404);
        }

        $documentos = DocumentoEstudiante::with(['documento', 'modulo'])
            ->where('id_estudiante', $estudiante->id_estudiante)
            ->orderBy('id_modulo')
            ->get();

        $catalogo = Documento::where('estado', 'activo')->orderBy('id_documento')->get();

        return response()->json([
            'estudiante' => $estudiante,
            'modulos' => Modulo::where('id_estudiante', $estudiante->id_estudiante)->orderBy('numero_modulo')->get(),
            'catalogo' => $catalogo,
            'documentos' => $documentos,
        ]);
    }

    public function listaEstudiantes(Request $request)
    {
        if (!$this->esSupervisorOAdmin()) {
            return $this->responderError('No autorizado', 403);
        }

        $query = Estudiante::with(['programa', 'plan.modulos']);
        if ($request->filled('buscar')) {
            $q = $request->input('buscar');
            $query->where(function ($w) use ($q) {
                $w->where('nombres', 'like', "%$q%")
                    ->orWhere('apellidos', 'like', "%$q%")
                    ->orWhere('codigo_estudiante', 'like', "%$q%")
                    ->orWhere('correo', 'like', "%$q%")
                    ->orWhere('dni', 'like', "%$q%");
            });
        }

        $estudiantes = $query->orderBy('apellidos')->orderBy('nombres')->get();
        $ids = $estudiantes->pluck('id_estudiante')->all();
        $carpetasPorEst = CarpetaPractica::with(['modulo'])
            ->whereIn('id_estudiante', $ids)
            ->orderByDesc('id_carpeta')
            ->get()
            ->groupBy('id_estudiante');
        $estadosEnPractica = ['solicitada', 'en_tramite', 'aprobada_para_iniciar', 'en_curso', 'culminada'];

        $romanMap = ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'V'=>5,'VI'=>6,'VII'=>7,'VIII'=>8,'IX'=>9,'X'=>10];
        $estudiantes->each(function ($est) use ($romanMap, $carpetasPorEst, $estadosEnPractica) {
            $sem = max(1, (int) ($est->semestre_actual ?? 1));
            $modulosPlan = collect();
            if ($est->plan && $est->plan->modulos) {
                $modulosPlan = $est->plan->modulos;
            } elseif ($est->id_plan) {
                $modulosPlan = ModuloFormativo::where('id_plan', $est->id_plan)->orderBy('numero_modulo')->get();
            }

            $moduloActual = null;
            foreach ($modulosPlan as $m) {
                $ref = strtoupper((string) ($m->semestres_referenciales ?? ''));
                if (preg_match_all('/(X|IX|IV|V?I{0,3})/i', str_replace(' ', '', $ref), $matches)) {
                    $nums = [];
                    foreach ($matches[1] as $tok) {
                        $tok = strtoupper($tok);
                        if ($tok !== '' && isset($romanMap[$tok])) $nums[] = $romanMap[$tok];
                    }
                    if (count($nums) >= 2 && $sem >= min($nums) && $sem <= max($nums)) {
                        $moduloActual = $m; break;
                    }
                    if (count($nums) === 1 && $sem === $nums[0]) {
                        $moduloActual = $m; break;
                    }
                }
            }
            if (!$moduloActual && $modulosPlan->count() > 0) {
                $count = $modulosPlan->count();
                $span = (int) ($est->programa->duracion_semestres ?? 0);
                if ($span <= 0) $span = $count; // fallback: 1 semestre por módulo
                $idx = min($count - 1, max(0, (int) floor(($sem - 1) * $count / max(1, $span))));
                $moduloActual = $modulosPlan->values()->get($idx);
            }

            $est->setAttribute('modulo_actual', $moduloActual ? [
                'id_modulo' => $moduloActual->id_modulo,
                'numero_modulo' => $moduloActual->numero_modulo,
                'nombre_modulo' => $moduloActual->nombre_modulo,
            ] : null);

            $susCarpetas = $carpetasPorEst->get($est->id_estudiante, collect());
            $activa = $susCarpetas->first(fn($c) => in_array($c->estado_carpeta, $estadosEnPractica, true));
            $aprobada = $susCarpetas->first(fn($c) => $c->estado_carpeta === 'aprobada');
            $referencia = $activa ?: $aprobada ?: $susCarpetas->first();
            $estadoPractica = 'sin_practicas';
            if ($activa) $estadoPractica = 'en_practicas';
            elseif ($aprobada) $estadoPractica = 'completado';
            elseif ($referencia) $estadoPractica = 'con_registro';
            $est->setAttribute('estado_practica', $estadoPractica);
            $est->setAttribute('estado_practica_detalle', $referencia ? [
                'estado_carpeta' => $referencia->estado_carpeta,
                'modulo' => $referencia->modulo ? ('M' . $referencia->modulo->numero_modulo . ': ' . $referencia->modulo->nombre_modulo) : null,
            ] : null);

            if ($est->relationLoaded('plan') && $est->plan) {
                $est->plan->unsetRelation('modulos');
            }
        });

        return $estudiantes;
    }

    public function uploadDocumento(Request $request)
    {
        $estudiante = $this->estudianteDeUsuario();
        if (!$estudiante) {
            return $this->responderError('Estudiante no encontrado para este usuario', 404);
        }

        $maxKb = $this->limiteSubidaKb();
        $maxMb = max(1, (int) floor($maxKb / 1024));

        if (!$request->hasFile('archivo') && isset($_FILES['archivo'])) {
            $code = $_FILES['archivo']['error'] ?? null;
            if (in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return $this->responderError("El archivo supera el límite actual del servidor ({$maxMb} MB). Para permitir hasta 50 MB, aumenta upload_max_filesize y post_max_size en PHP.", 422);
            }
            if ((int) $code === 6) {
                if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
                return $this->responderError('PHP no pudo crear el archivo temporal de subida (error 6: falta carpeta temporal). En Herd configura upload_tmp_dir en php.ini con una carpeta existente y con permisos (ej. AppData\\Local\\Temp) y reinicia PHP/Herd.', 422);
            }
            if ($code !== null && $code !== UPLOAD_ERR_OK) {
                return $this->responderError('No se pudo recibir el archivo (error de carga ' . $code . '). Verifica formato y tamaño permitido por el servidor.', 422);
            }
        }

        $request->validate(
            [
                'id_documento' => 'required|exists:documentos,id_documento',
                'archivo' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:' . $maxKb,
            ],
            [
                'archivo.required' => "No se recibió ningún archivo. Verifica el formato y el límite actual del servidor ({$maxMb} MB).",
                'archivo.file' => 'El valor enviado no es un archivo válido.',
                'archivo.mimes' => 'El formato del archivo no es válido. Solo se permiten PDF, JPG, JPEG, PNG, DOC y DOCX.',
                'archivo.max' => "El archivo supera el límite permitido ({$maxMb} MB en este servidor).",
                'id_documento.required' => 'Falta el identificador del tipo de documento.',
                'id_documento.exists' => 'El tipo de documento especificado no existe.',
            ]
        );

        $id_documento = $request->input('id_documento');
        $id_modulo = $request->input('id_modulo') ?: null;

        $entrega = DocumentoEstudiante::where('id_estudiante', $estudiante->id_estudiante)
            ->where('id_documento', $id_documento)
            ->where('id_modulo', $id_modulo)
            ->first();

        if ($entrega) {
            if (in_array($entrega->estado, ['aprobado', 'revisado'])) {
                return $this->responderError('No puedes reemplazar un documento ' . $entrega->estado, 403);
            }
        }

        try {
            $file = $request->file('archivo');
            $nombreOriginal = $file->getClientOriginalName();
            if (function_exists('mb_substr')) $nombreOriginal = mb_substr($nombreOriginal, 0, 250);
            else $nombreOriginal = substr($nombreOriginal, 0, 250);

            $estadoActual = $entrega?->estado;
            $obsActual = $entrega?->observaciones;
            $rutaAnterior = $entrega?->ruta_archivo;

            $ruta = $file->store('documentos/' . $estudiante->id_estudiante, 'public');
            if (!$ruta) {
                return $this->responderError('No se pudo guardar el archivo. Verifica permisos de escritura en storage/app/public.', 500);
            }
            $ruta = substr((string) $ruta, 0, 250);

            $entrega = DocumentoEstudiante::updateOrCreate(
                [
                    'id_estudiante' => $estudiante->id_estudiante,
                    'id_documento' => $id_documento,
                    'id_modulo' => $id_modulo,
                ],
                [
                    'ruta_archivo' => $ruta,
                    'nombre_original' => $nombreOriginal,
                    'estado' => $estadoActual === 'observado' ? 'pendiente' : ($estadoActual ?? 'pendiente'),
                    'observaciones' => $estadoActual === 'observado' ? null : $obsActual,
                ]
            );

            if ($rutaAnterior && $rutaAnterior !== $ruta) {
                Storage::disk('public')->delete($rutaAnterior);
            }

            return response()->json(['message' => 'Documento subido correctamente', 'documento' => $entrega->load(['documento', 'modulo'])]);
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::error('Error BD al subir documento legacy', ['error' => $e->getMessage(), 'estudiante' => $estudiante->id_estudiante]);
            return $this->responderError('Error de base de datos al guardar el documento. Detalle: ' . $e->getMessage(), 500);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error al subir documento legacy', ['error' => $e->getMessage(), 'estudiante' => $estudiante->id_estudiante]);
            return $this->responderError('Error al guardar el archivo: ' . $e->getMessage(), 500);
        }
    }

    public function deleteDocumento($id)
    {
        $estudiante = $this->estudianteDeUsuario();
        if (!$estudiante) {
            return $this->responderError('Estudiante no encontrado para este usuario', 404);
        }

        $entrega = DocumentoEstudiante::find($id);
        if (!$entrega) {
            return $this->responderError('Entrega no encontrada', 404);
        }
        if ($entrega->id_estudiante !== $estudiante->id_estudiante) {
            return $this->responderError('No autorizado', 403);
        }
        if ($entrega->estado === 'aprobado') {
            return $this->responderError('No puedes eliminar un documento aprobado', 403);
        }

        if ($entrega->ruta_archivo) {
            Storage::disk('public')->delete($entrega->ruta_archivo);
        }
        $entrega->update(['ruta_archivo' => null, 'nombre_original' => null, 'estado' => 'pendiente', 'observaciones' => null]);

        return response()->json(['message' => 'Documento eliminado']);
    }

    public function evaluarDocumento(Request $request, $id)
    {
        if (!$this->esSupervisorOAdmin()) {
            return $this->responderError('No autorizado', 403);
        }

        $request->validate([
            'estado' => 'required|in:pendiente,revisado,observado,aprobado',
        ]);

        $entrega = DocumentoEstudiante::find($id);
        if (!$entrega) {
            return $this->responderError('Entrega no encontrada', 404);
        }

        $entrega->estado = $request->input('estado');
        if ($request->has('observaciones')) {
            $entrega->observaciones = $request->input('observaciones');
        }
        $entrega->save();

        return response()->json(['message' => 'Documento evaluado', 'documento' => $entrega->load(['documento', 'modulo'])]);
    }

    public function asegurarEntregas($estudiante_id)
    {
        if (!$this->esSupervisorOAdmin()) {
            return $this->responderError('No autorizado', 403);
        }

        $estudiante = Estudiante::find($estudiante_id);
        if (!$estudiante) {
            return $this->responderError('Estudiante no encontrado', 404);
        }

        $catalogo = Documento::where('estado', 'activo')->get();
        $modulos = Modulo::where('id_estudiante', $estudiante->id_estudiante)->get();

        $creados = 0;
        foreach ($modulos as $modulo) {
            foreach ($catalogo as $doc) {
                $existe = DocumentoEstudiante::where('id_estudiante', $estudiante->id_estudiante)
                    ->where('id_modulo', $modulo->id_modulo)
                    ->where('id_documento', $doc->id_documento)
                    ->first();
                if (!$existe) {
                    DocumentoEstudiante::create([
                        'id_estudiante' => $estudiante->id_estudiante,
                        'id_modulo' => $modulo->id_modulo,
                        'id_documento' => $doc->id_documento,
                        'estado' => 'pendiente',
                    ]);
                    $creados++;
                }
            }
        }

        $documentos = DocumentoEstudiante::with(['documento', 'modulo'])
            ->where('id_estudiante', $estudiante->id_estudiante)
            ->get();

        return response()->json([
            'message' => $creados . ' filas creadas',
            'estudiante' => $estudiante,
            'modulos' => $modulos,
            'catalogo' => $catalogo,
            'documentos' => $documentos,
        ]);
    }
}
