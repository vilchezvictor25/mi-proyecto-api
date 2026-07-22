<?php
namespace App\Http\Controllers;

use App\Models\Encargado;
use Illuminate\Http\Request;

class EncargadoController extends Controller
{
    public function index() { return Encargado::all(); }
    public function show($id) { return Encargado::findOrFail($id); }
    public function store(Request $request) {
        $r = Encargado::create($request->all());
        return response()->json(["mensaje" => "Encargado creado", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $e = Encargado::findOrFail($id);
        $e->update($request->all());
        return response()->json(["mensaje" => "Encargado actualizado", "resultado" => $e]);
    }
    public function destroy($id) {
        Encargado::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Encargado eliminado"]);
    }
}
