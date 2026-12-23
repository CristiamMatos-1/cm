<?php
declare(strict_types=1);

namespace Config;

/**
 * Carregador seguro de variáveis de ambiente (.env).
 * Utiliza vlucas/phpdotenv quando instalado via Composer e possui fallback nativo zero-dependência.
 */
final class Env
{
    private static bool $loaded = false;
    private static array $values = [];
    private static string $rootPath = '';

    public static function load(string $rootPath): void
    {
        if (self::$loaded) {
            return;
        }

        self::$rootPath = rtrim($rootPath, '/\\');
        $candidates = [
            self::$rootPath . '/.env',
            dirname(self::$rootPath) . '/.env',
        ];
        $envFile = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $envFile = $candidate;
                break;
            }
        }

        if ($envFile !== null) {
            $envDir = dirname($envFile);
            if (class_exists(\Dotenv\Dotenv::class)) {
                try {
                    $dotenv = \Dotenv\Dotenv::createImmutable($envDir);
                    $parsed = $dotenv->safeLoad();
                    foreach ($parsed as $key => $value) {
                        self::$values[$key] = $value;
                    }
                } catch (\Throwable $e) {
                    error_log('[Env] Fallback para parser nativo (.env): ' . $e->getMessage());
                    self::parseNative($envFile);
                }
            } else {
                self::parseNative($envFile);
            }
        }

        self::$loaded = true;
    }

    private static function parseNative(string $filePath): void
    {
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }
            if (strpos($trimmed, 'export ') === 0) {
                $trimmed = trim(substr($trimmed, 7));
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                continue;
            }

            $rawValue = trim(substr($trimmed, $eqPos + 1));
            $value = self::unquote($rawValue);

            self::$values[$key] = $value;
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
            }
            if (getenv($key) === false) {
                @putenv($key . '=' . $value);
            }
        }
    }

    private static function unquote(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $first = $value[0];
        $last = $value[strlen($value) - 1];
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            $inner = substr($value, 1, -1);
            if ($first === '"') {
                $inner = str_replace(['\\n', '\\r', '\\t', '\\"', '\\\\'], ["\n", "\r", "\t", '"', '\\'], $inner);
            }
            return $inner;
        }

        // Remove comentários inline após espaço + #
        $hashPos = strpos($value, ' #');
        if ($hashPos !== false) {
            $value = rtrim(substr($value, 0, $hashPos));
        }

        return $value;
    }

    public static function get(string $key, ?string $default = ''): ?string
    {
        if (array_key_exists($key, self::$values)) {
            return self::$values[$key];
        }
        if (array_key_exists($key, $_ENV)) {
            return (string)$_ENV[$key];
        }
        $val = getenv($key);
        if ($val !== false && $val !== null) {
            return trim((string)$val);
        }
        if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
            return trim($_SERVER[$key]);
        }
        return $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $raw = self::get($key, null);
        if ($raw === null || $raw === '') {
            return $default;
        }
        return in_array(strtolower($raw), ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $raw = self::get($key, null);
        if ($raw === null || $raw === '' || !is_numeric($raw)) {
            return $default;
        }
        return (int)$raw;
    }

    public static function rootPath(string $relative = ''): string
    {
        $base = self::$rootPath !== '' ? self::$rootPath : dirname(__DIR__);
        if ($relative === '') {
            return $base;
        }
        return $base . '/' . ltrim($relative, '/\\');
    }

    /**
     * Retorna a URL pública segura da aplicação sem confiar cegamente em HTTP_HOST.
     */
    public static function appUrl(string $path = ''): string
    {
        $configured = rtrim((string)self::get('APP_URL', ''), '/');
        if ($configured !== '' && preg_match('#^https?://#i', $configured)) {
            return $path !== '' ? $configured . '/' . ltrim($path, '/') : $configured;
        }

        $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
        $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost'));
        $base = defined('BASE_URL') ? BASE_URL : rtrim((string)self::get('BASE_URL', '/cm'), '/');
        $full = $scheme . '://' . $host . $base;
        return $path !== '' ? $full . '/' . ltrim($path, '/') : $full;
    }
}
