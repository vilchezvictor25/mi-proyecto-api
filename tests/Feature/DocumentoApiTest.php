<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentoApiTest extends TestCase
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

    public function test_listar_documentos(): void
    {
        $response = $this->withHeaders($this->auth())->getJson('/api/documentos');
        $response->assertOk();
    }

    public function test_crear_documento(): void
    {
        $response = $this->withHeaders($this->auth())->postJson('/api/documentos', [
            'titulo' => 'Informe',
            'descripcion' => 'Informe final',
            'archivo_url' => '/docs/informe.pdf',
            'estado' => 'activo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Documento creado']);
    }

    public function test_obtener_documento(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/documentos', [
            'titulo' => 'Acta',
            'descripcion' => 'Acta de reunion',
        ]);

        $response = $this->withHeaders($this->auth())->getJson('/api/documentos/1');
        $response->assertOk()
            ->assertJson(['titulo' => 'Acta']);
    }

    public function test_actualizar_documento(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/documentos', [
            'titulo' => 'Viejo Titulo',
        ]);

        $response = $this->withHeaders($this->auth())->putJson('/api/documentos/1', [
            'titulo' => 'Nuevo Titulo',
        ]);

        $response->assertOk()
            ->assertJson(['mensaje' => 'Documento actualizado']);
    }

    public function test_eliminar_documento(): void
    {
        $this->withHeaders($this->auth())->postJson('/api/documentos', [
            'titulo' => 'Para borrar',
        ]);

        $response = $this->withHeaders($this->auth())->deleteJson('/api/documentos/1');
        $response->assertOk()
            ->assertJson(['mensaje' => 'Documento eliminado']);
    }
}
