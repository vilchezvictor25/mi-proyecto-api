<?php

namespace Tests\Unit\Models;

use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_empresa(): void
    {
        $e = Empresa::create([
            'ruc' => '1234567890123',
            'razon_social' => 'TechCorp',
            'sector_economico' => 'Tecnologia',
            'direccion' => 'Av. Principal',
            'ciudad' => 'Guayaquil',
            'telefono_empresa' => '0991112233',
        ]);
        $this->assertNotNull($e->id_empresa);
        $this->assertEquals('TechCorp', $e->razon_social);
    }

    public function test_campos_fillable(): void
    {
        $e = new Empresa();
        $this->assertEquals(['id_carpeta', 'ruc', 'razon_social', 'sector_economico', 'direccion', 'ciudad', 'telefono_empresa'], $e->getFillable());
    }
}
