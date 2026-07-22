<?php
namespace App\Http\Controllers;

use App\Models\Modulo;
use Illuminate\Http\Request;

class ModuloController extends Controller
{
    public function index() { return Modulo::all(); }
    public function show($id) { return Modulo::findOrFail($id); }
    public function store(Request $request) {
        $r = Modulo::create($request->all());
        return response()->json(["mensaje" => "Módulo creado", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $m = Modulo::findOrFail($id);
        $m->update($request->all());
        return response()->json(["mensaje" => "Módulo actualizado", "resultado" => $m]);
    }
    public function destroy($id) {
        Modulo::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Módulo eliminado"]);
    }
}
