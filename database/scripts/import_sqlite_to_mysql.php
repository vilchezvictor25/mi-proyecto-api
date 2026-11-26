<?php
/**
 * Importación puntual de SQLite -> MySQL para EFSRT.
 *
 * Conserva los IDs originales y las relaciones. La base SQLite de origen NO se modifica.
 * Uso: php database/scripts/import_sqlite_to_mysql.php
 */

declare(strict_types=1);

$sqlitePath = __DIR__ . '/../database.sqlite';
$mysqlDsn   = 'mysql:host=127.0.0.1;port=3308;dbname=efsrt_db;charset=utf8mb4';
$mysqlUser  = 'root';
$mysqlPass  = 'root';

if (!is_file($sqlitePath)) {
    fwrite(STDERR, "No se encontró la base SQLite en: {$sqlitePath}\n");
    exit(1);
}

try {
    $src = new PDO('sqlite:' . $sqlitePath);
    $src->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $tgt = new PDO($mysqlDsn, $mysqlUser, $mysqlPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, 'Error de conexión: ' . $e->getMessage() . "\n");
    exit(1);
}

$src->exec("PRAGMA foreign_keys = OFF");
$tgt->exec('SET FOREIGN_KEY_CHECKS = 0');
$tgt->exec('SET UNIQUE_CHECKS = 0');

// Orden lógico; con FOREIGN_KEY_CHECKS=0 el orden estricto no es crítico.
$tablas = [
    'users',
    'password_reset_tokens',
    'sessions',
    'personal_access_tokens',
    'carreras',
    'documentos',
    'encargados',
    'carpetas',
    'modulos',
    'empresas',
    'estudiantes',
    'supervisores',
    'documentos_estudiante',
    'programas_estudio',
    'planes_estudio',
    'modulos_formativos',
    'lineas_practica',
    'periodos_academicos',
    'asignaciones_supervisor',
    'carpetas_practica',
    'requisitos_etapa',
    'entregas_requisito',
    'supervisiones_practica',
    'cache',
    'cache_locks',
    'jobs',
    'job_batches',
    'failed_jobs',
    'migrations',
];

function qsqlite(string $name): string
{
    return '"' . str_replace('"', '""', $name) . '"';
}

function qmysql(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function tablaExiste(PDO $pdo, string $tabla, string $driver): bool
{
    if ($driver === 'sqlite') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name=?");
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    }
    $stmt->execute([$tabla]);
    return (int) $stmt->fetchColumn() > 0;
}

function columnasSqlite(PDO $pdo, string $tabla): array
{
    $rows = $pdo->query('PRAGMA table_info(' . qsqlite($tabla) . ')')->fetchAll(PDO::FETCH_ASSOC);
    return array_column($rows, 'name');
}

function columnasMysql(PDO $pdo, string $tabla): array
{
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME, IS_NULLABLE, DATA_TYPE
         FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ?
         ORDER BY ORDINAL_POSITION'
    );
    $stmt->execute([$tabla]);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $out[$col['COLUMN_NAME']] = [
            'nullable' => $col['IS_NULLABLE'] === 'YES',
            'type' => strtolower($col['DATA_TYPE']),
        ];
    }
    return $out;
}

$resumen = [];

foreach ($tablas as $tabla) {
    if (!tablaExiste($src, $tabla, 'sqlite')) {
        echo "  - $tabla: no existe en SQLite, se omite\n";
        continue;
    }
    if (!tablaExiste($tgt, $tabla, 'mysql')) {
        echo "  ! $tabla: no existe en MySQL, se omite\n";
        continue;
    }

    $srcCols = columnasSqlite($src, $tabla);
    $tgtCols = columnasMysql($tgt, $tabla);

    $comunes = [];
    foreach ($srcCols as $col) {
        if (isset($tgtCols[$col])) {
            $comunes[] = $col;
        }
    }

    if (!$comunes) {
        echo "  ! $tabla: sin columnas comunes, se omite\n";
        continue;
    }

    $totalOrigen = (int) $src->query('SELECT COUNT(*) FROM ' . qsqlite($tabla))->fetchColumn();

    $tgt->exec('DELETE FROM ' . qmysql($tabla));

    $select = implode(', ', array_map('qsqlite', $comunes));
    $filas = $src->query('SELECT ' . $select . ' FROM ' . qsqlite($tabla))->fetchAll(PDO::FETCH_ASSOC);

    $insertCols = implode(', ', array_map('qmysql', $comunes));
    $placeholders = implode(', ', array_fill(0, count($comunes), '?'));
    $insert = $tgt->prepare('INSERT INTO ' . qmysql($tabla) . ' (' . $insertCols . ') VALUES (' . $placeholders . ')');

    $tiposFecha = ['date', 'datetime', 'timestamp'];
    foreach ($filas as $fila) {
        $i = 1;
        foreach ($comunes as $col) {
            $valor = $fila[$col];
            $meta = $tgtCols[$col];

            if ($valor === '' && in_array($meta['type'], $tiposFecha, true) && $meta['nullable']) {
                $valor = null;
            }

            if ($valor === null) {
                $insert->bindValue($i++, null, PDO::PARAM_NULL);
            } elseif (is_int($valor)) {
                $insert->bindValue($i++, $valor, PDO::PARAM_INT);
            } else {
                $insert->bindValue($i++, (string) $valor, PDO::PARAM_STR);
            }
        }
        $insert->execute();
    }

    $totalDestino = (int) $tgt->query('SELECT COUNT(*) FROM ' . qmysql($tabla))->fetchColumn();
    $estado = $totalOrigen === $totalDestino ? 'OK' : 'DESAJUSTE';
    $resumen[] = [$tabla, $totalOrigen, $totalDestino, $estado];
    printf("  %-32s %5d -> %5d  %s\n", $tabla, $totalOrigen, $totalDestino, $estado);
}

$tgt->exec('SET UNIQUE_CHECKS = 1');
$tgt->exec('SET FOREIGN_KEY_CHECKS = 1');
$src->exec("PRAGMA foreign_keys = ON");

echo "\nResumen:\n";
$fallos = 0;
foreach ($resumen as [$tabla, $origen, $destino, $estado]) {
    if ($estado !== 'OK') {
        $fallos++;
        echo "  DESAJUSTE en $tabla: SQLite=$origen MySQL=$destino\n";
    }
}

if ($fallos > 0) {
    fwrite(STDERR, "\nLa importación terminó con desajustes. Revisa la salida.\n");
    exit(1);
}

echo "\nImportación completada. IDs y relaciones conservados.\n";
