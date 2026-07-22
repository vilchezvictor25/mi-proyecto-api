<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('carreras', function (Blueprint $table) {
            $table->id('id_carrera');
            $table->string('nombre_carrera');
            $table->string('duracion');
            $table->string('estado')->default('activo');
            $table->timestamp('creado_en')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('carreras'); }
};
