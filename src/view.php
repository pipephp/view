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
