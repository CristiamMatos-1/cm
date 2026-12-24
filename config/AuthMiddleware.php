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
    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_ADMIN      = 'admin';
    public const ROLE_ENGENHEIRO = 'engenheiro';
    public const ROLE_TECNICO    = 'tecnico';
    public const ROLE_CLIENTE    = 'cliente';

    private static ?array $cachedPerms = null;
    private static ?int $cachedUserId = null;
    private static ?int $syncedRoleUserId = null;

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
        if (!self::check()) {
            return '';
        }

        $uid = (int)$_SESSION['user_id'];
        $sessionRole = (string)$_SESSION['user_type'];

        // Mantém superadmin/admin sempre sincronizado com o banco (1x por requisição)
        if (
            in_array($sessionRole, [self::ROLE_ADMIN, self::ROLE_SUPERADMIN], true)
            && self::$syncedRoleUserId !== $uid
        ) {
            self::$syncedRoleUserId = $uid;
            try {
                $stmt = Database::connection()->prepare('SELECT perfil FROM users WHERE id = :id LIMIT 1');
                $stmt->bindValue(':id', $uid, PDO::PARAM_INT);
                $stmt->execute();
                $dbRole = $stmt->fetchColumn();
                if (is_string($dbRole) && $dbRole !== '' && $dbRole !== $sessionRole) {
                    $_SESSION['user_type'] = $dbRole;
                    return $dbRole;
                }
            } catch (\Throwable $e) {
                // fallback silencioso para a sessão atual
            }
        }

        return $sessionRole;
    }

    /**
     * Verificação estrita para o perfil superadmin (ex.: credenciais e configurações do Mercado Pago).
     * Administradores comuns NÃO passam nesta verificação.
     */
    public static function isSuperAdmin(): bool
    {
        return self::role() === self::ROLE_SUPERADMIN;
    }

    public static function isAdmin(): bool
    {
        return in_array(self::role(), [self::ROLE_SUPERADMIN, self::ROLE_ADMIN], true);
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
        return in_array(self::role(), [self::ROLE_SUPERADMIN, self::ROLE_ADMIN, self::ROLE_ENGENHEIRO, self::ROLE_TECNICO], true);
    }

    public static function isCliente(): bool
    {
        return self::role() === self::ROLE_CLIENTE;
    }

    /**
     * Retorna o ID da conta-empresa dona dos recursos do cliente.
     * Para contas principais retorna o próprio user_id; para subcontas (funcionários de CNPJ) retorna parent_client_id.
     */
    public static function ownerClientId(): ?int
    {
        if (!self::check()) {
            return null;
        }
        $parentId = (int)($_SESSION['parent_client_id'] ?? 0);
        if (self::isCliente() && $parentId > 0) {
            return $parentId;
        }
        return self::userId();
    }

    public static function isSubaccount(): bool
    {
        return self::isCliente() && (int)($_SESSION['parent_client_id'] ?? 0) > 0;
    }

    /**
     * Permissões configuráveis de subcontas (funcionários de CNPJ).
     * Conta principal do cliente possui acesso integral ao portal.
     */
    public static function hasClientPermission(string $permission): bool
    {
        if (!self::isCliente()) {
            return self::isStaff();
        }
        if (!self::isSubaccount()) {
            return true;
        }
        $perms = $_SESSION['subconta_permissoes'] ?? [];
        if (is_string($perms)) {
            $decoded = json_decode($perms, true);
            $perms = is_array($decoded) ? $decoded : [];
        }
        return in_array($permission, (array)$perms, true);
    }

    /**
     * Somente Superadministrador, Administrador e Engenheiro têm acesso às anotações internas do Cliente.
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
     * Middleware estrito: exige exclusivamente role === 'superadmin'.
     * Nenhum usuário comum, técnico, engenheiro ou admin padrão tem permissão.
     */
    public static function requireSuperAdmin(): void
    {
        self::requireAuth();

        if (!self::isSuperAdmin()) {
            self::deny(403, 'Acesso restrito exclusivamente ao Superadministrador.', self::homeForRole(self::role()));
        }
    }

    /**
     * Exige que o usuário pertença a um dos perfis permitidos.
     * - Quando ROLE_ADMIN é permitido, ROLE_SUPERADMIN também tem acesso.
     * - Quando ROLE_TECNICO é permitido, ROLE_ENGENHEIRO também tem acesso.
     * - Quando apenas [ROLE_SUPERADMIN] é passado, apenas superadmin passa.
     */
    public static function requireRoles(array $allowedRoles, ?string $requiredTechPermission = null): void
    {
        self::requireAuth();

        $role = self::role();
        $effectiveAllowed = $allowedRoles;
        if (in_array(self::ROLE_ADMIN, $allowedRoles, true) && !in_array(self::ROLE_SUPERADMIN, $effectiveAllowed, true)) {
            $effectiveAllowed[] = self::ROLE_SUPERADMIN;
        }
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
     * Garante que um cliente (ou subconta vinculada ao CNPJ) só visualize/altere recursos da sua própria conta.
     */
    public static function assertClientOwnership(int $resourceClientId): void
    {
        self::requireAuth();
        if (self::isCliente() && self::ownerClientId() !== $resourceClientId) {
            self::deny(403, 'Acesso negado a recurso de outro cliente.', '/client');
        }
    }

    public static function homeForRole(string $role): string
    {
        switch ($role) {
            case self::ROLE_SUPERADMIN:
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
