<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntregaRequisito extends Model
{
    protected $table = 'entregas_requisito';
    protected $primaryKey = 'id_entrega';

    protected $fillable = [
        'id_carpeta',
        'id_requisito',
        'ruta_archivo',
        'nombre_original',
        'estado',
        'observaciones',
        'evaluado_por',
        'fecha_evaluacion',
    ];

    protected $casts = [
        'fecha_evaluacion' => 'datetime',
    ];

    protected $appends = ['archivo_url'];

    public function carpeta()
    {
        return $this->belongsTo(CarpetaPractica::class, 'id_carpeta', 'id_carpeta');
    }

    public function requisito()
    {
        return $this->belongsTo(RequisitoEtapa::class, 'id_requisito', 'id_requisito');
    }

    public function evaluador()
    {
        return $this->belongsTo(User::class, 'evaluado_por', 'id');
    }

    public function getArchivoUrlAttribute()
    {
        if (!$this->ruta_archivo) {
            return null;
        }
        return asset('storage/' . $this->ruta_archivo);
    }
}
