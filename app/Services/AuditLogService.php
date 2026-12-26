<?php
declare(strict_types=1);

namespace app\Services;

use Config\AuthMiddleware;
use Config\Database;
use PDO;
use Throwable;

/**
 * Serviço centralizado de Trilha de Auditoria (ISO/IEC 33000 & ISO 9001).
 * Registra ações críticas (CRUD, aprovações, alterações financeiras/fiscais/configurações)
 * com usuário, perfil, entidade afetada, resumo, detalhes JSON e IP sem jamais interromper o fluxo principal.
 */
final class AuditLogService
{
    public static function registrar(
        string $modulo,
        string $acao,
        ?string $entidadeTipo = null,
        ?int $entidadeId = null,
        string $resumo = '',
        array $detalhes = []
    ): void {
        try {
            $pdo = Database::connection();
            $userId = AuthMiddleware::userId();
            $userNome = (string)($_SESSION['user_name'] ?? 'Sistema');
            $userPerfil = (string)($_SESSION['user_type'] ?? 'sistema');
            $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'cli'), 0, 255);

            $stmt = $pdo->prepare("
                INSERT INTO audit_logs
                    (user_id, user_nome, user_perfil, modulo, acao, entidade_tipo, entidade_id, resumo, detalhes_json, ip_address, user_agent)
                VALUES
                    (:uid, :unome, :uperfil, :modulo, :acao, :etipo, :eid, :resumo, :detalhes, :ip, :ua)
            ");
            if ($userId !== null && $userId > 0) {
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':uid', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':unome', mb_substr($userNome, 0, 150));
            $stmt->bindValue(':uperfil', mb_substr($userPerfil, 0, 40));
            $stmt->bindValue(':modulo', mb_substr($modulo, 0, 80));
            $stmt->bindValue(':acao', mb_substr($acao, 0, 80));
            $stmt->bindValue(':etipo', $entidadeTipo !== null ? mb_substr($entidadeTipo, 0, 80) : null);
            if ($entidadeId !== null && $entidadeId > 0) {
                $stmt->bindValue(':eid', $entidadeId, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':eid', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':resumo', mb_substr($resumo !== '' ? $resumo : "{$modulo}: {$acao}", 0, 255));
            $stmt->bindValue(':detalhes', !empty($detalhes) ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null);
            $stmt->bindValue(':ip', $ip);
            $stmt->bindValue(':ua', $ua);
            $stmt->execute();
        } catch (Throwable $e) {
            error_log('[AuditLogService::registrar] ' . $e->getMessage());
        }
    }

    public static function listarRecentes(int $limit = 40, ?string $modulo = null): array
    {
        try {
            $pdo = Database::connection();
            $limit = max(1, min(200, $limit));
            if ($modulo !== null && $modulo !== '') {
                $stmt = $pdo->prepare("SELECT * FROM audit_logs WHERE modulo = :m ORDER BY id DESC LIMIT {$limit}");
                $stmt->bindValue(':m', $modulo);
                $stmt->execute();
                return $stmt->fetchAll();
            }
            $stmt = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT {$limit}");
            return $stmt ? $stmt->fetchAll() : [];
        } catch (Throwable $e) {
            error_log('[AuditLogService::listarRecentes] ' . $e->getMessage());
            return [];
        }
    }
}
