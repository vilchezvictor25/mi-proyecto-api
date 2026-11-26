<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineaPractica extends Model
{
    protected $table = 'lineas_practica';
    protected $primaryKey = 'id_linea';

    protected $fillable = [
        'id_modulo',
        'nombre_linea',
        'descripcion',
        'estado',
    ];

    public function modulo()
    {
        return $this->belongsTo(ModuloFormativo::class, 'id_modulo', 'id_modulo');
    }
}
