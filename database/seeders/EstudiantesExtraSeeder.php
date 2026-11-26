<?php
namespace Database\Seeders;

use App\Models\Estudiante;
use App\Models\Modulo;
use App\Models\User;
use Illuminate\Database\Seeder;

class EstudiantesExtraSeeder extends Seeder
{
    public function run(): void
    {
        $estudiantes = [
            ['María Fernanda', 'Castillo Torres', 'maria.castillo@test.com', '0991000001', '1000000001'],
            ['Daniela Alejandra', 'Paredes Gómez', 'daniela.paredes@test.com', '0991000002', '1000000002'],
            ['Karla Gabriela', 'Mendoza Silva', 'karla.mendoza@test.com', '0991000003', '1000000003'],
            ['Valentina Isabel', 'Rojas Vera', 'valentina.rojas@test.com', '0991000004', '1000000004'],
            ['Camila Andrea', 'Naranjo Paz', 'camila.naranjo@test.com', '0991000005', '1000000005'],
            ['Andrea Belén', 'Salazar Mora', 'andrea.salazar@test.com', '0991000006', '1000000006'],
            ['Nicole Estefanía', 'Ramos León', 'nicole.ramos@test.com', '0991000007', '1000000007'],
            ['Fernanda Micaela', 'Vásquez Ortiz', 'fernanda.vasquez@test.com', '0991000008', '1000000008'],
            ['Melanie Dayana', 'Cedeño Ruiz', 'melanie.cedeno@test.com', '0991000009', '1000000009'],
            ['Joselyn Anahí', 'Acosta Villamar', 'joselyn.acosta@test.com', '0991000010', '1000000010'],
            ['Kevin Andrés', 'Guamán Orellana', 'kevin.guaman@test.com', '0992000001', '1000000011'],
            ['Steven Michael', 'Zambrano Pino', 'steven.zambrano@test.com', '0992000002', '1000000012'],
            ['Bryan Alexander', 'Loor Vera', 'bryan.loor@test.com', '0992000003', '1000000013'],
            ['Jonathan David', 'Torres Macías', 'jonathan.torres@test.com', '0992000004', '1000000014'],
            ['Cristian Joel', 'Vite Delgado', 'cristian.vite@test.com', '0992000005', '1000000015'],
            ['Luis Fernando', 'Cevallos Arias', 'luis.cevallos@test.com', '0992000006', '1000000016'],
            ['Jorge Eduardo', 'Párraga Medina', 'jorge.parraga@test.com', '0992000007', '1000000017'],
            ['Marcelo Andrés', 'Velasco Freire', 'marcelo.velasco@test.com', '0992000008', '1000000018'],
            ['Daniel Eduardo', 'Vinueza Bravo', 'daniel.vinueza@test.com', '0992000009', '1000000019'],
            ['Pedro Javier', 'Solano Franco', 'pedro.solano@test.com', '0992000010', '1000000020'],
        ];

        foreach ($estudiantes as $i => [$nombres, $apellidos, $correo, $telefono, $dni]) {
            $codigo = 'EST' . str_pad((string) ($i + 2), 3, '0', STR_PAD_LEFT);

            $user = User::updateOrCreate(
                ['email' => $correo],
                ['name' => "$nombres $apellidos", 'password' => '1234567', 'roles' => 'estudiante', 'estado' => 'activo']
            );

            $est = Estudiante::updateOrCreate(
                ['correo' => $correo],
                [
                    'codigo_estudiante' => $codigo,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'telefono' => $telefono,
                    'dni' => $dni,
                    'user_id' => $user->id,
                    'estado' => 'activo',
                ]
            );

            foreach ([1, 2, 3] as $num) {
                Modulo::updateOrCreate(
                    ['id_estudiante' => $est->id_estudiante, 'numero_modulo' => $num],
                    ['nombre_modulo' => "Modulo $num", 'nota_final' => '', 'estado' => 'activo']
                );
            }
        }
    }
}