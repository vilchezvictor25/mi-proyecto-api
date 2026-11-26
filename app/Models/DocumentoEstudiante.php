<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentoEstudiante extends Model
{
    protected $table = 'documentos_estudiante';
    protected $primaryKey = 'id_documento_estudiante';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;

    public const ESTADOS = ['pendiente', 'revisado', 'observado', 'aprobado'];

    protected $fillable = [
        'id_estudiante',
        'id_modulo',
        'id_documento',
        'ruta_archivo',
        'nombre_original',
        'estado',
        'observaciones',
    ];

    protected $appends = ['archivo_url'];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class, 'id_estudiante', 'id_estudiante');
    }

    public function modulo()
    {
        return $this->belongsTo(Modulo::class, 'id_modulo', 'id_modulo');
    }

    public function documento()
    {
        return $this->belongsTo(Documento::class, 'id_documento', 'id_documento');
    }

    public function getArchivoUrlAttribute()
    {
        if (!$this->ruta_archivo) {
            return null;
        }
        return asset('storage/' . $this->ruta_archivo);
    }
}
