<?php
declare(strict_types=1);

/**
 * Endpoint oficial de Webhook do Mercado Pago (/api/webhooks/mercadopago).
 *
 * Fluxo seguro conforme Mercado Pago Developers:
 * 1. Recebe POST JSON (payment.created, payment.updated) com headers x-signature e x-request-id.
 * 2. Valida obrigatoriamente a assinatura criptográfica HMAC-SHA256 (x-signature) usando
 *    o Webhook Secret salvo criptografado pelo Superadministrador.
 * 3. Rejeita assinaturas inválidas com HTTP 401 antes de consultar a API ou alterar pedidos.
 * 4. Para eventos válidos, consulta o pagamento real via API Mercado Pago (GET /v1/payments/{id})
 *    e atualiza o pedido + financeiro_contabil em transação PDO.
 */
require_once dirname(__DIR__, 2) . '/config/Bootstrap.php';

use Config\AuthMiddleware;
use Config\Bootstrap;
use Config\SchemaMigrator;
use Modules\Pagamentos\Services\PagamentoService;

Bootstrap::init(dirname(__DIR__, 2), false);
SchemaMigrator::ensureIfNeeded();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método não permitido. Use POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input') ?: '';
if (strlen($rawBody) > 512 * 1024) {
    http_response_code(413);
    echo json_encode(['ok' => false, 'message' => 'Payload excede o tamanho máximo permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
foreach ($_SERVER as $key => $val) {
    if (str_starts_with($key, 'HTTP_')) {
        $name = str_replace('_', '-', strtolower(substr($key, 5)));
        if (!isset($headers[$name])) {
            $headers[$name] = (string)$val;
        }
    }
}

try {
    $service = new PagamentoService();
    $result = $service->processarWebhook(
        $rawBody,
        $headers,
        $_GET,
        (string)($_SERVER['QUERY_STRING'] ?? ''),
        AuthMiddleware::clientIp()
    );

    http_response_code((int)($result['http_status'] ?? 200));
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('[Webhook MercadoPago] Erro fatal: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Erro interno ao processar webhook.'], JSON_UNESCAPED_UNICODE);
}
