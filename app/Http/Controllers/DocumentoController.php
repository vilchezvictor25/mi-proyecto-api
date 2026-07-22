<?php
namespace App\Http\Controllers;

use App\Models\Documento;
use Illuminate\Http\Request;

class DocumentoController extends Controller
{
    public function index() { return Documento::all(); }
    public function show($id) { return Documento::findOrFail($id); }
    public function store(Request $request) {
        $r = Documento::create($request->all());
        return response()->json(["mensaje" => "Documento creado", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $d = Documento::findOrFail($id);
        $d->update($request->all());
        return response()->json(["mensaje" => "Documento actualizado", "resultado" => $d]);
    }
    public function destroy($id) {
        Documento::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Documento eliminado"]);
    }
}
