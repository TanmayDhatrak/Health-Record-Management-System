<?php
declare(strict_types=1);

$file = dirname(__DIR__) . '/.env';
$env = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
// Real environment variables win over the .env file.
$get = static function (string $key, string $default) use ($env): string {
    $value = getenv($key);
    return $value !== false ? $value : (string) ($env[$key] ?? $default);
};

return [
    'name'         => $get('APP_NAME', 'Health Record Management System'),
    'debug'        => filter_var($get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'timezone'     => $get('APP_TIMEZONE', 'UTC'),
    'currency'     => $get('APP_CURRENCY', '$'),
    'idle_minutes' => max(1, (int) $get('SESSION_IDLE_MINUTES', '30')),
    'db' => [
        'host' => $get('DB_HOST', '127.0.0.1'),
        'port' => (int) $get('DB_PORT', '3306'),
        'name' => $get('DB_NAME', 'hrms'),
        'user' => $get('DB_USER', 'root'),
        'pass' => $get('DB_PASS', ''),
    ],
];
