<?php
namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\Request;

class EmpresaController extends Controller
{
    public function index() { return Empresa::all(); }
    public function show($id) { return Empresa::findOrFail($id); }
    public function store(Request $request) {
        $r = Empresa::create($request->all());
        return response()->json(["mensaje" => "Empresa creada", "resultado" => $r]);
    }
    public function update(Request $request, $id) {
        $e = Empresa::findOrFail($id);
        $e->update($request->all());
        return response()->json(["mensaje" => "Empresa actualizada", "resultado" => $e]);
    }
    public function destroy($id) {
        Empresa::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Empresa eliminada"]);
    }
}
