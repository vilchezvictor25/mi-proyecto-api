<?php

namespace Tests\Unit\Models;

use App\Models\Carrera;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarreraTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_carrera(): void
    {
        $c = Carrera::create(['nombre_carrera' => 'Sistemas', 'duracion' => '4 anos', 'estado' => 'activo']);
        $this->assertNotNull($c->id_carrera);
        $this->assertEquals('Sistemas', $c->nombre_carrera);
    }

    public function test_campos_fillable(): void
    {
        $c = new Carrera();
        $this->assertEquals(['nombre_carrera', 'duracion', 'estado'], $c->getFillable());
    }

    public function test_estado_default_activo(): void
    {
        $c = Carrera::create(['nombre_carrera' => 'Industrial', 'duracion' => '5 anos', 'estado' => 'activo']);
        $this->assertEquals('activo', $c->estado);
    }
}
