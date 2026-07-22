<?php

namespace Tests\Unit\Models;

use App\Models\Documento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_documento(): void
    {
        $d = Documento::create([
            'titulo' => 'Informe Final',
            'descripcion' => 'Informe de practicas',
            'archivo_url' => '/docs/informe.pdf',
            'estado' => 'activo',
        ]);
        $this->assertNotNull($d->id_documento);
        $this->assertEquals('Informe Final', $d->titulo);
    }

    public function test_campos_fillable(): void
    {
        $d = new Documento();
        $this->assertEquals(['titulo', 'descripcion', 'archivo_url', 'estado'], $d->getFillable());
    }
}
