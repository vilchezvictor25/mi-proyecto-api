<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncargadoApiTest extends TestCase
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

    public function test_listar_encargados(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/encargados');
        $response->assertOk();
    }

    public function test_crear_encargado(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/encargados', [
            'codigo_encargado' => 'ENC001',
            'nombres' => 'Carlos',
            'apellidos' => 'Torres',
            'correo' => 'carlos@test.com',
            'empresa' => 'TechCorp',
            'cargo' => 'Gerente',
            'estado' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Encargado creado']);
    }

    public function test_obtener_encargado(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/encargados', [
            'codigo_encargado' => 'ENC002',
            'nombres' => 'Luis',
            'apellidos' => 'Mora',
        ]);

        $response = $this->withHeaders($this->auth())->getJson('/api/encargados/1');
        $response->assertOk()
            ->assertJson(['nombres' => 'Luis']);
    }

    public function test_actualizar_encargado(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/encargados', [
            'codigo_encargado' => 'ENC003',
            'nombres' => 'Old',
            'apellidos' => 'Name',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/encargados/1', [
            'nombres' => 'New',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Encargado actualizado']);
    }

    public function test_eliminar_encargado(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/encargados', [
            'codigo_encargado' => 'ENC004',
            'nombres' => 'Delete',
            'apellidos' => 'Me',
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/encargados/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Encargado eliminado']);
    }
}
