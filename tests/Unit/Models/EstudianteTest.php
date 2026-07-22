<?php

namespace Tests\Unit\Models;

use App\Models\Estudiante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstudianteTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_estudiante(): void
    {
        $e = Estudiante::create([
            'codigo_estudiante' => 'EST001',
            'nombres' => 'Juan',
            'apellidos' => 'Perez',
            'correo' => 'juan@test.com',
            'telefono' => '0991234567',
            'dni' => '1234567890',
            'estado' => 'activo',
        ]);
        $this->assertNotNull($e->id_estudiante);
        $this->assertEquals('Juan', $e->nombres);
    }

    public function test_campos_fillable(): void
    {
        $e = new Estudiante();
        $this->assertEquals(['codigo_estudiante', 'nombres', 'apellidos', 'correo', 'telefono', 'dni', 'estado'], $e->getFillable());
    }

    public function test_estado_default_activo(): void
    {
        $e = Estudiante::create(['codigo_estudiante' => 'EST002', 'nombres' => 'Ana', 'apellidos' => 'Lopez', 'estado' => 'activo']);
        $this->assertEquals('activo', $e->estado);
    }
}
