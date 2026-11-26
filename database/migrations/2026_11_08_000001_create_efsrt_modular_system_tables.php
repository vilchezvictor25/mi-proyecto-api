<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Programas de Estudio (sustituye y expande 'carreras')
        Schema::create('programas_estudio', function (Blueprint $table) {
            $table->id('id_programa');
            $table->string('codigo')->unique();
            $table->string('nombre');
            $table->string('nivel')->default('Profesional Técnico');
            $table->integer('duracion_semestres')->default(6);
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        // 2. Planes de Estudio / Mallas Curriculares
        Schema::create('planes_estudio', function (Blueprint $table) {
            $table->id('id_plan');
            $table->foreignId('id_programa')->constrained('programas_estudio', 'id_programa')->cascadeOnDelete();
            $table->string('nombre'); // ej. "Malla Curricular 2024"
            $table->string('anio_vigencia', 10)->default('2024');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 3. Módulos Formativos (asociados al plan)
        Schema::create('modulos_formativos', function (Blueprint $table) {
            $table->id('id_modulo');
            $table->foreignId('id_plan')->constrained('planes_estudio', 'id_plan')->cascadeOnDelete();
            $table->integer('numero_modulo'); // 1, 2, 3...
            $table->string('nombre_modulo');
            $table->integer('horas_requeridas')->default(240);
            $table->integer('creditos')->default(6);
            $table->string('semestres_referenciales')->default('I - II');
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        // 4. Líneas de Prácticas de EFSRT por cada Módulo
        Schema::create('lineas_practica', function (Blueprint $table) {
            $table->id('id_linea');
            $table->foreignId('id_modulo')->constrained('modulos_formativos', 'id_modulo')->cascadeOnDelete();
            $table->string('nombre_linea');
            $table->text('descripcion')->nullable();
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        // 5. Periodos Académicos (Semestres)
        Schema::create('periodos_academicos', function (Blueprint $table) {
            $table->id('id_periodo');
            $table->string('codigo', 20)->unique(); // ej. "2026-I", "2026-II"
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 6. Asignaciones de Docente Supervisor por Módulo y Periodo (gestión de Responsable EFSRT)
        Schema::create('asignaciones_supervisor', function (Blueprint $table) {
            $table->id('id_asignacion');
            $table->foreignId('id_periodo')->constrained('periodos_academicos', 'id_periodo')->cascadeOnDelete();
            $table->foreignId('id_modulo')->constrained('modulos_formativos', 'id_modulo')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('fecha_asignacion')->nullable();
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        // 7. Modificar tabla 'empresas' para soportar convenios
        Schema::table('empresas', function (Blueprint $table) {
            if (!Schema::hasColumn('empresas', 'tiene_convenio')) {
                $table->boolean('tiene_convenio')->default(false)->after('telefono_empresa');
                $table->string('estado_convenio')->default('sin_convenio')->after('tiene_convenio'); // 'con_convenio', 'en_tramite', 'sin_convenio'
                $table->date('fecha_convenio_inicio')->nullable()->after('estado_convenio');
                $table->date('fecha_convenio_fin')->nullable()->after('fecha_convenio_inicio');
                $table->string('contacto_nombre')->nullable()->after('fecha_convenio_fin');
                $table->string('contacto_telefono')->nullable()->after('contacto_nombre');
                $table->string('contacto_correo')->nullable()->after('contacto_telefono');
                $table->unsignedBigInteger('registrado_por_estudiante_id')->nullable()->after('contacto_correo');
            }
        });

        // 8. Modificar tabla 'estudiantes' para asociar programa, plan y semestre actual
        Schema::table('estudiantes', function (Blueprint $table) {
            if (!Schema::hasColumn('estudiantes', 'id_programa')) {
                $table->unsignedBigInteger('id_programa')->nullable()->after('user_id');
                $table->unsignedBigInteger('id_plan')->nullable()->after('id_programa');
                $table->integer('semestre_actual')->default(1)->after('id_plan');
            }
        });

        // 9. Carpetas de Prácticas de Estudiantes (expediente por módulo formativo)
        Schema::create('carpetas_practica', function (Blueprint $table) {
            $table->id('id_carpeta');
            $table->foreignId('id_estudiante')->constrained('estudiantes', 'id_estudiante')->cascadeOnDelete();
            $table->foreignId('id_modulo')->constrained('modulos_formativos', 'id_modulo')->cascadeOnDelete();
            $table->foreignId('id_linea')->nullable()->constrained('lineas_practica', 'id_linea')->nullOnDelete();
            $table->foreignId('id_periodo')->nullable()->constrained('periodos_academicos', 'id_periodo')->nullOnDelete();
            $table->foreignId('id_supervisor')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('id_empresa')->nullable()->constrained('empresas', 'id_empresa')->nullOnDelete();
            
            // Datos de apertura
            $table->string('nro_comprobante_carpeta')->nullable();
            $table->string('ruta_comprobante')->nullable();
            $table->string('estado_carpeta')->default('solicitada');
            // Estados posibles:
            // 'solicitada': El alumno compró carpeta y envió solicitud.
            // 'en_tramite': En revisión por Responsable/Supervisor.
            // 'aprobada_para_iniciar': Autorizado a realizar prácticas.
            // 'en_curso': Ejecutando prácticas.
            // 'culminada': Horas concluidas, entregando documentos de culminación.
            // 'aprobada': Práctica aprobada y cerrada. Habilita siguiente módulo.
            // 'observada': Requiere subsanar información.
            // 'desaprobada': No aprobada.

            $table->text('observaciones_solicitud')->nullable();
            $table->date('fecha_solicitud')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->integer('horas_planificadas')->default(240);
            $table->integer('horas_validadas')->default(0);
            $table->decimal('nota_final', 4, 2)->nullable();
            $table->text('acta_observaciones')->nullable();
            $table->timestamps();
        });

        // 10. Catálogo Maestro de Requisitos por Etapa (inicio, proceso, culminación)
        Schema::create('requisitos_etapa', function (Blueprint $table) {
            $table->id('id_requisito');
            $table->string('etapa'); // 'inicio', 'proceso', 'culminacion'
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->boolean('obligatorio')->default(true);
            $table->string('formato_permitido')->default('pdf,docx,jpg,png');
            $table->string('plantilla_url')->nullable();
            $table->integer('orden')->default(1);
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        // 11. Entregas de Documentos de los Estudiantes por Carpeta
        Schema::create('entregas_requisito', function (Blueprint $table) {
            $table->id('id_entrega');
            $table->foreignId('id_carpeta')->constrained('carpetas_practica', 'id_carpeta')->cascadeOnDelete();
            $table->foreignId('id_requisito')->constrained('requisitos_etapa', 'id_requisito')->cascadeOnDelete();
            $table->string('ruta_archivo')->nullable();
            $table->string('nombre_original')->nullable();
            $table->string('estado')->default('pendiente'); // 'pendiente', 'entregado', 'revisado', 'observado', 'aprobado'
            $table->text('observaciones')->nullable();
            $table->foreignId('evaluado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_evaluacion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregas_requisito');
        Schema::dropIfExists('requisitos_etapa');
        Schema::dropIfExists('carpetas_practica');
        Schema::table('estudiantes', function (Blueprint $table) {
            $table->dropColumn(['id_programa', 'id_plan', 'semestre_actual']);
        });
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn([
                'tiene_convenio',
                'estado_convenio',
                'fecha_convenio_inicio',
                'fecha_convenio_fin',
                'contacto_nombre',
                'contacto_telefono',
                'contacto_correo',
                'registrado_por_estudiante_id',
            ]);
        });
        Schema::dropIfExists('asignaciones_supervisor');
        Schema::dropIfExists('periodos_academicos');
        Schema::dropIfExists('lineas_practica');
        Schema::dropIfExists('modulos_formativos');
        Schema::dropIfExists('planes_estudio');
        Schema::dropIfExists('programas_estudio');
    }
};
