<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervisiones_practica', function (Blueprint $table) {
            $table->id('id_supervision');
            $table->foreignId('id_carpeta')->constrained('carpetas_practica', 'id_carpeta')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // supervisor que registró
            $table->date('fecha_visita')->nullable();
            $table->string('responsable_empresa')->nullable(); // empresario/responsable del centro laboral
            $table->string('cargo_responsable')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('ruta_ficha')->nullable(); // Ficha de monitoreo y supervisión al estudiante
            $table->string('nombre_ficha')->nullable();
            $table->string('ruta_foto')->nullable(); // Foto con el alumno (y de ser posible con el empresario)
            $table->string('nombre_foto')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisiones_practica');
    }
};
