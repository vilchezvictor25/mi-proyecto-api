<?php
namespace App\Http\Controllers;

use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SupervisorController extends Controller
{
    public function index() { return Supervisor::all(); }
    public function show($id) { return Supervisor::findOrFail($id); }
    public function store(Request $request) {
        $r = Supervisor::create($request->all());
        if (!empty($r->correo) && !User::where('email', $r->correo)->first()) {
            User::create([
                'name' => $r->nombres . ' ' . $r->apellidos,
                'email' => $r->correo,
                'password' => Hash::make('1234567'),
                'roles' => 'supervisor',
                'estado' => 'activo',
            ]);
        }
        return response()->json(["mensaje" => "Supervisor creado", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $s = Supervisor::findOrFail($id);
        $s->update($request->all());
        return response()->json(["mensaje" => "Supervisor actualizado", "resultado" => $s]);
    }
    public function destroy($id) {
        Supervisor::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Supervisor eliminado"]);
    }
}
