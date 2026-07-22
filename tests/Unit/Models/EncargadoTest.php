<?php

namespace Tests\Unit\Models;

use App\Models\Encargado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncargadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_encargado(): void
    {
        $e = Encargado::create([
            'codigo_encargado' => 'ENC001',
            'nombres' => 'Carlos',
            'apellidos' => 'Torres',
            'correo' => 'carlos@test.com',
            'telefono' => '0998887766',
            'dni' => '1122334455',
            'empresa' => 'TechCorp',
            'cargo' => 'Gerente',
            'estado' => 'activo',
        ]);
        $this->assertNotNull($e->id_encargado);
        $this->assertEquals('Carlos', $e->nombres);
    }

    public function test_campos_fillable(): void
    {
        $e = new Encargado();
        $this->assertEquals(['codigo_encargado', 'nombres', 'apellidos', 'correo', 'telefono', 'dni', 'empresa', 'cargo', 'estado'], $e->getFillable());
    }
}
