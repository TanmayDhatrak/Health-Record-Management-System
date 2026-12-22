<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Render a view inside a layout. Pass null as the layout for a bare fragment. */
    public static function render(string $view, array $data = [], ?string $layout = 'app'): string
    {
        $content = self::file($view, $data);
        return $layout === null ? $content : self::file("layouts/$layout", ['content' => $content, 'title' => $data['title'] ?? '']);
    }

    private static function file(string $__view, array $__data): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require Config::path("app/Views/$__view.php");
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
