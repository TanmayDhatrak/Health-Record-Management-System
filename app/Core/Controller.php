<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function redirect(string $route, array $params = [], ?string $success = null, ?string $error = null): string
    {
        if ($success !== null) {
            Session::flash('success', $success);
        }
        if ($error !== null) {
            Session::flash('error', $error);
        }
        header('Location: ' . url($route, $params), true, 303);
        return '';
    }

    /** The row named by a request parameter, or a 404. */
    protected function find(string $sql, string $param = 'id'): array
    {
        return Db::one($sql, [$this->id($param)]) ?? throw new HttpException(404, 'That record does not exist.');
    }

    protected function id(string $param = 'id'): int
    {
        $value = $_GET[$param] ?? '';
        return is_string($value) && ctype_digit($value) && strlen($value) < 10 ? (int) $value : 0;
    }

    /** Show a form, or show it again with errors after a failed submit. */
    protected function form(string $title, array $fields, string $action, string $back, array $values = [], array $errors = [], array $extra = []): string
    {
        if ($errors) {
            http_response_code(422);
        }
        return View::render('partials/form', compact('title', 'fields', 'action', 'back', 'values', 'errors') + $extra + [
            'submit' => 'Save', 'intro' => null, 'after' => null, 'below' => null,
        ]);
    }
}
