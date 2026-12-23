<?php
/**
 * Front Controller principal (Rotas Legadas + Arquitetura Modular /m/<modulo>)
 */
require_once __DIR__ . '/config/Bootstrap.php';

use Config\Bootstrap;
use Config\ModuleRegistry;

Bootstrap::init(__DIR__, true);

// Headers de segurança HTTP
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://sdk.mercadopago.com https://*.mercadopago.com https://*.mlstatic.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://*.mercadopago.com https://*.mlstatic.com; font-src 'self' data: https://cdnjs.cloudflare.com https://*.mlstatic.com; img-src 'self' data: blob: https:; connect-src 'self' https://api.mercadopago.com https://api.mercadolibre.com https://*.mercadopago.com https://*.mercadolibre.com https://*.mlstatic.com https://viacep.com.br; frame-src 'self' https://*.mercadopago.com https://*.mercadopago.com.br https://*.mercadolibre.com https://*.mlstatic.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

function renderHttpError(int $code, string $message): void
{
    http_response_code($code);
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || strpos($accept, 'application/json') !== false;

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        return;
    }

    $safe = htmlspecialchars($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $home = htmlspecialchars(BASE_URL . '/', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    echo "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'>"
        . "<meta name='viewport' content='width=device-width, initial-scale=1.0'>"
        . "<title>{$code} - ITSM</title>"
        . "<style>body{font-family:system-ui,sans-serif;background:#f3f4f6;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}"
        . ".c{background:#fff;padding:2rem 2.5rem;border-radius:.75rem;box-shadow:0 4px 12px rgba(0,0,0,.08);text-align:center;max-width:26rem}"
        . "h1{color:#1e3a8a;margin:0 0 .5rem;font-size:3rem}p{color:#4b5563}a{color:#2563eb}</style></head>"
        . "<body><div class='c'><h1>{$code}</h1><p>{$safe}</p><a href='{$home}'>Voltar ao início</a></div></body></html>";
}

function dispatchController(string $controllerClass, string $actionName, array $params): void
{
    if (!class_exists($controllerClass) || (new ReflectionClass($controllerClass))->isAbstract()) {
        renderHttpError(404, 'Página não encontrada.');
        exit;
    }

    $controller = new $controllerClass();

    $isPublicAction = false;
    if (method_exists($controller, $actionName) && $actionName !== '' && $actionName[0] !== '_') {
        $method = new ReflectionMethod($controller, $actionName);
        $isPublicAction = $method->isPublic() && !$method->isStatic() && !$method->isConstructor();
    }

    if (!$isPublicAction) {
        renderHttpError(404, 'Página não encontrada.');
        exit;
    }

    $required = $method->getNumberOfRequiredParameters();
    if (count($params) < $required || count($params) > $method->getNumberOfParameters()) {
        renderHttpError(404, 'Página não encontrada.');
        exit;
    }

    $method->invokeArgs($controller, array_map('urldecode', $params));
}

// Roteador (Modular /m/<modulo>/<acao>/<params...> e Legado /<controller>/<acao>/<params...>)
$url = isset($_GET['url']) ? trim((string)$_GET['url'], '/') : '';
$urlParts = $url === '' ? [] : explode('/', $url);

try {
    // Rotas modulares: /m/<slug-modulo>/<acao>/<params...>
    if (($urlParts[0] ?? '') === 'm') {
        $moduleSlug = $urlParts[1] ?? '';
        $actionName = $urlParts[2] ?? 'index';
        $params = array_slice($urlParts, 3);

        if (!preg_match('/^[a-z0-9\-]+$/', $moduleSlug) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $actionName)) {
            renderHttpError(404, 'Módulo ou ação não encontrados.');
            exit;
        }

        $controllerClass = ModuleRegistry::resolveController($moduleSlug);
        if ($controllerClass === null) {
            renderHttpError(404, 'Módulo não encontrado.');
            exit;
        }

        \Config\SchemaMigrator::ensureIfNeeded();
        dispatchController($controllerClass, $actionName, $params);
        exit;
    }

    // Rotas legadas preservadas 100% compatíveis com produção
    $controllerSlug = $urlParts[0] ?? '';
    $actionName = $urlParts[1] ?? 'index';
    $params = array_slice($urlParts, 2);

    if (($controllerSlug !== '' && !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $controllerSlug))
        || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $actionName)) {
        renderHttpError(404, 'Página não encontrada.');
        exit;
    }

    $controllerName = $controllerSlug !== '' ? ucfirst($controllerSlug) . 'Controller' : 'AuthController';
    $controllerClass = 'app\\Controllers\\' . $controllerName;

    if (!empty($_SESSION['user_id'])) {
        \Config\SchemaMigrator::ensureIfNeeded();
    }

    dispatchController($controllerClass, $actionName, $params);
} catch (Throwable $e) {
    error_log('Erro não tratado: ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    $rawMsg = $e->getMessage();
    if (strpos($rawMsg, '[CONFIG_DB_MISSING]') === 0) {
        $message = trim(substr($rawMsg, strlen('[CONFIG_DB_MISSING]')));
    } elseif (APP_DEBUG || (($_SESSION['user_type'] ?? '') === 'admin')) {
        $shortFile = basename($e->getFile()) . ':' . $e->getLine();
        $message = 'Erro técnico (' . $shortFile . '): ' . $rawMsg;
    } else {
        $message = 'Ocorreu um erro inesperado. Tente novamente em instantes.';
    }
    renderHttpError(500, $message);
}
