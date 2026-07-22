<?php

namespace Tests\Unit\Models;

use App\Models\Modulo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuloTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_modulo(): void
    {
        $m = Modulo::create([
            'numero_modulo' => 1,
            'nombre_modulo' => 'Modulo 1',
            'estado' => 'activo',
        ]);
        $this->assertNotNull($m->id_modulo);
        $this->assertEquals(1, $m->numero_modulo);
    }

    public function test_campos_fillable(): void
    {
        $m = new Modulo();
        $this->assertEquals(['id_estudiante', 'numero_modulo', 'nombre_modulo', 'nota_final', 'fecha_inicio', 'fecha_fin', 'estado'], $m->getFillable());
    }

    public function test_estado_default_activo(): void
    {
        $m = Modulo::create(['numero_modulo' => 2, 'nombre_modulo' => 'Modulo 2', 'estado' => 'activo']);
        $this->assertEquals('activo', $m->estado);
    }
}
