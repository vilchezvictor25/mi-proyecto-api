<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupervisionPractica extends Model
{
    protected $table = 'supervisiones_practica';
    protected $primaryKey = 'id_supervision';

    protected $fillable = [
        'id_carpeta',
        'user_id',
        'fecha_visita',
        'responsable_empresa',
        'cargo_responsable',
        'observaciones',
        'ruta_ficha',
        'nombre_ficha',
        'ruta_foto',
        'nombre_foto',
    ];

    protected $casts = [
        'fecha_visita' => 'date',
    ];

    protected $appends = ['ficha_url', 'foto_url'];

    public function carpeta()
    {
        return $this->belongsTo(CarpetaPractica::class, 'id_carpeta', 'id_carpeta');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getFichaUrlAttribute()
    {
        if (!$this->ruta_ficha) return null;
        return asset('storage/' . $this->ruta_ficha);
    }

    public function getFotoUrlAttribute()
    {
        if (!$this->ruta_foto) return null;
        return asset('storage/' . $this->ruta_foto);
    }
}
