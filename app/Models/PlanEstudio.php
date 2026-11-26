<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanEstudio extends Model
{
    protected $table = 'planes_estudio';
    protected $primaryKey = 'id_plan';

    protected $fillable = [
        'id_programa',
        'nombre',
        'anio_vigencia',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function programa()
    {
        return $this->belongsTo(ProgramaEstudio::class, 'id_programa', 'id_programa');
    }

    public function modulos()
    {
        return $this->hasMany(ModuloFormativo::class, 'id_plan', 'id_plan')->orderBy('numero_modulo');
    }
}
