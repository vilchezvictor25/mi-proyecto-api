<?php
namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Estudiante;
use App\Models\Modulo;
use App\Models\Supervisor;
use Illuminate\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        $est = Estudiante::updateOrCreate(
            ['correo' => 'estudiante@test.com'],
            ['codigo_estudiante' => 'EST001', 'nombres' => 'Estudiante', 'apellidos' => 'Test', 'telefono' => '0999999999', 'dni' => '1234567890', 'estado' => 'activo']
        );

        Supervisor::updateOrCreate(
            ['correo' => 'supervisor@test.com'],
            ['codigo_supervisor' => 'SUP001', 'nombres' => 'Supervisor', 'apellidos' => 'Test', 'telefono' => '0999999998', 'dni' => '1234567891', 'estado' => 'activo']
        );

        Carrera::updateOrCreate(['nombre_carrera' => 'Diseño y Programación Web'], ['duracion' => '4 años', 'estado' => 'activo']);
        Carrera::updateOrCreate(['nombre_carrera' => 'Redes y Seguridad Informática'], ['duracion' => '4 años', 'estado' => 'activo']);

        foreach ([[1, 'Módulo 1'], [2, 'Módulo 2'], [3, 'Módulo 3']] as [$num, $nom]) {
            Modulo::updateOrCreate(
                ['id_estudiante' => $est->id_estudiante, 'numero_modulo' => $num],
                ['nombre_modulo' => $nom, 'nota_final' => '', 'estado' => 'activo']
            );
        }
    }
}
