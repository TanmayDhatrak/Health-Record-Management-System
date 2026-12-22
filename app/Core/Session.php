<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        session_name('hrms_session');
        session_set_cookie_params([
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();

        $limit = Config::get('idle_minutes') * 60;
        if (isset($_SESSION['seen'], $_SESSION['user_id']) && time() - $_SESSION['seen'] > $limit) {
            self::reset();
            self::flash('error', 'You were signed out after a period of inactivity.');
        }
        $_SESSION['seen'] = time();
    }

    /** Drop everything and issue a new session id. */
    public static function reset(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function token(): string
    {
        return $_SESSION['token'] ??= bin2hex(random_bytes(32));
    }

    public static function checkToken(mixed $given): bool
    {
        return is_string($given) && hash_equals(self::token(), $given);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = [$type, $message];
    }

    public static function takeFlash(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }
}
