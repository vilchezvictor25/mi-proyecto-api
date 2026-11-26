<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    protected $table = 'estudiantes';
    protected $primaryKey = 'id_estudiante';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = [
        'user_id',
        'id_programa',
        'id_plan',
        'semestre_actual',
        'codigo_estudiante',
        'nombres',
        'apellidos',
        'correo',
        'telefono',
        'dni',
        'estado',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function programa()
    {
        return $this->belongsTo(ProgramaEstudio::class, 'id_programa', 'id_programa');
    }

    public function plan()
    {
        return $this->belongsTo(PlanEstudio::class, 'id_plan', 'id_plan');
    }

    public function carpetasPractica()
    {
        return $this->hasMany(CarpetaPractica::class, 'id_estudiante', 'id_estudiante');
    }

    public function modulos()
    {
        return $this->hasMany(Modulo::class, 'id_estudiante', 'id_estudiante');
    }

    public function documentos()
    {
        return $this->hasMany(DocumentoEstudiante::class, 'id_estudiante', 'id_estudiante');
    }
}
