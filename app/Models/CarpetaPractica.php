<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarpetaPractica extends Model
{
    protected $table = 'carpetas_practica';
    protected $primaryKey = 'id_carpeta';

    public const ESTADOS = [
        'solicitada',             // Pago registrado y solicitud enviada
        'en_tramite',             // Revisada y en trámite de validación
        'aprobada_para_iniciar',  // Validada, lista para iniciar horas
        'en_curso',               // Estudiante ejecutando las prácticas
        'culminada',              // Concluyó horas, entregando documentos finales
        'aprobada',               // Práctica 100% aprobada con acta final
        'observada',              // Observaciones en trámite o documentos
        'desaprobada',            // Desaprobada
    ];

    protected $fillable = [
        'id_estudiante',
        'id_modulo',
        'id_linea',
        'id_periodo',
        'id_supervisor',
        'id_empresa',
        'nro_comprobante_carpeta',
        'ruta_comprobante',
        'estado_carpeta',
        'es_regularizacion',
        'observaciones_solicitud',
        'fecha_solicitud',
        'fecha_inicio',
        'fecha_fin',
        'horario_practicas',
        'horas_planificadas',
        'horas_validadas',
        'nota_final',
        'acta_observaciones',
    ];

    protected $casts = [
        'fecha_solicitud' => 'date',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'horas_planificadas' => 'integer',
        'horas_validadas' => 'integer',
        'nota_final' => 'float',
        'es_regularizacion' => 'boolean',
    ];

    protected $appends = ['comprobante_url'];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class, 'id_estudiante', 'id_estudiante');
    }

    public function modulo()
    {
        return $this->belongsTo(ModuloFormativo::class, 'id_modulo', 'id_modulo');
    }

    public function linea()
    {
        return $this->belongsTo(LineaPractica::class, 'id_linea', 'id_linea');
    }

    public function periodo()
    {
        return $this->belongsTo(PeriodoAcademico::class, 'id_periodo', 'id_periodo');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'id_supervisor', 'id');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function entregas()
    {
        return $this->hasMany(EntregaRequisito::class, 'id_carpeta', 'id_carpeta');
    }

    public function supervisiones()
    {
        return $this->hasMany(SupervisionPractica::class, 'id_carpeta', 'id_carpeta')->orderByDesc('fecha_visita')->orderByDesc('id_supervision');
    }

    public function getComprobanteUrlAttribute()
    {
        if (!$this->ruta_comprobante) {
            return null;
        }
        return asset('storage/' . $this->ruta_comprobante);
    }
}
