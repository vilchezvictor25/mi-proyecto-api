<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarreraApiTest extends TestCase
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

    public function auth(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    public function test_listar_carreras(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/carreras');
        $response->assertOk();
    }

    public function test_crear_carrera(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/carreras', [
            'nombre_carrera' => 'Sistemas Computacionales',
            'duracion' => '4 anos',
            'estado' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Carrera creada']);
    }

    public function test_obtener_carrera(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/carreras', [
            'nombre_carrera' => 'Industrial',
            'duracion' => '5 anos',
            'estado' => 'activo',
        ]);

        $response = $this->withHeaders($this->auth())->getJson('/api/carreras/1');
        $response->assertOk()
            ->assertJson(['nombre_carrera' => 'Industrial']);
    }

    public function test_actualizar_carrera(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/carreras', [
            'nombre_carrera' => 'Antigua',
            'duracion' => '3 anos',
            'estado' => 'activo',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/carreras/1', [
            'nombre_carrera' => 'Actualizada',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Carrera actualizada']);
    }

    public function test_eliminar_carrera(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/carreras', [
            'nombre_carrera' => 'Para borrar',
            'duracion' => '2 anos',
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/carreras/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Carrera eliminada']);
    }

    public function test_carrera_no_encontrada(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/carreras/999');
        $response->assertStatus(404);
    }
}
