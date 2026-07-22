<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id('id_estudiante');
            $table->string('codigo_estudiante');
            $table->string('nombres');
            $table->string('apellidos');
            $table->string('correo')->nullable();
            $table->string('telefono')->nullable();
            $table->string('dni')->nullable();
            $table->string('estado')->default('activo');
            $table->timestamp('creado_en')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('estudiantes'); }
};
