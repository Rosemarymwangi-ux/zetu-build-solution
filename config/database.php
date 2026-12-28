<?php
declare(strict_types=1);

require_once __DIR__ . '/constants.php';

/**
 * Read database settings from the process environment.
 *
 * XAMPP's local MySQL defaults are provided only as a development convenience.
 * Production deployments should set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD.
 */
function database_config(): array
{
    $port = getenv('DB_PORT');
    if ($port === false || $port === '') {
        $port = 3306;
    } elseif (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new InvalidArgumentException('DB_PORT must be a valid TCP port number.');
    } else {
        $port = (int) $port;
    }
    $databaseName = getenv('DB_NAME');

    return [
        'host' => getenv('DB_HOST') !== false ? (string) getenv('DB_HOST') : '127.0.0.1',
        'port' => $port,
        'database' => ($databaseName !== false && $databaseName !== '') ? $databaseName : EXPECTED_DATABASE_NAME,
        'username' => getenv('DB_USER') !== false ? (string) getenv('DB_USER') : 'root',
        'password' => getenv('DB_PASSWORD') !== false ? (string) getenv('DB_PASSWORD') : '',
        'charset' => 'utf8mb4',
    ];
}