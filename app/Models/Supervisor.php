<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supervisor extends Model
{
    protected $table = 'supervisores';
    protected $primaryKey = 'id_supervisor';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;
    protected $fillable = ['user_id', 'codigo_supervisor', 'nombres', 'apellidos', 'correo', 'telefono', 'dni', 'estado'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
