<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Documento extends Model
{
    protected $table = 'documentos';
    protected $primaryKey = 'id_documento';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['titulo', 'descripcion', 'archivo_url', 'estado'];

    public function entregas()
    {
        return $this->hasMany(DocumentoEstudiante::class, 'id_documento', 'id_documento');
    }
}
