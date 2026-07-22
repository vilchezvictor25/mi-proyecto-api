<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaApiTest extends TestCase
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

    public function test_listar_empresas(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/empresas');
        $response->assertOk();
    }

    public function test_crear_empresa(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/empresas', [
            'ruc' => '1234567890123',
            'razon_social' => 'TechCorp',
            'sector_economico' => 'Tecnologia',
            'direccion' => 'Av. Principal',
            'ciudad' => 'Guayaquil',
            'telefono_empresa' => '0991112233',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Empresa creada']);
    }

    public function test_obtener_empresa(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/empresas', [
            'razon_social' => 'MiEmpresa',
            'ruc' => '0987654321001',
        ]);

        $response = $this->withHeaders($this->auth())->getJson('/api/empresas/1');
        $response->assertOk()
            ->assertJson(['razon_social' => 'MiEmpresa']);
    }

    public function test_actualizar_empresa(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/empresas', [
            'razon_social' => 'Vieja',
            'ruc' => '1111111111111',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/empresas/1', [
            'razon_social' => 'Nueva',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Empresa actualizada']);
    }

    public function test_eliminar_empresa(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/empresas', [
            'razon_social' => 'To Delete',
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/empresas/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Empresa eliminada']);
    }
}
