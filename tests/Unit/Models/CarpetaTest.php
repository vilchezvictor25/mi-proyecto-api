<?php

namespace Tests\Unit\Models;

use App\Models\Carpeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarpetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_carpeta(): void
    {
        $c = Carpeta::create([
            'horas_acumuladas' => 100,
            'horas_requeridas' => 480,
            'estado_general' => 'activo',
        ]);
        $this->assertNotNull($c->id_carpeta);
        $this->assertEquals(100, $c->horas_acumuladas);
    }

    public function test_campos_fillable(): void
    {
        $c = new Carpeta();
        $this->assertEquals(['id_documento', 'id_supervisor', 'horas_acumuladas', 'horas_requeridas', 'fecha_inicio_practicas', 'fecha_fin_practicas', 'estado_general'], $c->getFillable());
    }
}
