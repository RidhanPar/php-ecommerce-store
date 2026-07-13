<?php

namespace App\Core;

/**
 * A tiny .env file loader.
 *
 * Keeping credentials in a .env file that is not committed, rather than in code,
 * is standard practice. Real projects use vlucas/phpdotenv through Composer; we
 * write a small version by hand so the mechanism is clear and the project keeps
 * zero runtime dependencies.
 *
 * Lines look like KEY=value. Blank lines and lines starting with # are ignored.
 * Values already present in the real environment win, so a value set by Docker
 * or the shell is never overwritten by the file.
 */
class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Strip surrounding single or double quotes if present.
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Do not override a variable already set in the environment.
            if (getenv($key) === false) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
            }
        }
    }
}
