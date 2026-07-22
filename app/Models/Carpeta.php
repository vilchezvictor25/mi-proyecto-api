<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carpeta extends Model
{
    protected $table = 'carpetas';
    protected $primaryKey = 'id_carpeta';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['id_documento', 'id_supervisor', 'horas_acumuladas', 'horas_requeridas', 'fecha_inicio_practicas', 'fecha_fin_practicas', 'estado_general'];
}
