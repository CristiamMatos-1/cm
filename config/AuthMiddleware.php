<?php
declare(strict_types=1);

namespace Config;

use PDO;

/**
 * Middleware centralizado de Autenticação e Controle de Acesso (RBAC).
 * Separa claramente os perfis admin, tecnico e cliente + permissões granulares.
 */
final class AuthMiddleware
{
    public const ROLE_ADMIN      = 'admin';
    public const ROLE_ENGENHEIRO = 'engenheiro';
    public const ROLE_TECNICO    = 'tecnico';
    public const ROLE_CLIENTE    = 'cliente';

    private static ?array $cachedPerms = null;
    private static ?int $cachedUserId = null;

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']) && !empty($_SESSION['user_type']);
    }

    public static function userId(): ?int
    {
        return self::check() ? (int)$_SESSION['user_id'] : null;
    }

    public static function role(): string
    {
        return self::check() ? (string)$_SESSION['user_type'] : '';
    }

    public static function isAdmin(): bool
    {
        return self::role() === self::ROLE_ADMIN;
    }

    public static function isEngenheiro(): bool
    {
        return self::role() === self::ROLE_ENGENHEIRO || self::hasPermission('acesso_interno_cliente');
    }

    public static function isTecnico(): bool
    {
        return self::role() === self::ROLE_TECNICO;
    }

    public static function isStaff(): bool
    {
        return in_array(self::role(), [self::ROLE_ADMIN, self::ROLE_ENGENHEIRO, self::ROLE_TECNICO], true);
    }

    public static function isCliente(): bool
    {
        return self::role() === self::ROLE_CLIENTE;
    }

    /**
     * Somente Administrador e Engenheiro têm acesso às anotações internas do Cliente.
     */
    public static function canAccessClientInternalNotes(): bool
    {
        return self::isAdmin() || self::isEngenheiro();
    }

    /**
     * Retorna as permissões granulares do funcionário logado (cache em memória por requisição).
     */
    public static function permissions(): array
    {
        $uid = self::userId();
        if ($uid === null) {
            return [];
        }
        if (self::isAdmin()) {
            return ['*'];
        }
        if (!in_array(self::role(), [self::ROLE_TECNICO, self::ROLE_ENGENHEIRO], true)) {
            return [];
        }
        if (self::$cachedPerms !== null && self::$cachedUserId === $uid) {
            return self::$cachedPerms;
        }

        try {
            $stmt = Database::connection()->prepare('SELECT permissoes FROM users WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $uid, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $decoded = json_decode((string)($row['permissoes'] ?? '[]'), true);
            self::$cachedPerms = is_array($decoded) ? $decoded : [];
            self::$cachedUserId = $uid;
        } catch (\Throwable $e) {
            error_log('[RBAC] Erro ao carregar permissões: ' . $e->getMessage());
            self::$cachedPerms = [];
        }

        return self::$cachedPerms;
    }

    public static function hasPermission(string $permission): bool
    {
        if (self::isAdmin()) {
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function hasAnyPermission(array $permissions): bool
    {
        if (self::isAdmin()) {
            return true;
        }
        $userPerms = self::permissions();
        foreach ($permissions as $perm) {
            if (in_array($perm, $userPerms, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Exige sessão autenticada; redireciona ou retorna JSON 401.
     */
    public static function requireAuth(): void
    {
        if (!self::check()) {
            self::deny(401, 'Faça login para acessar esta área.', '/auth');
        }
    }

    /**
     * Exige que o usuário pertença a um dos perfis permitidos.
     * Perfis de engenheiro herdam automaticamente rotas técnicas quando ROLE_TECNICO é permitido.
     */
    public static function requireRoles(array $allowedRoles, ?string $requiredTechPermission = null): void
    {
        self::requireAuth();

        $role = self::role();
        $effectiveAllowed = $allowedRoles;
        if (in_array(self::ROLE_TECNICO, $allowedRoles, true) && !in_array(self::ROLE_ENGENHEIRO, $effectiveAllowed, true)) {
            $effectiveAllowed[] = self::ROLE_ENGENHEIRO;
        }

        if (!in_array($role, $effectiveAllowed, true)) {
            self::deny(403, 'Você não tem permissão para acessar este recurso.', self::homeForRole($role));
        }

        if ($role === self::ROLE_TECNICO && $requiredTechPermission !== null && !self::hasPermission($requiredTechPermission)) {
            self::deny(403, 'Seu perfil técnico não possui permissão para esta funcionalidade.', '/tech');
        }
    }

    /**
     * Garante que um cliente só visualize/altere recursos cujo cliente_id seja igual ao seu próprio ID.
     */
    public static function assertClientOwnership(int $resourceClientId): void
    {
        self::requireAuth();
        if (self::isCliente() && self::userId() !== $resourceClientId) {
            self::deny(403, 'Acesso negado a recurso de outro cliente.', '/client');
        }
    }

    public static function homeForRole(string $role): string
    {
        switch ($role) {
            case self::ROLE_ADMIN:
                return '/admin';
            case self::ROLE_ENGENHEIRO:
            case self::ROLE_TECNICO:
                return '/tech';
            case self::ROLE_CLIENTE:
                return '/client';
            default:
                return '/auth';
        }
    }

    public static function clientIp(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function userAgent(): string
    {
        return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 500);
    }

    /**
     * Controle simples de brute-force por sessão + IP para a rota de login.
     */
    public static function isLoginRateLimited(int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        $key = 'login_attempts_' . md5(self::clientIp());
        $now = time();
        $attempts = array_values(array_filter(
            $_SESSION[$key] ?? [],
            static fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds
        ));
        $_SESSION[$key] = $attempts;
        return count($attempts) >= $maxAttempts;
    }

    public static function recordFailedLogin(): void
    {
        $key = 'login_attempts_' . md5(self::clientIp());
        $_SESSION[$key][] = time();
    }

    public static function clearFailedLogins(): void
    {
        $key = 'login_attempts_' . md5(self::clientIp());
        unset($_SESSION[$key]);
    }

    private static function deny(int $status, string $message, string $redirectPath): void
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || strpos($accept, 'application/json') !== false;

        $target = (defined('BASE_URL') ? BASE_URL : '/cm') . $redirectPath;

        if ($isAjax) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success'  => false,
                'message'  => $message,
                'redirect' => $target,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $_SESSION['flash'][] = ['type' => 'error', 'message' => $message];
        header('Location: ' . $target);
        exit;
    }
}
