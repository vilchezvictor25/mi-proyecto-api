<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carpetas_practica', function (Blueprint $table) {
            if (!Schema::hasColumn('carpetas_practica', 'es_regularizacion')) {
                $table->boolean('es_regularizacion')->default(false)->after('estado_carpeta');
            }
        });

        Schema::table('requisitos_etapa', function (Blueprint $table) {
            if (!Schema::hasColumn('requisitos_etapa', 'solo_regularizacion')) {
                $table->boolean('solo_regularizacion')->default(false)->after('obligatorio');
            }
        });

        // Requisito adicional solo para alumnos que regularizan (no realizaron prácticas en el semestre adecuado)
        $existe = DB::table('requisitos_etapa')
            ->where('titulo', 'Informe de regularización de prácticas EFSRT')
            ->exists();
        if (!$existe) {
            DB::table('requisitos_etapa')->insert([
                'etapa' => 'culminacion',
                'titulo' => 'Informe de regularización de prácticas EFSRT',
                'descripcion' => 'Documento presentado por el estudiante que no realizó las prácticas en el semestre correspondiente al módulo. Sustenta la regularización de sus EFSRT según normativa institucional.',
                'obligatorio' => true,
                'solo_regularizacion' => true,
                'formato_permitido' => 'pdf,docx',
                'plantilla_url' => null,
                'orden' => 8,
                'estado' => 'activo',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('requisitos_etapa')->where('titulo', 'Informe de regularización de prácticas EFSRT')->delete();
        Schema::table('requisitos_etapa', function (Blueprint $table) {
            if (Schema::hasColumn('requisitos_etapa', 'solo_regularizacion')) {
                $table->dropColumn('solo_regularizacion');
            }
        });
        Schema::table('carpetas_practica', function (Blueprint $table) {
            if (Schema::hasColumn('carpetas_practica', 'es_regularizacion')) {
                $table->dropColumn('es_regularizacion');
            }
        });
    }
};
