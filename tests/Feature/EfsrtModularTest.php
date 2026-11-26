<?php

namespace Tests\Feature;

use App\Models\CarpetaPractica;
use App\Models\Estudiante;
use App\Models\LineaPractica;
use App\Models\ModuloFormativo;
use App\Models\PlanEstudio;
use App\Models\ProgramaEstudio;
use App\Models\User;
use Database\Seeders\EfsrtModularSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EfsrtModularTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EfsrtModularSeeder::class);
    }

    public function test_linea_tiempo_retorna_3_modulos_y_modulo_2_bloqueado()
    {
        $user = User::create([
            'name' => 'Juan Perez',
            'email' => 'juan@test.com',
            'password' => '1234567',
            'roles' => 'estudiante',
            'estado' => 'activo',
        ]);
        $estudiante = Estudiante::create([
            'user_id' => $user->id,
            'codigo_estudiante' => 'EST999',
            'nombres' => 'Juan',
            'apellidos' => 'Perez',
            'correo' => $user->email,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/efsrt/linea-tiempo');

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertCount(3, $data['linea_tiempo']);

        // Módulo 1 disponible
        $this->assertEquals('disponible_para_iniciar', $data['linea_tiempo'][0]['estado_etapa']);

        // Módulo 2 bloqueado por no haber completado el 1
        $this->assertEquals('bloqueado', $data['linea_tiempo'][1]['estado_etapa']);
        $this->assertNotNull($data['linea_tiempo'][1]['mensaje_bloqueo']);

        // Módulo 3 bloqueado
        $this->assertEquals('bloqueado', $data['linea_tiempo'][2]['estado_etapa']);
    }

    public function test_bloqueo_estricto_no_permite_solicitar_modulo_2_sin_aprobar_modulo_1()
    {
        $user = User::create([
            'name' => 'Ana Gomez',
            'email' => 'ana@test.com',
            'password' => '1234567',
            'roles' => 'estudiante',
            'estado' => 'activo',
        ]);
        $estudiante = Estudiante::create([
            'user_id' => $user->id,
            'codigo_estudiante' => 'EST998',
            'nombres' => 'Ana',
            'apellidos' => 'Gomez',
            'correo' => $user->email,
        ]);

        $modulo2 = ModuloFormativo::where('numero_modulo', 2)->first();
        $lineaMod2 = LineaPractica::where('id_modulo', $modulo2->id_modulo)->first();

        // Intenta solicitar módulo 2 directamente
        $payload = [
            'id_modulo' => $modulo2->id_modulo,
            'id_linea' => $lineaMod2->id_linea,
            'nro_comprobante_carpeta' => 'B001-000123',
        ];

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/efsrt/carpetas/solicitar', $payload);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'message' => 'No puedes iniciar las prácticas del Módulo 2 porque aún no has aprobado el Módulo 1.',
        ]);
    }

    public function test_permite_solicitar_modulo_1_exitosamente()
    {
        $user = User::create([
            'name' => 'Carlos Ramos',
            'email' => 'carlos@test.com',
            'password' => '1234567',
            'roles' => 'estudiante',
            'estado' => 'activo',
        ]);
        $estudiante = Estudiante::create([
            'user_id' => $user->id,
            'codigo_estudiante' => 'EST997',
            'nombres' => 'Carlos',
            'apellidos' => 'Ramos',
            'correo' => $user->email,
        ]);

        $modulo1 = ModuloFormativo::where('numero_modulo', 1)->first();
        $lineaMod1 = LineaPractica::where('id_modulo', $modulo1->id_modulo)->first();

        $payload = [
            'id_modulo' => $modulo1->id_modulo,
            'id_linea' => $lineaMod1->id_linea,
            'nro_comprobante_carpeta' => 'B001-000456',
        ];

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/efsrt/carpetas/solicitar', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('carpetas_practica', [
            'id_estudiante' => $estudiante->id_estudiante,
            'id_modulo' => $modulo1->id_modulo,
            'id_linea' => $lineaMod1->id_linea,
            'estado_carpeta' => 'solicitada',
        ]);
    }
}
