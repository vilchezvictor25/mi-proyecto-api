<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_crear_usuario(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => '1234567',
            'roles' => 'admin',
            'estado' => 'activo',
        ]);

        $this->assertNotNull($user->id);
        $this->assertEquals('Test User', $user->name);
    }

    public function test_campos_fillable(): void
    {
        $user = new User();
        $this->assertEquals(['name', 'email', 'password', 'roles', 'estado'], $user->getFillable());
    }

    public function test_password_esta_oculto(): void
    {
        $user = new User();
        $this->assertContains('password', $user->getHidden());
    }

    public function test_password_se_hashea(): void
    {
        $user = User::create([
            'name' => 'Hash Test',
            'email' => 'hash@test.com',
            'password' => '1234567',
            'roles' => 'estudiante',
            'estado' => 'activo',
        ]);

        $this->assertNotEquals('1234567', $user->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('1234567', $user->password));
    }

    public function test_roles_es_string(): void
    {
        $user = User::create([
            'name' => 'Role Test',
            'email' => 'role@test.com',
            'password' => '1234567',
            'roles' => 'supervisor',
            'estado' => 'activo',
        ]);

        $this->assertEquals('supervisor', $user->roles);
    }
}
