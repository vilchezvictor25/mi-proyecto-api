<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuloApiTest extends TestCase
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

    public function test_listar_modulos(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/modulos');
        $response->assertOk();
    }

    public function test_crear_modulo(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/modulos', [
            'numero_modulo' => 1,
            'nombre_modulo' => 'Modulo 1',
            'estado' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Módulo creado']);
    }

    public function test_actualizar_modulo(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/modulos', [
            'numero_modulo' => 1,
            'nombre_modulo' => 'Old Name',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/modulos/1', [
            'nombre_modulo' => 'New Name',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Módulo actualizado']);
    }

    public function test_eliminar_modulo(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/modulos', [
            'numero_modulo' => 1,
            'nombre_modulo' => 'To Delete',
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/modulos/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Módulo eliminado']);
    }

    public function test_modulo_no_encontrado(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/modulos/999');
        $response->assertStatus(404);
    }
}
