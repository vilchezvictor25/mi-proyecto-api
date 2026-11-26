<?php
namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Estudiante;
use App\Models\Modulo;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        $est = Estudiante::updateOrCreate(
            ['correo' => 'estudiante@test.com'],
            ['codigo_estudiante' => 'EST001', 'nombres' => 'Estudiante', 'apellidos' => 'Test', 'telefono' => '0999999999', 'dni' => '1234567890', 'estado' => 'activo']
        );
        $userEst = User::where('email', 'estudiante@test.com')->first();
        if ($userEst && !$est->user_id) {
            $est->update(['user_id' => $userEst->id]);
        }

        $sup = Supervisor::updateOrCreate(
            ['correo' => 'supervisor@test.com'],
            ['codigo_supervisor' => 'SUP001', 'nombres' => 'Supervisor', 'apellidos' => 'Test', 'telefono' => '0999999998', 'dni' => '1234567891', 'estado' => 'activo']
        );
        $userSup = User::where('email', 'supervisor@test.com')->first();
        if ($userSup && !$sup->user_id) {
            $sup->update(['user_id' => $userSup->id]);
        }

        Carrera::updateOrCreate(['nombre_carrera' => 'Diseno y Programacion Web'], ['duracion' => '4 anios', 'estado' => 'activo']);
        Carrera::updateOrCreate(['nombre_carrera' => 'Redes y Seguridad Informatica'], ['duracion' => '4 anios', 'estado' => 'activo']);

        foreach ([[1, 'Modulo 1'], [2, 'Modulo 2'], [3, 'Modulo 3']] as [$num, $nom]) {
            Modulo::updateOrCreate(
                ['id_estudiante' => $est->id_estudiante, 'numero_modulo' => $num],
                ['nombre_modulo' => $nom, 'nota_final' => '', 'estado' => 'activo']
            );
        }
    }
}
