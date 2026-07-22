<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => '1234567',
            'roles' => 'admin',
            'estado' => 'activo',
        ], $overrides));
    }

    public function test_login_exitoso(): void
    {
        $this->createUser();

        $response = $this->postJson('/api/login', [
            'email' => 'test@test.com',
            'password' => '1234567',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user' => ['name', 'email', 'roles'], 'token']);
    }

    public function test_login_credenciales_incorrectas(): void
    {
        $this->createUser();

        $response = $this->postJson('/api/login', [
            'email' => 'test@test.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Credenciales incorrectas']);
    }

    public function test_login_campos_requeridos(): void
    {
        $response = $this->postJson('/api/login', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_logout(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');

        $response->assertOk()
            ->assertJson(['message' => 'Sesión cerrada']);
    }

    public function test_obtener_usuario_autenticado(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user');

        $response->assertOk()
            ->assertJson([
                'name' => 'Test User',
                'email' => 'test@test.com',
                'roles' => 'admin',
            ]);
    }

    public function test_acceso_no_autorizado(): void
    {
        $response = $this->getJson('/api/user');
        $response->assertStatus(401);
    }
}
