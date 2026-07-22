<?php
namespace App\Http\Controllers;

use App\Models\Carpeta;
use Illuminate\Http\Request;

class CarpetaController extends Controller
{
    public function index() { return Carpeta::all(); }
    public function show($id) { return Carpeta::findOrFail($id); }
    public function store(Request $request) {
        $r = Carpeta::create($request->all());
        return response()->json(["mensaje" => "Carpeta creada", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $c = Carpeta::findOrFail($id);
        $c->update($request->all());
        return response()->json(["mensaje" => "Carpeta actualizada", "resultado" => $c]);
    }
    public function destroy($id) {
        Carpeta::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Carpeta eliminada"]);
    }
}
