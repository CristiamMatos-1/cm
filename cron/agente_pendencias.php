#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Script Principal do Agente de Notificações e Cobrança (Cron Job CLI).
 *
 * Segurança: executa APENAS via CLI (php_sapi_name() === 'cli') OU mediante
 * token interno forte (CRON_SECRET_TOKEN no .env) enviado no header X-Cron-Token.
 */
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/Bootstrap.php';

use Config\Bootstrap;
use Config\Env;
use Modules\AgenteNotificacoes\Services\NotificacaoDispatcher;

Bootstrap::init($rootPath, false);
\Config\SchemaMigrator::ensureIfNeeded();

$isCli = (PHP_SAPI === 'cli' || php_sapi_name() === 'cli');

if (!$isCli) {
    $expectedToken = (string)Env::get('CRON_SECRET_TOKEN', '');
    $providedToken = (string)($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
    if ($expectedToken === '' || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Acesso negado. Execute via CLI (Cron Job).']);
        exit(1);
    }
}

try {
    $dispatcher = new NotificacaoDispatcher();
    $result = $dispatcher->runAll();

    $output = json_encode(['ok' => true, 'summary' => $result], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    if ($isCli) {
        fwrite(STDOUT, '[' . date('Y-m-d H:i:s') . "] Agente de pendências executado:\n" . $output . "\n");
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo $output;
    }
    exit(0);
} catch (Throwable $e) {
    $errMsg = '[' . date('Y-m-d H:i:s') . '] [ERRO] Agente de pendências: ' . $e->getMessage();
    error_log($errMsg);
    if ($isCli) {
        fwrite(STDERR, $errMsg . "\n");
    } else {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Erro interno no agente.']);
    }
    exit(1);
}
