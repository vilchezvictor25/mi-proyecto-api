<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('carpetas', function (Blueprint $table) {
            $table->id('id_carpeta');
            $table->unsignedBigInteger('id_documento')->nullable();
            $table->unsignedBigInteger('id_supervisor')->nullable();
            $table->integer('horas_acumuladas')->default(0);
            $table->integer('horas_requeridas')->default(0);
            $table->date('fecha_inicio_practicas')->nullable();
            $table->date('fecha_fin_practicas')->nullable();
            $table->string('estado_general')->default('activo');
            $table->timestamp('creado_en')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('carpetas'); }
};
