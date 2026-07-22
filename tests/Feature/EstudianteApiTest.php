<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstudianteApiTest extends TestCase
{
    use RefreshDatabase;

    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => '1234567', 'roles' => 'admin', 'estado' => 'activo',
        ]);
        $this->token = $user->createToken('auth-token')->plainTextToken;
    }

    protected function auth(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    public function test_listar_estudiantes(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/estudiantes');
        $response->assertOk();
    }

    public function test_crear_estudiante(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/estudiantes', [
            'codigo_estudiante' => 'EST001',
            'nombres' => 'Juan',
            'apellidos' => 'Perez',
            'correo' => 'juan@test.com',
            'telefono' => '0991234567',
            'dni' => '1234567890',
            'estado' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Estudiante creado']);
    }

    public function test_obtener_estudiante(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/estudiantes', [
            'codigo_estudiante' => 'EST002',
            'nombres' => 'Ana',
            'apellidos' => 'Garcia',
        ]);

        $response = $this->withHeaders($this->auth())->getJson('/api/estudiantes/1');
        $response->assertOk()
            ->assertJson(['nombres' => 'Ana']);
    }

    public function test_actualizar_estudiante(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/estudiantes', [
            'codigo_estudiante' => 'EST003',
            'nombres' => 'Old',
            'apellidos' => 'Name',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/estudiantes/1', [
            'nombres' => 'New',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Estudiante actualizado']);
    }

    public function test_crear_estudiante_crea_usuario(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/estudiantes', [
            'codigo_estudiante' => 'EST004',
            'nombres' => 'Maria',
            'apellidos' => 'Lopez',
            'correo' => 'maria@test.com',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'maria@test.com',
            'roles' => 'estudiante',
        ]);
    }

    public function test_eliminar_estudiante_elimina_usuario(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/estudiantes', [
            'codigo_estudiante' => 'EST005',
            'nombres' => 'Carlos',
            'apellidos' => 'Lopez',
            'correo' => 'carlos@test.com',
        ]);

        $this->withHeaders($this->auth())->deleteJson('/api/estudiantes/1');

        $this->assertDatabaseMissing('users', [
            'email' => 'carlos@test.com',
            'roles' => 'estudiante',
        ]);
    }

    public function test_estudiante_no_encontrado(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/estudiantes/999');
        $response->assertStatus(404);
    }
}
