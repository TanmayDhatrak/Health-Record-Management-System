<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const MAX_FAILURES = 5;
    private const MAX_FAILURES_PER_IP = 30;
    private const WINDOW_MINUTES = 15;
    // Verified when the account does not exist, so both cases take the same time.
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    private static ?array $user = null;

    /** Load the signed-in user fresh on every request, so a disabled account stops working at once. */
    public static function boot(): void
    {
        self::$user = null;
        if (empty($_SESSION['user_id'])) {
            return;
        }
        $user = Db::one('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']]);
        // The stamp changes with the password, which signs out other sessions.
        if ($user && hash_equals(self::stamp($user['password_hash']), $_SESSION['stamp'] ?? '')) {
            self::$user = $user;
        } else {
            Session::reset();
        }
    }

    /** Returns an error message, or null on success. */
    public static function attempt(string $login, string $password): ?string
    {
        $login = mb_strtolower(mb_substr(trim($login), 0, 190));
        $ip = self::ip();
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
        $byLogin = Db::value('SELECT COUNT(*) FROM login_attempts WHERE login = ? AND attempted_at > ?', [$login, $since]);
        $byIp = Db::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?', [$ip, $since]);
        if ($byLogin >= self::MAX_FAILURES || $byIp >= self::MAX_FAILURES_PER_IP) {
            return 'Too many failed attempts. Try again in ' . self::WINDOW_MINUTES . ' minutes.';
        }

        $user = Db::one('SELECT * FROM users WHERE email = ? OR staff_number = ?', [$login, $login]);
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);
        if (!$user || !$valid || !$user['is_active']) {
            Db::insert('login_attempts', ['login' => $login, 'ip' => $ip]);
            Audit::log('login.failed', $user['id'] ?? null, null, $user['id'] ?? null);
            return 'Those sign-in details are not correct.';
        }

        Db::run('DELETE FROM login_attempts WHERE login = ? OR attempted_at < ?', [$login, $since]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            Db::update('users', (int) $user['id'], ['password_hash' => $user['password_hash']]);
        }
        self::signIn($user);
        Audit::log('login', (int) $user['id']);
        return null;
    }

    public static function signIn(array $user): void
    {
        Session::reset();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['stamp'] = self::stamp($user['password_hash']);
        $_SESSION['seen'] = time();
        self::$user = $user;
    }

    public static function signOut(): void
    {
        Audit::log('logout', self::id());
        Session::reset();
        self::$user = null;
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user ? (int) self::$user['id'] : null;
    }

    public static function can(string $permission): bool
    {
        static $roles = null;
        $roles ??= require Config::path('config/permissions.php');
        $granted = $roles[self::$user['role'] ?? ''] ?? [];
        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    public static function require(string $permission): void
    {
        if (!self::can($permission)) {
            throw new HttpException(403, 'Your role does not have access to this page.');
        }
    }

    public static function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'cli';
    }

    private static function stamp(string $hash): string
    {
        return hash('sha256', $hash);
    }
}
