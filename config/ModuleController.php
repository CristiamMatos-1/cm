<?php
declare(strict_types=1);

namespace Config;

use app\Helpers\Security;

/**
 * Controller base para os módulos independentes em /modules/*.
 */
abstract class ModuleController
{
    protected string $moduleDir;

    /**
     * Renderiza uma view dentro de /modules/<modulo>/Views/.
     */
    protected function renderModuleView(string $viewName, array $data = [], bool $withLayout = true): void
    {
        $viewPath = $this->moduleDir . '/Views/' . ltrim($viewName, '/') . '.php';
        if (!is_file($viewPath)) {
            http_response_code(500);
            error_log('[ModuleController] View não encontrada: ' . $viewPath);
            echo 'Tela indisponível no momento.';
            exit;
        }

        $csrf_token = Security::generateCsrfToken();
        extract($data, EXTR_SKIP);

        if ($withLayout) {
            require APP_PATH . '/Views/layout/header.php';
            require $viewPath;
            require APP_PATH . '/Views/layout/footer.php';
            return;
        }

        require $viewPath;
    }

    protected function isAjax(): bool
    {
        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            return true;
        }
        return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    protected function redirect(string $path): void
    {
        $target = BASE_URL . $path;
        if ($this->isAjax()) {
            $this->json(['success' => true, 'redirect' => $target], 200);
        }
        header('Location: ' . $target);
        exit;
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Método não permitido.'], 405);
            }
            http_response_code(405);
            header('Allow: POST');
            exit('Método não permitido.');
        }

        $token = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($token === '' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded) && isset($decoded['csrf_token'])) {
                $token = (string)$decoded['csrf_token'];
            }
        }

        if (!Security::validateCsrfToken($token)) {
            $msg = 'Token de segurança CSRF inválido. Recarregue a página e tente novamente.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $msg], 419);
            }
            http_response_code(419);
            exit($msg);
        }
    }

    /**
     * Lê JSON body de requisições Fetch/AJAX.
     */
    protected function jsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
