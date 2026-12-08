<?php

declare(strict_types=1);

$database = [
    'driver' => 'pgsql',
    'host' => getenv('DB_HOST') ?: 'postgres',
    'port' => getenv('DB_PORT') ?: '5432',
    'database' => getenv('DB_NAME') ?: 'webl',
    'username' => getenv('DB_USER') ?: 'webl',
    'charset' => 'utf8',
    'prefix' => '',
    'schema' => 'public',
    'options' => [PDO::ATTR_TIMEOUT => 3],
];

$encryptedPassword = getenv('DB_PASSWORD_ENCRYPTED');
$database['password'] = $encryptedPassword !== false && $encryptedPassword !== ''
    ? $encryptedPassword
    : (string) getenv('DB_PASSWORD');

return [
    'local' => ['database' => $database],
    'production' => ['database' => array_replace($database, [
        'password' => $encryptedPassword,
    ])],
];
