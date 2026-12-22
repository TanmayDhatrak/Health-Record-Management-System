<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\View;

final class AuthController extends Controller
{
    public function loginForm(): string
    {
        return Auth::user() ? $this->redirect('dashboard') : $this->page();
    }

    public function login(): string
    {
        $login = is_string($_POST['login'] ?? null) ? $_POST['login'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = Auth::attempt($login, $password);
        return $error === null ? $this->redirect('dashboard') : $this->page($login, $error);
    }

    public function logout(): string
    {
        Auth::signOut();
        return $this->redirect('login', [], 'You are signed out.');
    }

    public function forgot(): string
    {
        return View::render('auth/forgot', ['title' => 'Reset your password'], 'guest');
    }

    public function requestReset(): string
    {
        $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
        $id = Db::value('SELECT id FROM users WHERE (email = ? OR staff_number = ?) AND is_active = 1', [$login, $login]);
        if ($id && !Db::value("SELECT 1 FROM password_requests WHERE user_id = ? AND status = 'pending'", [$id])) {
            Db::insert('password_requests', ['user_id' => $id]);
        }
        // The same reply either way, so this page cannot be used to find out who has an account.
        return $this->redirect('login', [], 'If that account exists, an administrator has been asked to reset its password.');
    }

    private function page(string $login = '', ?string $error = null): string
    {
        if ($error) {
            http_response_code(422);
        }
        return View::render('auth/login', ['title' => 'Sign in', 'login' => $login, 'error' => $error], 'guest');
    }
}
