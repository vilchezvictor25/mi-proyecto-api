<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsignacionSupervisor extends Model
{
    protected $table = 'asignaciones_supervisor';
    protected $primaryKey = 'id_asignacion';

    protected $fillable = [
        'id_periodo',
        'id_modulo',
        'user_id',
        'fecha_asignacion',
        'estado',
    ];

    public function periodo()
    {
        return $this->belongsTo(PeriodoAcademico::class, 'id_periodo', 'id_periodo');
    }

    public function modulo()
    {
        return $this->belongsTo(ModuloFormativo::class, 'id_modulo', 'id_modulo');
    }

    public function docente()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
