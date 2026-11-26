<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequisitoEtapa extends Model
{
    protected $table = 'requisitos_etapa';
    protected $primaryKey = 'id_requisito';

    protected $fillable = [
        'etapa',
        'titulo',
        'descripcion',
        'obligatorio',
        'solo_regularizacion',
        'formato_permitido',
        'plantilla_url',
        'orden',
        'estado',
    ];

    protected $casts = [
        'obligatorio' => 'boolean',
        'solo_regularizacion' => 'boolean',
        'orden' => 'integer',
    ];
}
