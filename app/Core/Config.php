<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $values = [];
    private static string $root = '';

    public static function load(string $root): void
    {
        self::$root = $root;
        self::$values = require $root . '/config/config.php';
    }

    public static function get(string $key): mixed
    {
        return self::$values[$key];
    }

    public static function path(string $relative): string
    {
        return self::$root . '/' . $relative;
    }
}
