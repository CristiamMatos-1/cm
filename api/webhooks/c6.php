<?php
declare(strict_types=1);

/**
 * Endpoint dedicado de Webhook do Banco C6 (/api/webhooks/c6.php).
 * Valida origem/assinatura, registra log em c6_webhook_logs e dá baixa transacional automática.
 */
require_once dirname(__DIR__, 2) . '/config/Bootstrap.php';

use Config\AuthMiddleware;
use Config\Bootstrap;
use Modules\FinanceiroC6\Services\CobrancaService;

Bootstrap::init(dirname(__DIR__, 2), false);
\Config\SchemaMigrator::ensureIfNeeded();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['ok' => false, 'message' => 'Método não permitido.']);
    exit;
}

$rawBody = (string)file_get_contents('php://input');
$headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
if (empty($headers)) {
    foreach ($_SERVER as $k => $v) {
        if (strpos($k, 'HTTP_') === 0) {
            $name = str_replace('_', '-', substr($k, 5));
            $headers[$name] = $v;
        }
    }
}

try {
    $service = new CobrancaService();
    $result = $service->processarWebhook($rawBody, $headers, AuthMiddleware::clientIp());

    http_response_code((int)($result['http_status'] ?? 200));
    echo json_encode([
        'ok'      => (bool)$result['ok'],
        'message' => $result['message'] ?? '',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[Webhook C6] Erro fatal: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Erro interno ao processar webhook.']);
}
