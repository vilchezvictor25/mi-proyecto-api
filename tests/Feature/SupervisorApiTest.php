<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupervisorApiTest extends TestCase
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

    public function test_listar_supervisores(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/supervisores');
        $response->assertOk();
    }

    public function test_crear_supervisor(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/supervisores', [
            'codigo_supervisor' => 'SUP001',
            'nombres' => 'Maria',
            'apellidos' => 'Garcia',
            'correo' => 'maria@test.com',
            'estado' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Supervisor creado']);
    }

    public function test_crear_supervisor_crea_usuario(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/supervisores', [
            'codigo_supervisor' => 'SUP002',
            'nombres' => 'Pedro',
            'apellidos' => 'Lopez',
            'correo' => 'pedro@test.com',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'pedro@test.com',
            'roles' => 'supervisor',
        ]);
    }

    public function test_actualizar_supervisor(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/supervisores', [
            'codigo_supervisor' => 'SUP003',
            'nombres' => 'Old',
            'apellidos' => 'Name',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/supervisores/1', [
            'nombres' => 'New',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Supervisor actualizado']);
    }

    public function test_eliminar_supervisor(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/supervisores', [
            'codigo_supervisor' => 'SUP004',
            'nombres' => 'Delete',
            'apellidos' => 'Me',
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/supervisores/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Supervisor eliminado']);
    }

    public function test_supervisor_no_encontrado(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/supervisores/999');
        $response->assertStatus(404);
    }
}
