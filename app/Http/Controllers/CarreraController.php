<?php
namespace App\Http\Controllers;

use App\Models\Carrera;
use Illuminate\Http\Request;

class CarreraController extends Controller
{
    public function index() { return Carrera::all(); }
    public function show($id) { return Carrera::findOrFail($id); }
    public function store(Request $request) {
        $r = Carrera::create($request->all());
        return response()->json(["mensaje" => "Carrera creada", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $c = Carrera::findOrFail($id);
        $c->update($request->all());
        return response()->json(["mensaje" => "Carrera actualizada", "resultado" => $c]);
    }
    public function destroy($id) {
        Carrera::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Carrera eliminada"]);
    }
}
