<?php

declare(strict_types=1);

namespace Pipe;

/**
 * Returns a renderer for plain-PHP templates stored under $views_path:
 *
 *     $render = view(__DIR__ . '/views');
 *     echo $render('layouts/main.php', ['title' => 'Home']);
 *
 * Inside a template every key of $vars is a local variable, and $render is available for
 * nested rendering. Template paths are resolved inside $views_path only: "..", absolute paths
 * and symlinks that lead outside it are rejected. Output is not escaped automatically.
 */
function view(string $views_path = "./"): callable
{
    $render = function (string $path, array $vars = []) use ($views_path, &$render): string {
        $file = resolve_view_path($views_path, $path);
        $vars['render'] = $render;

        $level = ob_get_level();
        ob_start();
        try {
            // No named locals: the template sees exactly $vars (+ $render), nothing else.
            (static function (): void {
                extract(func_get_arg(1));
                include func_get_arg(0);
            })($file, $vars);
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }

        $output = '';
        while (ob_get_level() > $level) {
            $output = ob_get_clean() . $output;
        }

        return $output;
    };

    return $render;
}

/**
 * Set the views directory for render(), once, in your setup code:
 *
 *     Pipe\views(__DIR__ . '/templates');
 *
 * Calling it again switches the directory.
 *
 * @throws ViewNotFoundException when the directory does not exist
 */
function views(string $views_path): void
{
    if (!is_dir($views_path)) {
        throw new ViewNotFoundException("The views directory $views_path does not exist.");
    }

    default_view(view($views_path));
}

/**
 * Render a template from the directory set with views(), anywhere: pages, commands, templates.
 *
 *     <?= Pipe\render('header.php', ['title' => 'Home']) ?>
 *
 * @throws \LogicException when views() was not called
 * @throws ViewNotFoundException when the template does not exist
 */
function render(string $path, array $vars = []): string
{
    $render = default_view() ?? throw new \LogicException('Call Pipe\views($dir) before Pipe\render().');

    return $render($path, $vars);
}

/** Escape a value for HTML text and attribute values. Nothing is escaped for you. */
function e(string|int|float|bool|null|\Stringable $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * The renderer set by views().
 *
 * @internal
 */
function default_view(?callable $set = null): ?callable
{
    static $render = null;

    return $render = $set ?? $render;
}

/**
 * Canonical path of a template inside $root, or an exception.
 *
 * @internal
 * @throws ViewNotFoundException
 */
function resolve_view_path(string $root, string $path): string
{
    $base = realpath($root);
    if ($base === false || !is_dir($base)) {
        throw new ViewNotFoundException("The views directory $root does not exist.");
    }

    $real = str_contains($path, "\0") ? false : realpath($base . DIRECTORY_SEPARATOR . ltrim($path, '/\\'));
    $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    if ($real === false || !is_file($real) || !str_starts_with($real, $prefix)) {
        throw new ViewNotFoundException("The file $path could not be found.");
    }

    return $real;
}
