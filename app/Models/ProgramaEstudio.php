<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramaEstudio extends Model
{
    protected $table = 'programas_estudio';
    protected $primaryKey = 'id_programa';

    protected $fillable = [
        'codigo',
        'nombre',
        'nivel',
        'duracion_semestres',
        'estado',
    ];

    public function planes()
    {
        return $this->hasMany(PlanEstudio::class, 'id_programa', 'id_programa');
    }

    public function estudiantes()
    {
        return $this->hasMany(Estudiante::class, 'id_programa', 'id_programa');
    }
}
