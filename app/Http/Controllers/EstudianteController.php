<?php
namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Http\Request;
class EstudianteController extends Controller
{
    public function index() { return Estudiante::with(['programa', 'plan'])->orderBy('apellidos')->orderBy('nombres')->get(); }
    public function show($id) { return Estudiante::with(['programa', 'plan'])->findOrFail($id); }
    public function store(Request $request) {
        $request->validate([
            'correo' => 'nullable|email|max:255',
            'password_acceso' => 'nullable|string|min:8|max:100',
        ], [
            'password_acceso.min' => 'La contraseña de acceso debe tener al menos 8 caracteres.',
        ]);
        $passwordAsignada = $request->input('password_acceso', $request->input('password'));
        if (!empty($request->correo) && empty($passwordAsignada)) {
            return response()->json(['message' => 'Como administrador, debes asignar una contraseña de acceso para el correo del estudiante.'], 422);
        }

        $datos = $request->except(['password_acceso', 'password', 'password_confirmation']);
        $r = Estudiante::create($datos);
        $credenciales = null;
        if (!empty($r->correo)) {
            $user = User::where('email', $r->correo)->first();
            if (!$user) {
                $claveInicial = !empty($passwordAsignada) ? (string) $passwordAsignada : ((isset($r->dni) && preg_match('/^[A-Za-z0-9]{6,20}$/', (string) $r->dni)) ? (string) $r->dni : '1234567');
                $user = User::create([
                    'name' => trim($r->nombres . ' ' . $r->apellidos),
                    'email' => $r->correo,
                    'password' => $claveInicial,
                    'roles' => 'estudiante',
                    'estado' => 'activo',
                ]);
                $credenciales = ['email' => $r->correo, 'clave_inicial' => $claveInicial, 'nota' => 'Credenciales asignadas por el administrador. El estudiante puede cambiar su contraseña después de ingresar.'];
            } elseif (!$r->user_id) {
                // Vincula usuario existente sin modificar su contraseña.
                $credenciales = ['email' => $r->correo, 'clave_inicial' => '(usa la contraseña ya registrada para este correo)', 'nota' => 'Ya existía un usuario con este correo; se vinculó al estudiante.'];
            }
            if ($user && !$r->user_id) {
                $r->update(['user_id' => $user->id]);
            }
        }
        $resp = ["mensaje" => "Estudiante creado", "resultado" => $r->fresh(['programa','plan'])];
        if ($credenciales) $resp['credenciales_acceso'] = $credenciales;
        return response()->json($resp);
    }
    public function update(Request $request, $id) {
        $e = Estudiante::findOrFail($id);
        $request->validate([
            'correo' => 'nullable|email|max:255',
            'password_acceso' => 'nullable|string|min:8|max:100',
        ], [
            'password_acceso.min' => 'La contraseña de acceso debe tener al menos 8 caracteres.',
        ]);
        $passwordAsignada = $request->input('password_acceso', $request->input('password'));
        $correo = $request->has('correo') ? $request->input('correo') : $e->correo;
        $datos = $request->except(['password_acceso', 'password', 'password_confirmation']);
        $e->update($datos);
        $e->refresh();

        $credenciales = null;
        $correoFinal = $e->correo;
        $user = null;
        if ($e->user_id) {
            $user = User::find($e->user_id);
        }
        if (!$user && !empty($correoFinal)) {
            $user = User::where('email', $correoFinal)->first();
        }

        if (!empty($correoFinal) && !$user) {
            if (empty($passwordAsignada)) {
                return response()->json(['message' => 'Para crear el acceso con este correo, asigna una contraseña de acceso (mínimo 8 caracteres).'], 422);
            }
            $user = User::create([
                'name' => trim($e->nombres . ' ' . $e->apellidos),
                'email' => $correoFinal,
                'password' => (string) $passwordAsignada,
                'roles' => 'estudiante',
                'estado' => 'activo',
            ]);
            $e->update(['user_id' => $user->id]);
            $credenciales = ['email' => $correoFinal, 'clave_inicial' => (string) $passwordAsignada, 'nota' => 'Acceso creado/asignado por el administrador.'];
        } elseif ($user) {
            $cambiosUser = ['name' => trim($e->nombres . ' ' . $e->apellidos)];
            if (!empty($correoFinal) && $user->email !== $correoFinal) {
                $existe = User::where('email', $correoFinal)->where('id', '!=', $user->id)->exists();
                if ($existe) {
                    return response()->json(['message' => 'El correo indicado ya está en uso por otro usuario.'], 422);
                }
                $cambiosUser['email'] = $correoFinal;
            }
            if (!empty($passwordAsignada)) {
                $cambiosUser['password'] = (string) $passwordAsignada;
                $credenciales = ['email' => $user->email ?? $correoFinal, 'clave_inicial' => (string) $passwordAsignada, 'nota' => 'Contraseña de acceso actualizada por el administrador.'];
            }
            $user->update($cambiosUser);
            if (!$e->user_id) $e->update(['user_id' => $user->id]);
        }

        $resp = ["mensaje" => "Estudiante actualizado", "resultado" => $e->fresh(['programa','plan'])];
        if ($credenciales) $resp['credenciales_acceso'] = $credenciales;
        return response()->json($resp);
    }
    public function destroy($id) {
        $e = Estudiante::findOrFail($id);
        if (!empty($e->correo)) User::where('email', $e->correo)->where('roles', 'estudiante')->delete();
        $e->delete();
        return response()->json(["mensaje" => "Estudiante eliminado"]);
    }
}
