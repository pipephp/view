<?php

use Pipe\ViewNotFoundException;

use function Pipe\view;

beforeEach(function () {
    $this->render = view(__DIR__ . "/views");
});

it("rejects paths that leave the views directory", function (string $path) {
    ($this->render)($path);
})->throws(ViewNotFoundException::class)->with([
    "parent dir" => "../outside/secret.php",
    "nested parent dir" => "partials/../../outside/secret.php",
    "absolute path is relative to views" => "/etc/passwd",
    "symlink escape" => "link_out.php",
    "NUL byte" => "file_exists.php\0.txt",
    "directory" => "partials",
    "views dir itself" => ".",
]);

it("still allows .. that stays inside the views directory", function () {
    expect(($this->render)("partials/../file_exists.php"))->toBe("yes");
});

it("does not let template variables redirect the include", function () {
    $out = ($this->render)("file_exists.php", [
        "__file" => __DIR__ . "/outside/secret.php",
        "__filepath" => __DIR__ . "/outside/secret.php",
        "path" => "../outside/secret.php",
    ]);
    expect($out)->toBe("yes");
});

it("does not expose renderer internals to templates", function () {
    expect(($this->render)("scope.php", ["a" => 1]))->toBe("a,render");
});

it("closes its output buffer when a template throws", function () {
    $level = ob_get_level();
    try {
        ($this->render)("throws.php");
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe("boom");
    }
    expect(ob_get_level())->toBe($level);
});

it("collects output from buffers a template left open", function () {
    $level = ob_get_level();
    expect(($this->render)("unclosed_buffer.php"))->toBe("inner");
    expect(ob_get_level())->toBe($level);
});

it("fails clearly when the views directory does not exist", function () {
    view(__DIR__ . "/nope")("file_exists.php");
})->throws(ViewNotFoundException::class, "views directory");
