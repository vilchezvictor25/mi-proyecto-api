<?php

namespace Database\Seeders;

use App\Models\AsignacionSupervisor;
use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\LineaPractica;
use App\Models\ModuloFormativo;
use App\Models\PeriodoAcademico;
use App\Models\PlanEstudio;
use App\Models\ProgramaEstudio;
use App\Models\RequisitoEtapa;
use App\Models\User;
use Illuminate\Database\Seeder;

class EfsrtModularSeeder extends Seeder
{
    public function run(): void
    {
        $programasConfig = [
            [
                'codigo' => 'DPW',
                'nombre' => 'Diseño y Programación Web',
                'nivel' => 'Profesional Técnico',
                'duracion_semestres' => 6,
                'plan' => ['nombre' => 'Malla Curricular Modular 2024', 'anio_vigencia' => '2024'],
                'modulos' => [
                    [
                        'numero' => 1,
                        'nombre' => 'Diseño y elaboración de páginas web',
                        'horas' => 240,
                        'creditos' => 6,
                        'semestres' => 'I - II',
                        'lineas' => [
                            ['nombre' => 'Diseño UI/UX y Prototipado Web', 'desc' => 'Diseño de interfaces centradas en el usuario, wireframes y prototipos interactivos en Figma/Adobe XD.'],
                            ['nombre' => 'Maquetación Web Responsive (HTML5, CSS3, Flexbox/Grid)', 'desc' => 'Construcción de sitios web adaptables a múltiples pantallas con estándares modernos.'],
                            ['nombre' => 'Desarrollo Frontend Básico y Animaciones Web', 'desc' => 'Interactividad en el navegador con JavaScript vanilla, DOM y librerías de estilos.'],
                            ['nombre' => 'Administración y Creación de Sitios con CMS (WordPress)', 'desc' => 'Implementación, personalización de plantillas y plugins en plataformas CMS.'],
                        ],
                    ],
                    [
                        'numero' => 2,
                        'nombre' => 'Desarrollo de aplicaciones web',
                        'horas' => 240,
                        'creditos' => 6,
                        'semestres' => 'III - IV',
                        'lineas' => [
                            ['nombre' => 'Desarrollo Backend y APIs RESTful (PHP/Laravel, Node.js)', 'desc' => 'Programación del lado del servidor, controladores, autenticación y endpoints JSON.'],
                            ['nombre' => 'Desarrollo Frontend SPA (React, Next.js, Vue)', 'desc' => 'Aplicaciones web modernas de una sola página con gestión de estado y consumo de APIs.'],
                            ['nombre' => 'Modelamiento y Gestión de Bases de Datos Relacionales y NoSQL', 'desc' => 'Diseño lógico/físico, consultas SQL avanzadas, normalización y optimización.'],
                            ['nombre' => 'Integración de Servicios Web y Pasarelas de Pago', 'desc' => 'Conexión con servicios externos, webhooks, Culqi, MercadoPago y Stripe.'],
                        ],
                    ],
                    [
                        'numero' => 3,
                        'nombre' => 'Integración de soluciones web',
                        'horas' => 240,
                        'creditos' => 6,
                        'semestres' => 'V - VI',
                        'lineas' => [
                            ['nombre' => 'Desarrollo Full Stack e Integración de Sistemas Empresariales', 'desc' => 'Desarrollo integral cliente-servidor con arquitecturas escalables.'],
                            ['nombre' => 'Arquitectura Cloud, Despliegue y DevOps Web (CI/CD, Docker)', 'desc' => 'Contenedores, integración continua, servidores VPS y servicios en la nube.'],
                            ['nombre' => 'Seguridad, Auditoría y Optimización Web', 'desc' => 'Prevención de vulnerabilidades OWASP, auditorías SEO técnico y rendimiento Core Web Vitals.'],
                            ['nombre' => 'Desarrollo de Aplicaciones Web Progresivas (PWA) y Móviles', 'desc' => 'Aplicaciones con soporte offline, service workers y frameworks híbridos.'],
                        ],
                    ],
                ],
            ],
            [
                'codigo' => 'CI',
                'nombre' => 'Computación e Informática',
                'nivel' => 'Profesional Técnico',
                'duracion_semestres' => 6,
                'plan' => ['nombre' => 'Malla Curricular Modular 2024', 'anio_vigencia' => '2024'],
                'modulos' => [
                    [
                        'numero' => 1,
                        'nombre' => 'Soporte técnico y operaciones de tecnologías de la información',
                        'horas' => 240,
                        'creditos' => 6,
                        'semestres' => 'I - II',
                        'lineas' => [
                            ['nombre' => 'Soporte y Mantenimiento de Equipos de Cómputo', 'desc' => 'Diagnóstico, ensamblaje, mantenimiento preventivo/correctivo y configuración de hardware.'],
                            ['nombre' => 'Instalación y Configuración de Sistemas Operativos y Software', 'desc' => 'Despliegue de Windows/Linux, controladores, ofimática y utilitarios corporativos.'],
                            ['nombre' => 'Soporte a Usuarios y Mesa de Ayuda (Help Desk)', 'desc' => 'Atención de incidencias, registro de tickets, asistencia remota y buenas prácticas de servicio.'],
                            ['nombre' => 'Cableado Estructurado y Conectividad Básica de Redes', 'desc' => 'Instalación de puntos de red, configuración básica de routers/switches y pruebas de conectividad.'],
                        ],
                    ],
                    [
                        'numero' => 2,
                        'nombre' => 'Desarrollo e implementación de sistemas y aplicaciones',
                        'horas' => 240,
                        'creditos' => 6,
                        'semestres' => 'III - IV',
                        'lineas' => [
                            ['nombre' => 'Análisis y Desarrollo de Sistemas de Información', 'desc' => 'Levantamiento de requerimientos, modelado y construcción de soluciones para procesos del negocio.'],
                            ['nombre' => 'Programación de Aplicaciones y Automatización de Procesos', 'desc' => 'Desarrollo de aplicaciones de escritorio/web y scripts para optimizar tareas operativas.'],
                            ['nombre' => 'Diseño y Administración de Bases de Datos', 'desc' => 'Modelado, consultas SQL, respaldos, usuarios y mantenimiento de bases de datos.'],
                            ['nombre' => 'Implementación y Pruebas de Soluciones de Software', 'desc' => 'Despliegue, pruebas funcionales, documentación técnica y capacitación a usuarios.'],
                        ],
                    ],
                    [
                        'numero' => 3,
                        'nombre' => 'Gestión, seguridad y administración de infraestructura TI',
                        'horas' => 240,
                        'creditos' => 6,
                        'semestres' => 'V - VI',
                        'lineas' => [
                            ['nombre' => 'Administración de Redes y Servicios', 'desc' => 'Gestión de redes LAN/WAN, direccionamiento, servicios básicos y monitoreo.'],
                            ['nombre' => 'Seguridad Informática y Protección de la Información', 'desc' => 'Buenas prácticas, control de accesos, respaldos, antivirus y concientización en seguridad.'],
                            ['nombre' => 'Administración de Servidores y Servicios en la Nube', 'desc' => 'Configuración de servidores, virtualización básica y uso de servicios cloud.'],
                            ['nombre' => 'Gestión de Proyectos y Mejora Continua de TI', 'desc' => 'Planificación, documentación, seguimiento de proyectos tecnológicos y mejora de procesos.'],
                        ],
                    ],
                ],
            ],
        ];

        $programaPrincipal = null;
        $planPrincipal = null;
        $modulo1Principal = null;

        foreach ($programasConfig as $pConf) {
            $programa = ProgramaEstudio::updateOrCreate(
                ['codigo' => $pConf['codigo']],
                [
                    'nombre' => $pConf['nombre'],
                    'nivel' => $pConf['nivel'],
                    'duracion_semestres' => $pConf['duracion_semestres'],
                    'estado' => 'activo',
                ]
            );

            $plan = PlanEstudio::updateOrCreate(
                ['id_programa' => $programa->id_programa, 'nombre' => $pConf['plan']['nombre']],
                ['anio_vigencia' => $pConf['plan']['anio_vigencia'], 'activo' => true]
            );

            if ($pConf['codigo'] === 'DPW') {
                $programaPrincipal = $programa;
                $planPrincipal = $plan;
            }

            foreach ($pConf['modulos'] as $mConf) {
                $mod = ModuloFormativo::updateOrCreate(
                    ['id_plan' => $plan->id_plan, 'numero_modulo' => $mConf['numero']],
                    [
                        'nombre_modulo' => $mConf['nombre'],
                        'horas_requeridas' => $mConf['horas'],
                        'creditos' => $mConf['creditos'],
                        'semestres_referenciales' => $mConf['semestres'],
                        'estado' => 'activo',
                    ]
                );

                if ($pConf['codigo'] === 'DPW' && $mConf['numero'] === 1) {
                    $modulo1Principal = $mod;
                }

                foreach ($mConf['lineas'] as $lConf) {
                    LineaPractica::updateOrCreate(
                        ['id_modulo' => $mod->id_modulo, 'nombre_linea' => $lConf['nombre']],
                        ['descripcion' => $lConf['desc'], 'estado' => 'activo']
                    );
                }
            }
        }

        // Periodos Académicos
        $periodoActual = PeriodoAcademico::updateOrCreate(
            ['codigo' => '2026-I'],
            ['fecha_inicio' => '2026-03-15', 'fecha_fin' => '2026-07-31', 'activo' => true]
        );
        PeriodoAcademico::updateOrCreate(
            ['codigo' => '2026-II'],
            ['fecha_inicio' => '2026-08-15', 'fecha_fin' => '2026-12-20', 'activo' => false]
        );

        // Asignar al Docente Supervisor al Módulo I de DPW en 2026-I (comportamiento existente)
        $supervisorUser = User::where('email', 'supervisor@test.com')->first();
        if ($supervisorUser && $modulo1Principal && $periodoActual) {
            AsignacionSupervisor::updateOrCreate(
                [
                    'id_periodo' => $periodoActual->id_periodo,
                    'id_modulo' => $modulo1Principal->id_modulo,
                    'user_id' => $supervisorUser->id,
                ],
                [
                    'fecha_asignacion' => now()->toDateString(),
                    'estado' => 'activo',
                ]
            );
        }

        // Catálogo Maestro de Requisitos por Etapa
        $requisitos = [
            [
                'etapa' => 'inicio',
                'titulo' => 'Boleta de Venta / Comprobante de Compra de Carpeta EFSRT',
                'descripcion' => 'Adjuntar la boleta o recibo de compra emitido por caja del instituto.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf,jpg,jpeg,png',
                'orden' => 1,
            ],
            [
                'etapa' => 'inicio',
                'titulo' => 'Formato de Solicitud de Prácticas Preprofesionales EFSRT',
                'descripcion' => 'Formato institucional con datos del estudiante, módulo, línea y centro de prácticas.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf,docx',
                'orden' => 2,
            ],
            [
                'etapa' => 'proceso',
                'titulo' => 'Plan de Aprendizaje y Trabajo de EFSRT',
                'descripcion' => 'Cronograma de actividades y tareas acordadas con el jefe inmediato en la empresa.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf,docx',
                'orden' => 3,
            ],
            [
                'etapa' => 'proceso',
                'titulo' => 'Ficha de Control de Asistencia y Actividades Semanales',
                'descripcion' => 'Registro semanal de horas firmadas y selladas por el empleador.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf',
                'orden' => 4,
            ],
            [
                'etapa' => 'culminacion',
                'titulo' => 'Constancia de Prácticas emitida por la Empresa',
                'descripcion' => 'Documento membretado con sello de la empresa acreditando las horas cumplidas del módulo.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf',
                'orden' => 5,
            ],
            [
                'etapa' => 'culminacion',
                'titulo' => 'Ficha de Evaluación del Empleador',
                'descripcion' => 'Evaluación cualitativa y cuantitativa completada y firmada por el jefe directo.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf',
                'orden' => 6,
            ],
            [
                'etapa' => 'culminacion',
                'titulo' => 'Informe Final de EFSRT elaborado por el Estudiante',
                'descripcion' => 'Memoria descriptiva de las actividades desarrolladas, evidencias y logros alcanzados.',
                'obligatorio' => true,
                'solo_regularizacion' => false,
                'formato' => 'pdf,docx',
                'orden' => 7,
            ],
            [
                'etapa' => 'culminacion',
                'titulo' => 'Informe de regularización de prácticas EFSRT',
                'descripcion' => 'Documento presentado por el estudiante que no realizó las prácticas en el semestre correspondiente al módulo. Sustenta la regularización de sus EFSRT según normativa institucional.',
                'obligatorio' => true,
                'solo_regularizacion' => true,
                'formato' => 'pdf,docx',
                'orden' => 8,
            ],
        ];

        foreach ($requisitos as $req) {
            RequisitoEtapa::updateOrCreate(
                ['titulo' => $req['titulo']],
                [
                    'etapa' => $req['etapa'],
                    'descripcion' => $req['descripcion'],
                    'obligatorio' => $req['obligatorio'],
                    'solo_regularizacion' => $req['solo_regularizacion'] ?? false,
                    'formato_permitido' => $req['formato'],
                    'orden' => $req['orden'],
                    'estado' => 'activo',
                ]
            );
        }

        // Empresas con y sin Convenio
        Empresa::updateOrCreate(
            ['ruc' => '20601234567'],
            [
                'razon_social' => 'TechSolutions Perú S.A.C.',
                'sector_economico' => 'Desarrollo de Software y Servicios Web',
                'direccion' => 'Av. Javier Prado Este 2450, San Borja',
                'ciudad' => 'Lima',
                'telefono_empresa' => '(01) 456-7890',
                'tiene_convenio' => true,
                'estado_convenio' => 'con_convenio',
                'fecha_convenio_inicio' => '2025-01-01',
                'fecha_convenio_fin' => '2027-12-31',
                'contacto_nombre' => 'Ing. Carlos Mendoza Rios',
                'contacto_telefono' => '987654321',
                'contacto_correo' => 'cmendoza@techsolutions.pe',
            ]
        );

        Empresa::updateOrCreate(
            ['ruc' => '20509876543'],
            [
                'razon_social' => 'Agencia Digital Innova Web E.I.R.L.',
                'sector_economico' => 'Marketing Digital y Maquetación Web',
                'direccion' => 'Calle Los Nogales 320, San Isidro',
                'ciudad' => 'Lima',
                'telefono_empresa' => '(01) 234-5678',
                'tiene_convenio' => true,
                'estado_convenio' => 'con_convenio',
                'fecha_convenio_inicio' => '2025-06-01',
                'fecha_convenio_fin' => '2027-05-31',
                'contacto_nombre' => 'Lic. María Elena Torres',
                'contacto_telefono' => '998877665',
                'contacto_correo' => 'mtorres@innovaweb.com',
            ]
        );

        Empresa::updateOrCreate(
            ['ruc' => '20401122334'],
            [
                'razon_social' => 'Consultora Creativa Byte S.A.',
                'sector_economico' => 'Diseño Gráfico y Portales Web',
                'direccion' => 'Av. Arequipa 1280, Miraflores',
                'ciudad' => 'Lima',
                'telefono_empresa' => '(01) 345-6789',
                'tiene_convenio' => false,
                'estado_convenio' => 'en_tramite',
                'contacto_nombre' => 'Renzo Castro Vega',
                'contacto_telefono' => '912345678',
                'contacto_correo' => 'rcastro@creativabyte.com',
            ]
        );

        // Asociar estudiante de prueba al programa y plan principal (DPW)
        $estudiante = Estudiante::where('correo', 'estudiante@test.com')->first();
        if ($estudiante && $programaPrincipal && $planPrincipal) {
            $estudiante->update([
                'id_programa' => $programaPrincipal->id_programa,
                'id_plan' => $planPrincipal->id_plan,
                'semestre_actual' => 2,
            ]);
        }
    }
}
