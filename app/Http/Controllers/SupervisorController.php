<?php
namespace App\Http\Controllers;

use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Http\Request;
class SupervisorController extends Controller
{
    public function index() { return Supervisor::all(); }
    public function show($id) { return Supervisor::findOrFail($id); }
    public function store(Request $request) {
        $request->validate([
            'correo' => 'nullable|email|max:255',
            'password_acceso' => 'nullable|string|min:8|max:100',
        ], [
            'password_acceso.min' => 'La contraseña de acceso debe tener al menos 8 caracteres.',
        ]);
        $passwordAsignada = $request->input('password_acceso', $request->input('password'));
        if (!empty($request->correo) && empty($passwordAsignada)) {
            return response()->json(['message' => 'Como administrador, debes asignar una contraseña de acceso para el correo del supervisor.'], 422);
        }

        $datos = $request->except(['password_acceso', 'password', 'password_confirmation']);
        $r = Supervisor::create($datos);
        $credenciales = null;
        if (!empty($r->correo)) {
            $user = User::where('email', $r->correo)->first();
            if (!$user) {
                $claveInicial = !empty($passwordAsignada) ? (string) $passwordAsignada : ((isset($r->dni) && preg_match('/^[A-Za-z0-9]{6,20}$/', (string) $r->dni)) ? (string) $r->dni : '1234567');
                $user = User::create([
                    'name' => trim($r->nombres . ' ' . $r->apellidos),
                    'email' => $r->correo,
                    'password' => $claveInicial,
                    'roles' => 'supervisor',
                    'estado' => 'activo',
                ]);
                $credenciales = ['email' => $r->correo, 'clave_inicial' => $claveInicial, 'nota' => 'Credenciales asignadas por el administrador. El supervisor puede cambiar su contraseña después de ingresar.'];
            } elseif (!$r->user_id) {
                $credenciales = ['email' => $r->correo, 'clave_inicial' => '(usa la contraseña ya registrada para este correo)', 'nota' => 'Ya existía un usuario con este correo; se vinculó al supervisor.'];
            }
            if ($user && !$r->user_id) {
                $r->update(['user_id' => $user->id]);
            }
        }
        $resp = ["mensaje" => "Supervisor creado", "resultado" => $r->fresh()];
        if ($credenciales) $resp['credenciales_acceso'] = $credenciales;
        return response()->json($resp);
    }
    public function update(Request $request, $id) {
        $s = Supervisor::findOrFail($id);
        $request->validate([
            'correo' => 'nullable|email|max:255',
            'password_acceso' => 'nullable|string|min:8|max:100',
        ], [
            'password_acceso.min' => 'La contraseña de acceso debe tener al menos 8 caracteres.',
        ]);
        $passwordAsignada = $request->input('password_acceso', $request->input('password'));
        $datos = $request->except(['password_acceso', 'password', 'password_confirmation']);
        $s->update($datos);
        $s->refresh();

        $credenciales = null;
        $correoFinal = $s->correo;
        $user = null;
        if ($s->user_id) {
            $user = User::find($s->user_id);
        }
        if (!$user && !empty($correoFinal)) {
            $user = User::where('email', $correoFinal)->first();
        }

        if (!empty($correoFinal) && !$user) {
            if (empty($passwordAsignada)) {
                return response()->json(['message' => 'Para crear el acceso con este correo, asigna una contraseña de acceso (mínimo 8 caracteres).'], 422);
            }
            $user = User::create([
                'name' => trim($s->nombres . ' ' . $s->apellidos),
                'email' => $correoFinal,
                'password' => (string) $passwordAsignada,
                'roles' => 'supervisor',
                'estado' => 'activo',
            ]);
            $s->update(['user_id' => $user->id]);
            $credenciales = ['email' => $correoFinal, 'clave_inicial' => (string) $passwordAsignada, 'nota' => 'Acceso creado/asignado por el administrador.'];
        } elseif ($user) {
            $cambiosUser = ['name' => trim($s->nombres . ' ' . $s->apellidos)];
            if (!empty($correoFinal) && $user->email !== $correoFinal) {
                $existe = User::where('email', $correoFinal)->where('id', '!=', $user->id)->exists();
                if ($existe) {
                    return response()->json(['message' => 'El correo indicado ya está en uso por otro usuario.'], 422);
                }
                $cambiosUser['email'] = $correoFinal;
            }
            if (!empty($passwordAsignada)) {
                $cambiosUser['password'] = (string) $passwordAsignada;
                $credenciales = ['email' => $cambiosUser['email'] ?? $user->email ?? $correoFinal, 'clave_inicial' => (string) $passwordAsignada, 'nota' => 'Contraseña de acceso actualizada por el administrador.'];
            }
            $user->update($cambiosUser);
            if (!$s->user_id) $s->update(['user_id' => $user->id]);
        }

        $resp = ["mensaje" => "Supervisor actualizado", "resultado" => $s->fresh()];
        if ($credenciales) $resp['credenciales_acceso'] = $credenciales;
        return response()->json($resp);
    }
    public function destroy($id) {
        Supervisor::findOrFail($id)->delete();
        return response()->json(["mensaje" => "Supervisor eliminado"]);
    }
}
