<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuloFormativo extends Model
{
    protected $table = 'modulos_formativos';
    protected $primaryKey = 'id_modulo';

    protected $fillable = [
        'id_plan',
        'numero_modulo',
        'nombre_modulo',
        'horas_requeridas',
        'creditos',
        'semestres_referenciales',
        'estado',
    ];

    public function plan()
    {
        return $this->belongsTo(PlanEstudio::class, 'id_plan', 'id_plan');
    }

    public function lineas()
    {
        return $this->hasMany(LineaPractica::class, 'id_modulo', 'id_modulo');
    }

    public function asignaciones()
    {
        return $this->hasMany(AsignacionSupervisor::class, 'id_modulo', 'id_modulo');
    }
}
