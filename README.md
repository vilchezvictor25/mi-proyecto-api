# EFSRT - API REST Backend

Sistema de gestión de prácticas preprofesionales. API REST construida con **Laravel 13** + **PHP 8.4** + **Sanctum**.

---

## Tabla de Contenidos

- [Instalación](#instalación)
- [Ejecución](#ejecución)
- [Autenticación](#autenticación)
- [Cuentas de Prueba](#cuentas-de-prueba)
- [Endpoints](#endpoints)
  - [Auth](#auth)
  - [Carreras](#carreras)
  - [Estudiantes](#estudiantes)
  - [Supervisores](#supervisores)
  - [Módulos](#módulos)
  - [Carpetas](#carpetas)
  - [Documentos](#documentos)
  - [Empresas](#empresas)
  - [Encargados](#encargados)
- [Estructura del Proyecto](#estructura-del-proyecto)
- [Base de Datos](#base-de-datos)
- [Testing](#testing)
- [Cobertura](#cobertura)

---

## Instalación

```bash
cd mi-proyecto-api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

El servidor queda disponible en **http://localhost:8000**.

### Variables de Entorno

| Variable | Valor |
|----------|-------|
| `DB_CONNECTION` | `sqlite` |
| `DB_DATABASE` | `database/database.sqlite` |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost:3000` |
| `FRONTEND_URL` | `http://localhost:3000` |

---

## Ejecución

```bash
php artisan serve
```

Backend: `http://localhost:8000`

Para iniciar backend + frontend juntos, ejecutar `iniciar.bat` desde la raíz del proyecto.

---

## Autenticación

La API utiliza **Laravel Sanctum** con tokens Bearer.

### Headers Requeridos

```
Content-Type: application/json
Accept: application/json
Authorization: Bearer {token}
```

### Flujo

1. Enviar `POST /api/login` con email y contraseña.
2. Recibir el `token` en la respuesta.
3. Incluir el token en todas las peticiones subsiguientes.

### Ejemplo con cURL

```bash
# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@test.com","password":"1234567"}'

# Respuesta
{
  "user": {
    "id": 1,
    "name": "Administrador Test",
    "email": "admin@test.com",
    "roles": "admin"
  },
  "token": "3|abc123..."
}

# Petición autenticada
curl http://localhost:8000/api/user \
  -H "Authorization: Bearer 3|abc123..."
```

---

## Cuentas de Prueba

| Rol | Email | Contraseña |
|-----|-------|------------|
| Admin | admin@test.com | 1234567 |
| Supervisor | supervisor@test.com | 1234567 |
| Estudiante | estudiante@test.com | 1234567 |

---

## Endpoints

### Auth

| Método | Endpoint | Descripción | Auth |
|--------|----------|-------------|------|
| `POST` | `/api/login` | Iniciar sesión | No |
| `POST` | `/api/logout` | Cerrar sesión | Sí |
| `GET` | `/api/user` | Obtener usuario autenticado | Sí |

#### POST /api/login

**Request:**
```json
{
  "email": "admin@test.com",
  "password": "1234567"
}
```

**Response 200:**
```json
{
  "user": {
    "id": 1,
    "name": "Administrador Test",
    "email": "admin@test.com",
    "roles": "admin",
    "estado": "activo"
  },
  "token": "3|MsX5rI7E3aSGAl114IR82mMWdwzbdeUfAgKuFYGl51d05313"
}
```

**Response 401:**
```json
{ "message": "Credenciales incorrectas" }
```

**Response 422 (validación):**
```json
{
  "message": "The email field is required.",
  "errors": { "email": ["The email field is required."] }
}
```

---

### Carreras

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/carreras` | Listar todas las carreras |
| `POST` | `/api/carreras` | Crear carrera |
| `GET` | `/api/carreras/{id}` | Obtener carrera |
| `PUT` | `/api/carreras/{id}` | Actualizar carrera |
| `DELETE` | `/api/carreras/{id}` | Eliminar carrera |

**Campos:**
```json
{
  "nombre_carrera": "Sistemas Computacionales",
  "duracion": "4 anos",
  "estado": "activo"
}
```

**Response 200 (crear):**
```json
{
  "mensaje": "Carrera creada",
  "resultado": { "id_carrera": 1, "nombre_carrera": "Sistemas Computacionales", ... }
}
```

---

### Estudiantes

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/estudiantes` | Listar estudiantes |
| `POST` | `/api/estudiantes` | Crear estudiante |
| `GET` | `/api/estudiantes/{id}` | Obtener estudiante |
| `PUT` | `/api/estudiantes/{id}` | Actualizar estudiante |
| `DELETE` | `/api/estudiantes/{id}` | Eliminar estudiante |

**Campos:**
```json
{
  "codigo_estudiante": "EST001",
  "nombres": "Juan",
  "apellidos": "Perez",
  "correo": "juan@test.com",
  "telefono": "0991234567",
  "dni": "1234567890",
  "estado": "activo"
}
```

> **Nota:** Al crear un estudiante se genera automáticamente un usuario con rol `estudiante` y contraseña `1234567`. Al eliminarlo, el usuario asociado también se elimina.

---

### Supervisores

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/supervisores` | Listar supervisores |
| `POST` | `/api/supervisores` | Crear supervisor |
| `GET` | `/api/supervisores/{id}` | Obtener supervisor |
| `PUT` | `/api/supervisores/{id}` | Actualizar supervisor |
| `DELETE` | `/api/supervisores/{id}` | Eliminar supervisor |

**Campos:**
```json
{
  "codigo_supervisor": "SUP001",
  "nombres": "Maria",
  "apellidos": "Garcia",
  "correo": "maria@test.com",
  "telefono": "0997654321",
  "dni": "0987654321",
  "estado": "activo"
}
```

> **Nota:** Al crear un supervisor se genera automáticamente un usuario con rol `supervisor` y contraseña `1234567`.

---

### Módulos

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/modulos` | Listar módulos |
| `POST` | `/api/modulos` | Crear módulo |
| `GET` | `/api/modulos/{id}` | Obtener módulo |
| `PUT` | `/api/modulos/{id}` | Actualizar módulo |
| `DELETE` | `/api/modulos/{id}` | Eliminar módulo |

**Campos:**
```json
{
  "id_estudiante": 1,
  "numero_modulo": 1,
  "nombre_modulo": "Desarrollo Web",
  "nota_final": 8.5,
  "fecha_inicio": "2026-03-01",
  "fecha_fin": "2026-06-30",
  "estado": "activo"
}
```

---

### Carpetas

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/carpetas` | Listar carpetas |
| `POST` | `/api/carpetas` | Crear carpeta |
| `GET` | `/api/carpetas/{id}` | Obtener carpeta |
| `PUT` | `/api/carpetas/{id}` | Actualizar carpeta |
| `DELETE` | `/api/carpetas/{id}` | Eliminar carpeta |

**Campos:**
```json
{
  "id_documento": 1,
  "id_supervisor": 1,
  "horas_acumuladas": 120,
  "horas_requeridas": 480,
  "fecha_inicio_practicas": "2026-03-01",
  "fecha_fin_practicas": "2026-12-15",
  "estado_general": "activo"
}
```

---

### Documentos

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/documentos` | Listar documentos |
| `POST` | `/api/documentos` | Crear documento |
| `GET` | `/api/documentos/{id}` | Obtener documento |
| `PUT` | `/api/documentos/{id}` | Actualizar documento |
| `DELETE` | `/api/documentos/{id}` | Eliminar documento |

**Campos:**
```json
{
  "titulo": "Informe Final",
  "descripcion": "Informe de prácticas preprofesionales",
  "archivo_url": "/docs/informe.pdf",
  "estado": "activo"
}
```

---

### Empresas

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/empresas` | Listar empresas |
| `POST` | `/api/empresas` | Crear empresa |
| `GET` | `/api/empresas/{id}` | Obtener empresa |
| `PUT` | `/api/empresas/{id}` | Actualizar empresa |
| `DELETE` | `/api/empresas/{id}` | Eliminar empresa |

**Campos:**
```json
{
  "id_carpeta": 1,
  "ruc": "1234567890123",
  "razon_social": "TechCorp S.A.",
  "sector_economico": "Tecnologia",
  "direccion": "Av. Principal 123",
  "ciudad": "Guayaquil",
  "telefono_empresa": "0991112233"
}
```

---

### Encargados

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/encargados` | Listar encargados |
| `POST` | `/api/encargados` | Crear encargado |
| `GET` | `/api/encargados/{id}` | Obtener encargado |
| `PUT` | `/api/encargados/{id}` | Actualizar encargado |
| `DELETE` | `/api/encargados/{id}` | Eliminar encargado |

**Campos:**
```json
{
  "codigo_encargado": "ENC001",
  "nombres": "Carlos",
  "apellidos": "Torres",
  "correo": "carlos@test.com",
  "telefono": "0998887766",
  "dni": "1122334455",
  "empresa": "TechCorp S.A.",
  "cargo": "Gerente de TI",
  "estado": "activo"
}
```

---

## Códigos de Respuesta

| Código | Descripción |
|--------|-------------|
| `200` | OK - Petición exitosa |
| `201` | Created - Recurso creado |
| `401` | Unauthorized - No autenticado o token inválido |
| `404` | Not Found - Recurso no encontrado |
| `422` | Unprocessable Entity - Error de validación |
| `500` | Server Error - Error interno del servidor |

---

## Estructura del Proyecto

```
mi-proyecto-api/
├── app/
│   ├── Http/Controllers/     # 10 controllers (Auth + 8 CRUD + base)
│   ├── Models/               # 9 models (User + 8 entidades)
│   └── Providers/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/           # 12 migrations
│   └── seeders/              # 3 seeders
├── public/
├── routes/
│   └── api.php               # Rutas API
├── storage/
├── tests/
│   ├── Feature/              # 9 archivos de tests de integración
│   └── Unit/Models/          # 9 archivos de tests unitarios
├── phpunit.xml
├── composer.json
└── .env
```

---

## Base de Datos

### Tablas

| Tabla | PK | Descripción |
|-------|----|-------------|
| `users` | `id` | Usuarios del sistema (admin, supervisor, estudiante) |
| `carreras` | `id_carrera` | Programas académicos |
| `estudiantes` | `id_estudiante` | Registro de estudiantes |
| `supervisores` | `id_supervisor` | Personal de supervisión |
| `modulos` | `id_modulo` | Módulos formativos |
| `carpetas` | `id_carpeta` | Carpetas de práctica |
| `documentos` | `id_documento` | Documentos e informes |
| `empresas` | `id_empresa` | Empresas colaboradoras |
| `encargados` | `id_encargado` | Personal de empresas |
| `personal_access_tokens` | `id` | Tokens de autenticación (Sanctum) |

### Seeder

El seeder inicial crea:
- 1 usuario admin (`admin@test.com` / `1234567`)
- 1 usuario supervisor (`supervisor@test.com` / `1234567`)
- 1 usuario estudiante (`estudiante@test.com` / `1234567`)
- 5 carreras de ejemplo

---

## Testing

```bash
# Ejecutar todos los tests
php artisan test

# Ejecutar con cobertura
php artisan test --coverage

# Solo unit tests
php artisan test --testsuite=Unit

# Solo feature tests
php artisan test --testsuite=Feature
```

### Resultados

| Métrica | Resultado |
|---------|-----------|
| Tests totales | **75** |
| Assertions | **125** |
| Lines Covered | **100%** |
| Methods | **100%** |
| Classes | **100%** |

### Cobertura

```bash
php artisan test --coverage
```

Reportes generados:
- `coverage-report.html` — Dashboard visual
- `coverage-report/` — Reporte HTML nativo
- `coverage.xml` — Formato Clover
- `coverage.txt` — Formato texto

---

## Tecnologías

| Tecnología | Versión |
|------------|---------|
| PHP | 8.4.21 |
| Laravel | 13.x |
| Laravel Sanctum | 4.3 |
| PHPUnit | 12.5 |
| Xdebug | Coverage |
| SQLite | Base de datos |
| Node.js | 26.x |
| Next.js | 14.2.5 |

---

## Licencia

MIT License
