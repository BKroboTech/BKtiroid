<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Plain PHP templates. A template name "auth/pin" resolves to
 * app/Views/auth/pin.php; "install:step1" resolves to install/views/step1.php.
 * The layout receives the rendered template as $content.
 */
final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::renderFile(self::resolve($template), $data);
        if ($layout === null) {
            return $content;
        }

        return self::renderFile(self::resolve($layout), $data + ['content' => $content]);
    }

    private static function resolve(string $name): string
    {
        if (preg_match('/^(?:(install):)?([a-z0-9_\-\/]+)$/i', $name, $m) !== 1 || str_contains($name, '..')) {
            throw new RuntimeException('Invalid view name.');
        }
        $base = $m[1] === 'install' ? Paths::root('install/views') : Paths::root('app/Views');
        $file = $base . '/' . $m[2] . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $name);
        }

        return $file;
    }

    /** @param array<string, mixed> $data */
    private static function renderFile(string $__file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
