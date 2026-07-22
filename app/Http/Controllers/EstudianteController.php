<?php
namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EstudianteController extends Controller
{
    public function index() { return Estudiante::all(); }
    public function show($id) { return Estudiante::findOrFail($id); }
    public function store(Request $request) {
        $r = Estudiante::create($request->all());
        if (!empty($r->correo) && !User::where('email', $r->correo)->first()) {
            User::create([
                'name' => $r->nombres . ' ' . $r->apellidos,
                'email' => $r->correo,
                'password' => Hash::make('1234567'),
                'roles' => 'estudiante',
                'estado' => 'activo',
            ]);
        }
        return response()->json(["mensaje" => "Estudiante creado", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $e = Estudiante::findOrFail($id);
        $e->update($request->all());
        return response()->json(["mensaje" => "Estudiante actualizado", "resultado" => $e]);
    }
    public function destroy($id) {
        $e = Estudiante::findOrFail($id);
        if (!empty($e->correo)) User::where('email', $e->correo)->where('roles', 'estudiante')->delete();
        $e->delete();
        return response()->json(["mensaje" => "Estudiante eliminado"]);
    }
}
