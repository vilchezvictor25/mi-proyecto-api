<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    protected $table = 'estudiantes';
    protected $primaryKey = 'id_estudiante';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['codigo_estudiante', 'nombres', 'apellidos', 'correo', 'telefono', 'dni', 'estado'];
}
