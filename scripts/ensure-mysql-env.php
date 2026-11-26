<?php
/**
 * Asegura que el archivo .env del backend apunte al MySQL de Docker.
 * Lo usan iniciar.bat e instalar.bat.
 */

declare(strict_types=1);

$envPath = $argv[1] ?? (__DIR__ . '/../.env');

$valores = [
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3308',
    'DB_NAME' => 'efsrt_db',
    'DB_USER' => 'root',
    'DB_PASSWORD' => 'root',
];

if (!is_file($envPath)) {
    $contenido = implode("\n", [
        'APP_NAME=Laravel',
        'APP_ENV=local',
        'APP_KEY=',
        'APP_DEBUG=true',
        'APP_URL=http://127.0.0.1:8000',
        'FRONTEND_URL=http://localhost:3000',
        '',
        'LOG_CHANNEL=stack',
        'LOG_LEVEL=debug',
        '',
        'SESSION_DRIVER=database',
        'QUEUE_CONNECTION=database',
        'CACHE_STORE=database',
        'FILESYSTEM_DISK=local',
        'BROADCAST_CONNECTION=log',
        '',
        'MAIL_MAILER=log',
        '',
    ]);
} else {
    $contenido = file_get_contents($envPath);
}

foreach ($valores as $clave => $valor) {
    $patron = '/^\s*#?\s*' . preg_quote($clave, '/') . '\s*=.*$/m';
    if (preg_match($patron, $contenido)) {
        $contenido = preg_replace($patron, $clave . '=' . $valor, $contenido, 1);
    } else {
        $contenido = rtrim($contenido) . "\n" . $clave . '=' . $valor . "\n";
    }
}

file_put_contents($envPath, rtrim($contenido) . "\n");

echo "Configuración MySQL verificada en {$envPath}\n";
