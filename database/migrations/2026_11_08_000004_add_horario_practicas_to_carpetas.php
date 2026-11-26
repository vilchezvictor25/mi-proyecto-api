<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carpetas_practica', function (Blueprint $table) {
            if (!Schema::hasColumn('carpetas_practica', 'horario_practicas')) {
                $table->text('horario_practicas')->nullable()->after('fecha_fin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('carpetas_practica', function (Blueprint $table) {
            if (Schema::hasColumn('carpetas_practica', 'horario_practicas')) {
                $table->dropColumn('horario_practicas');
            }
        });
    }
};
