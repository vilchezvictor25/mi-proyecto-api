<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Encargado extends Model
{
    protected $table = 'encargados';
    protected $primaryKey = 'id_encargado';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['codigo_encargado', 'nombres', 'apellidos', 'correo', 'telefono', 'dni', 'empresa', 'cargo', 'estado'];
}
