<?php

namespace Tests\Unit\Models;

use App\Models\Supervisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupervisorTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_supervisor(): void
    {
        $s = Supervisor::create([
            'codigo_supervisor' => 'SUP001',
            'nombres' => 'Maria',
            'apellidos' => 'Garcia',
            'correo' => 'maria@test.com',
            'telefono' => '0997654321',
            'dni' => '0987654321',
            'estado' => 'activo',
        ]);
        $this->assertNotNull($s->id_supervisor);
        $this->assertEquals('Maria', $s->nombres);
    }

    public function test_campos_fillable(): void
    {
        $s = new Supervisor();
        $this->assertEquals(['codigo_supervisor', 'nombres', 'apellidos', 'correo', 'telefono', 'dni', 'estado'], $s->getFillable());
    }

    public function test_estado_default_activo(): void
    {
        $s = Supervisor::create(['codigo_supervisor' => 'SUP002', 'nombres' => 'Pedro', 'apellidos' => 'Lopez', 'estado' => 'activo']);
        $this->assertEquals('activo', $s->estado);
    }
}
