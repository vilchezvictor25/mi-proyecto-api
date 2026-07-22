<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresas';
    protected $primaryKey = 'id_empresa';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['id_carpeta', 'ruc', 'razon_social', 'sector_economico', 'direccion', 'ciudad', 'telefono_empresa'];
}
