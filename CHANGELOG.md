# Changelog

All notable changes to `pipe/view`.

## Unreleased (planned 1.1.0)

### Security
- Template paths are confined to the views directory (`realpath` check): `..` traversal, symlink escapes, NUL bytes and directories are rejected.
- Variables passed to a template can no longer override the include path (`$__filepath` etc.); templates see only their variables and `$render`.

### Fixed
- An exception inside a template no longer leaves an output buffer open; buffers left open by a template are collected.

### Added
- `Pipe\ViewNotFoundException` (a `RuntimeException`; still an `\Exception`) for missing templates or views directories.
- PSR-4 autoloading for `Pipe\` in addition to `src/view.php`.

### Maintenance
- Requires PHP 8.2 or newer (`require.php` is now declared). Tested on PHP 8.2, 8.3, 8.4 and 8.5.
- Tests run on Pest 3 / PHPUnit 11 and fail on warnings, notices and deprecations; GitHub Actions CI added.
- README documents the full public API.
