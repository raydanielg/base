<?php

class EnvLoader
{
    private static ?array $vars = null;

    public static function load(string $path = __DIR__ . '/../.env'): void
    {
        if (!file_exists($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                self::$vars[trim($key)] = trim($value);
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$vars === null) {
            self::load();
        }
        return self::$vars[$key] ?? $default;
    }
}
