<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Modulo extends Model
{
    protected $table = 'modulos';
    protected $primaryKey = 'id_modulo';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['id_estudiante', 'numero_modulo', 'nombre_modulo', 'nota_final', 'fecha_inicio', 'fecha_fin', 'estado'];
}
