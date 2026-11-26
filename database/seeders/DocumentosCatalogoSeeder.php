<?php
namespace Database\Seeders;

use App\Models\Documento;
use Illuminate\Database\Seeder;

class DocumentosCatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['titulo' => 'Plan de Trabajo', 'descripcion' => 'Plan de actividades a realizar durante las prácticas.'],
            ['titulo' => 'Carta de Presentación', 'descripcion' => 'Carta oficial de presentación del estudiante ante la empresa.'],
            ['titulo' => 'Ficha de Evaluación', 'descripcion' => 'Ficha de evaluación de desempeño del estudiante.'],
            ['titulo' => 'Informe Final', 'descripcion' => 'Informe final de las prácticas realizadas.'],
        ];

        foreach ($tipos as $t) {
            Documento::updateOrCreate(
                ['titulo' => $t['titulo']],
                ['descripcion' => $t['descripcion'], 'archivo_url' => null, 'estado' => 'activo']
            );
        }
    }
}
