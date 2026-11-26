<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\Supervisor;
use App\Models\User;

class AccesosController extends Controller
{
    /**
     * Panel de accesos (solo admin/responsable): muestra estado de credenciales
     * para estudiantes y supervisores. Las contraseñas no se exponen (hash).
     */
    public function index()
    {
        $estudiantes = Estudiante::with(['programa', 'user:id,name,email,roles,estado'])
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get()
            ->map(function ($e) {
                $user = $e->user;
                $correoAcceso = $user?->email ?? $e->correo;
                $tieneAcceso = (bool) $e->user_id && (bool) $user;
                return [
                    'tipo' => 'estudiante',
                    'id' => $e->id_estudiante,
                    'codigo' => $e->codigo_estudiante,
                    'nombres' => $e->nombres,
                    'apellidos' => $e->apellidos,
                    'dni' => $e->dni,
                    'correo_registro' => $e->correo,
                    'correo_acceso' => $correoAcceso,
                    'programa' => $e->programa?->nombre,
                    'estado_registro' => $e->estado,
                    'tiene_acceso' => $tieneAcceso,
                    'user_id' => $e->user_id,
                    'user_estado' => $user?->estado,
                    'user_roles' => $user?->roles,
                    'ruta_editar' => "/estudiantes/{$e->id_estudiante}",
                ];
            });

        $supervisores = Supervisor::with(['user:id,name,email,roles,estado'])
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get()
            ->map(function ($s) {
                $user = $s->user;
                $correoAcceso = $user?->email ?? $s->correo;
                $tieneAcceso = (bool) $s->user_id && (bool) $user;
                return [
                    'tipo' => 'supervisor',
                    'id' => $s->id_supervisor,
                    'codigo' => $s->codigo_supervisor,
                    'nombres' => $s->nombres,
                    'apellidos' => $s->apellidos,
                    'dni' => $s->dni,
                    'correo_registro' => $s->correo,
                    'correo_acceso' => $correoAcceso,
                    'programa' => null,
                    'estado_registro' => $s->estado,
                    'tiene_acceso' => $tieneAcceso,
                    'user_id' => $s->user_id,
                    'user_estado' => $user?->estado,
                    'user_roles' => $user?->roles,
                    'ruta_editar' => "/supervisor/{$s->id_supervisor}",
                ];
            });

        return response()->json([
            'resumen' => [
                'estudiantes_total' => $estudiantes->count(),
                'estudiantes_con_acceso' => $estudiantes->where('tiene_acceso', true)->count(),
                'estudiantes_sin_acceso' => $estudiantes->where('tiene_acceso', false)->count(),
                'supervisores_total' => $supervisores->count(),
                'supervisores_con_acceso' => $supervisores->where('tiene_acceso', true)->count(),
                'supervisores_sin_acceso' => $supervisores->where('tiene_acceso', false)->count(),
            ],
            'estudiantes' => $estudiantes->values(),
            'supervisores' => $supervisores->values(),
        ]);
    }
}
