<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Session;

/** Escape for HTML. Every value printed by a view goes through this. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(['r' => $route] + $params);
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Session::token()) . '">';
}

function fmt_date(?string $value): string
{
    return $value ? date('d M Y', strtotime($value)) : '—';
}

function fmt_datetime(?string $value): string
{
    return $value ? date('d M Y, H:i', strtotime($value)) : '—';
}

function money(mixed $value): string
{
    return Config::get('currency') . number_format((float) $value, 2);
}

function age(string $dateOfBirth): int
{
    return (new DateTime($dateOfBirth))->diff(new DateTime('today'))->y;
}

/** 'lab_technician' becomes 'Lab technician'. */
function label(?string $value): string
{
    return ucfirst(str_replace('_', ' ', (string) $value));
}

function badge(?string $status): string
{
    $tone = match ($status) {
        'active', 'completed', 'dispensed', 'successful', 'paid', 'functioning', 'done' => 'good',
        'pending', 'requested', 'scheduled', 'in_progress', 'maintenance' => 'warn',
        'faulty', 'unsuccessful', 'inactive', 'low_stock' => 'bad',
        default => 'neutral',
    };
    return '<span class="badge badge-' . $tone . '">' . e(label($status)) . '</span>';
}

/** Escaped text that keeps its line breaks. */
function multiline(?string $text): string
{
    return nl2br(e($text), false);
}

/** A button that submits a POST. Anything that changes data uses one of these, never a link. */
function post_button(string $route, array $params, string $text, string $class = 'btn', ?string $confirm = null): string
{
    return '<form method="post" class="inline" action="' . e(url($route, $params)) . '"'
        . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . csrf_field() . '<button class="' . e($class) . '">' . e($text) . '</button></form>';
}
