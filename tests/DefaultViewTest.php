<?php

use Pipe\ViewNotFoundException;

use function Pipe\e;
use function Pipe\render;
use function Pipe\views;

describe('views() and render()', function () {
    it('fails until views() is called', function () {
        // Fresh process: in this one, other tests have already called views().
        $code = 'require "vendor/autoload.php"; try { Pipe\render("file_exists.php"); } catch (LogicException $e) { echo $e->getMessage(); }';
        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code), $out);

        expect(implode('', $out))->toBe('Call Pipe\views($dir) before Pipe\render().');
    });

    it('renders templates from the views directory with their variables', function () {
        views(__DIR__ . '/views');

        expect(render('file_exists.php'))->toBe('yes')
            ->and(render('params_simple.php', ['world' => 'World']))->toBe('Hello, World!');
    });

    it('gives templates $render for partials', function () {
        views(__DIR__ . '/views');

        expect(render('layout.php', ['n' => 7]))->toBe('outer[item 7]');
    });

    it('switches to another directory when called again', function () {
        views(__DIR__ . '/outside');
        expect(render('secret.php'))->toBe(file_get_contents(__DIR__ . '/outside/secret.php'));

        views(__DIR__ . '/views');
        expect(fn () => render('secret.php'))->toThrow(ViewNotFoundException::class);
    });

    it('keeps templates inside the views directory', function (string $path) {
        views(__DIR__ . '/views');

        expect(fn () => render($path))->toThrow(ViewNotFoundException::class);
    })->with(['../outside/secret.php', '/../outside/secret.php', 'partials', "file_exists.php\0"]);

    it('rejects a views directory that does not exist, right away', function () {
        expect(fn () => views(__DIR__ . '/nope'))
            ->toThrow(ViewNotFoundException::class, 'The views directory ' . __DIR__ . '/nope does not exist.');
    });
});

describe('e()', function () {
    it('escapes text and attribute values', function () {
        expect(e('<a href="x" title=\'y\'>Tom & Jerry</a>'))
            ->toBe('&lt;a href=&quot;x&quot; title=&#039;y&#039;&gt;Tom &amp; Jerry&lt;/a&gt;');
    });

    it('accepts scalars, null and Stringable', function () {
        $stringable = new class () {
            public function __toString(): string
            {
                return '<b>';
            }
        };

        expect(e(42))->toBe('42')
            ->and(e(1.5))->toBe('1.5')
            ->and(e(null))->toBe('')
            ->and(e(true))->toBe('1')
            ->and(e($stringable))->toBe('&lt;b&gt;');
    });

    it('replaces invalid UTF-8 instead of returning an empty string', function () {
        expect(e("caf\xE9 <"))->toBe("caf\u{FFFD} &lt;");
    });
});
