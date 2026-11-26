<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_estudiante', function (Blueprint $table) {
            $table->id('id_documento_estudiante');
            $table->unsignedBigInteger('id_estudiante');
            $table->unsignedBigInteger('id_modulo')->nullable();
            $table->unsignedBigInteger('id_documento');
            $table->string('ruta_archivo')->nullable();
            $table->string('nombre_original')->nullable();
            $table->string('estado')->default('pendiente');
            $table->text('observaciones')->nullable();
            $table->timestamp('creado_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_estudiante');
    }
};
