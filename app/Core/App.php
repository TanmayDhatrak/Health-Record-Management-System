<?php
declare(strict_types=1);

namespace App\Core;

final class App
{
    /** Every request passes through here: route, method, sign-in, permission and CSRF are checked in one place. */
    public static function run(): void
    {
        try {
            self::headers();
            Session::start();
            Auth::boot();
            echo self::dispatch();
        } catch (HttpException $e) {
            self::fail($e->status, $e->getMessage());
        } catch (\Throwable $e) {
            error_log((string) $e);
            if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
                self::fail(409, 'A record with these details already exists. Go back and check your entry.');
                return;
            }
            $message = $e instanceof \PDOException && str_contains($e->getMessage(), 'SQLSTATE[HY000] [')
                ? 'The database is not reachable. Check that MySQL is running and that database/install.php has been run.'
                : 'Something went wrong on our side. The error has been logged.';
            self::fail(500, Config::get('debug') ? $e->getMessage() : $message);
        }
    }

    private static function dispatch(): string
    {
        $routes = require Config::path('config/routes.php');
        $name = $_GET['r'] ?? 'dashboard';
        if (!is_string($name) || !isset($routes[$name])) {
            throw new HttpException(404, 'That page does not exist.');
        }
        [$method, $class, $action, $permission] = $routes[$name];
        $given = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
        if ($given !== $method) {
            header("Allow: $method");
            throw new HttpException(405, 'That action cannot be opened as a link.');
        }

        if ($permission !== 'public') {
            $user = Auth::user();
            if (!$user) {
                header('Location: ' . url('login'), true, 303);
                return '';
            }
            if ($user['must_change_password'] && !in_array($name, ['profile.password', 'profile.password.save', 'logout'], true)) {
                header('Location: ' . url('profile.password'), true, 303);
                return '';
            }
            if ($permission !== 'auth') {
                Auth::require($permission);
            }
        }
        if ($method === 'POST' && !Session::checkToken($_POST['_token'] ?? null)) {
            throw new HttpException(419, 'This form has expired. Go back, reload the page and try again.');
        }

        $controller = new $class(...array_slice($routes[$name], 4));
        return $controller->$action();
    }

    private static function headers(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store');
    }

    private static function fail(int $status, string $message): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }
        echo View::render('errors/error', ['title' => "Error $status", 'status' => $status, 'message' => $message], 'guest');
    }
}
