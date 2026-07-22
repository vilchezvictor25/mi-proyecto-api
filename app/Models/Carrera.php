<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrera extends Model
{
    protected $table = 'carreras';
    protected $primaryKey = 'id_carrera';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['nombre_carrera', 'duracion', 'estado'];
}
