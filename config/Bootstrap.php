<?php
declare(strict_types=1);

namespace Config;

/**
 * Bootstrap compartilhado entre Front Controller (Web), Webhooks e Cron CLI.
 */
final class Bootstrap
{
    private static bool $initialized = false;

    public static function init(string $rootPath, bool $startSession = false): void
    {
        if (self::$initialized) {
            return;
        }

        $rootPath = rtrim($rootPath, '/\\');

        // 1. Composer autoload (quando vendor/ estiver instalado)
        $composerAutoload = $rootPath . '/vendor/autoload.php';
        if (is_file($composerAutoload)) {
            require_once $composerAutoload;
        }

        // 2. PSR-4 nativo (garante funcionamento mesmo antes do composer install)
        spl_autoload_register(static function (string $class) use ($rootPath): void {
            $prefixes = [
                'app\\'                        => $rootPath . '/app/',
                'Config\\'                     => $rootPath . '/config/',
                'Modules\\Marketing\\'         => $rootPath . '/modules/marketing/',
                'Modules\\AssistenciaTecnica\\'=> $rootPath . '/modules/assistencia-tecnica/',
                'Modules\\Pagamentos\\'        => $rootPath . '/modules/pagamentos/',
                'Modules\\AgenteNotificacoes\\'=> $rootPath . '/modules/agente-notificacoes/',
                'Modules\\Vendas\\'            => $rootPath . '/modules/vendas/',
                'Modules\\EstruturaRede\\'     => $rootPath . '/modules/estrutura-rede/',
            ];

            foreach ($prefixes as $prefix => $baseDir) {
                $len = strlen($prefix);
                if (strncmp($prefix, $class, $len) !== 0) {
                    continue;
                }
                $relative = substr($class, $len);
                if (!preg_match('/^[A-Za-z0-9_\\\\]+$/', $relative)) {
                    return;
                }
                $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
                return;
            }
        });

        // 3. Carrega .env
        require_once $rootPath . '/config/Env.php';
        Env::load($rootPath);

        // 4. Timezone e constantes globais
        date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Sao_Paulo') ?: 'America/Sao_Paulo');

        if (!defined('ROOT_PATH')) {
            define('ROOT_PATH', $rootPath);
        }
        if (!defined('APP_PATH')) {
            define('APP_PATH', $rootPath . '/app');
        }
        if (!defined('MODULES_PATH')) {
            define('MODULES_PATH', $rootPath . '/modules');
        }
        if (!defined('STORAGE_PATH')) {
            define('STORAGE_PATH', $rootPath . '/storage');
        }
        if (!defined('BASE_URL')) {
            $baseUrl = rtrim((string)Env::get('BASE_URL', '/cm'), '/');
            define('BASE_URL', $baseUrl);
        }

        $debug = Env::bool('APP_DEBUG', false);
        if (!defined('APP_DEBUG')) {
            define('APP_DEBUG', $debug);
        }

        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('display_startup_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        $logDir = $rootPath . '/storage/logs';
        if (is_dir($logDir) && is_writable($logDir)) {
            ini_set('error_log', $logDir . '/php_error.log');
        }
        error_reporting(E_ALL);

        // 5. Sessão segura (apenas em contexto HTTP)
        if ($startSession && PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Lax');
            if ($isHttps) {
                ini_set('session.cookie_secure', '1');
            }

            session_name('ITSM_SESSION');
            session_start();
        }

        require_once APP_PATH . '/Helpers/Security.php';

        self::$initialized = true;
    }
}
