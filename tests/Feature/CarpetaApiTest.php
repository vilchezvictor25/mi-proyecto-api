<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarpetaApiTest extends TestCase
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

    public function test_listar_carpetas(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/carpetas');
        $response->assertOk();
    }

    public function test_crear_carpeta(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/carpetas', [
            'horas_acumuladas' => 100,
            'horas_requeridas' => 480,
            'estado_general' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Carpeta creada']);
    }

    public function test_obtener_carpeta(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/carpetas', [
            'horas_acumuladas' => 200,
            'horas_requeridas' => 480,
        ]);

        $response = $this->withHeaders($this->auth())->getJson('/api/carpetas/1');
        $response->assertOk()
            ->assertJson(['horas_acumuladas' => 200]);
    }

    public function test_actualizar_carpeta(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/carpetas', [
            'horas_acumuladas' => 50,
            'horas_requeridas' => 200,
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/carpetas/1', [
            'horas_acumuladas' => 150,
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Carpeta actualizada']);
    }

    public function test_eliminar_carpeta(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/carpetas', [
            'horas_acumuladas' => 50,
            'horas_requeridas' => 200,
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/carpetas/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Carpeta eliminada']);
    }
}
