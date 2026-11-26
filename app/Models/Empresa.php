<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresas';
    protected $primaryKey = 'id_empresa';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = [
        'id_carpeta',
        'ruc',
        'razon_social',
        'sector_economico',
        'direccion',
        'ciudad',
        'telefono_empresa',
        'tiene_convenio',
        'estado_convenio',
        'fecha_convenio_inicio',
        'fecha_convenio_fin',
        'contacto_nombre',
        'contacto_telefono',
        'contacto_correo',
        'registrado_por_estudiante_id',
    ];

    protected $casts = [
        'tiene_convenio' => 'boolean',
        'fecha_convenio_inicio' => 'date',
        'fecha_convenio_fin' => 'date',
    ];

    public function carpetasPractica()
    {
        return $this->hasMany(CarpetaPractica::class, 'id_empresa', 'id_empresa');
    }

    public function estudianteRegistrador()
    {
        return $this->belongsTo(Estudiante::class, 'registrado_por_estudiante_id', 'id_estudiante');
    }
}
