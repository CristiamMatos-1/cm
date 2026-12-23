<?php
declare(strict_types=1);

namespace Modules\Marketing\Repositories;

use Config\Database;
use PDO;

class MarketingRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function listAll(): array
    {
        $sql = "
            SELECT p.*, c.nome AS cliente_nome, c.email AS cliente_email, c.telefone AS cliente_telefone,
                   r.nome AS responsavel_nome,
                   (SELECT COUNT(*) FROM mkt_etapas e WHERE e.projeto_id = p.id) AS total_etapas,
                   (SELECT COUNT(*) FROM mkt_etapas e WHERE e.projeto_id = p.id AND e.status = 'concluido') AS etapas_concluidas
            FROM mkt_projetos p
            JOIN users c ON c.id = p.cliente_id
            LEFT JOIN users r ON r.id = p.responsavel_id
            ORDER BY p.created_at DESC, p.id DESC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function listByClient(int $clientId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, r.nome AS responsavel_nome,
                   (SELECT COUNT(*) FROM mkt_etapas e WHERE e.projeto_id = p.id) AS total_etapas,
                   (SELECT COUNT(*) FROM mkt_etapas e WHERE e.projeto_id = p.id AND e.status = 'concluido') AS etapas_concluidas
            FROM mkt_projetos p
            LEFT JOIN users r ON r.id = p.responsavel_id
            WHERE p.cliente_id = :cliente_id
            ORDER BY p.created_at DESC, p.id DESC
        ");
        $stmt->bindValue(':cliente_id', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome AS cliente_nome, c.email AS cliente_email, c.telefone AS cliente_telefone,
                   r.nome AS responsavel_nome
            FROM mkt_projetos p
            JOIN users c ON c.id = p.cliente_id
            LEFT JOIN users r ON r.id = p.responsavel_id
            WHERE p.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByToken(string $token): ?array
    {
        if ($token === '' || strlen($token) > 128) {
            return null;
        }
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome AS cliente_nome, c.email AS cliente_email, c.telefone AS cliente_telefone
            FROM mkt_projetos p
            JOIN users c ON c.id = p.cliente_id
            WHERE p.token_aprovacao = :token
            LIMIT 1
        ");
        $stmt->bindValue(':token', $token);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createProject(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO mkt_projetos (
                cliente_id, responsavel_id, titulo, escopo, entregaveis, cronograma,
                tipo_cobranca, valor, dia_vencimento, data_inicio, data_previsao_fim,
                status, token_aprovacao
            ) VALUES (
                :cliente_id, :responsavel_id, :titulo, :escopo, :entregaveis, :cronograma,
                :tipo_cobranca, :valor, :dia_vencimento, :data_inicio, :data_previsao_fim,
                'proposta', :token_aprovacao
            )
        ");
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':responsavel_id', !empty($data['responsavel_id']) ? (int)$data['responsavel_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':titulo', $data['titulo']);
        $stmt->bindValue(':escopo', $data['escopo']);
        $stmt->bindValue(':entregaveis', $data['entregaveis']);
        $stmt->bindValue(':cronograma', $data['cronograma'] ?? null);
        $stmt->bindValue(':tipo_cobranca', $data['tipo_cobranca']);
        $stmt->bindValue(':valor', $data['valor']);
        $stmt->bindValue(':dia_vencimento', $data['dia_vencimento'] ?? 10, PDO::PARAM_INT);
        $stmt->bindValue(':data_inicio', $data['data_inicio'] ?: null);
        $stmt->bindValue(':data_previsao_fim', $data['data_previsao_fim'] ?: null);
        $stmt->bindValue(':token_aprovacao', $data['token_aprovacao']);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function addMilestone(int $projectId, array $milestone): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO mkt_etapas (projeto_id, ordem, titulo, descricao, status, prazo, aguardando_cliente)
            VALUES (:projeto_id, :ordem, :titulo, :descricao, :status, :prazo, :aguardando_cliente)
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->bindValue(':ordem', (int)($milestone['ordem'] ?? 1), PDO::PARAM_INT);
        $stmt->bindValue(':titulo', $milestone['titulo']);
        $stmt->bindValue(':descricao', $milestone['descricao'] ?? null);
        $stmt->bindValue(':status', $milestone['status'] ?? 'briefing');
        $stmt->bindValue(':prazo', !empty($milestone['prazo']) ? $milestone['prazo'] : null);
        $stmt->bindValue(':aguardando_cliente', !empty($milestone['aguardando_cliente']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function getMilestones(int $projectId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM mkt_etapas
            WHERE projeto_id = :projeto_id
            ORDER BY ordem ASC, id ASC
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findMilestoneById(int $milestoneId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM mkt_etapas WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $milestoneId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateMilestoneStatus(int $milestoneId, string $status, bool $waitingClient): bool
    {
        $stmt = $this->db->prepare("
            UPDATE mkt_etapas
            SET status = :status,
                aguardando_cliente = :aguardando,
                concluido_em = CASE WHEN :status_check = 'concluido' THEN COALESCE(concluido_em, NOW()) ELSE NULL END
            WHERE id = :id
        ");
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':aguardando', $waitingClient ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':status_check', $status);
        $stmt->bindValue(':id', $milestoneId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function updateProjectStatus(int $projectId, string $status, bool $markApprovedNow = false): bool
    {
        $sql = "UPDATE mkt_projetos SET status = :status"
            . ($markApprovedNow ? ", aprovado_em = NOW()" : "")
            . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $projectId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function logApproval(int $projectId, string $action, ?string $obs, string $ip, string $userAgent): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO mkt_aprovacoes_log (projeto_id, acao, observacao, ip_address, user_agent)
            VALUES (:projeto_id, :acao, :observacao, :ip, :ua)
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->bindValue(':acao', $action);
        $stmt->bindValue(':observacao', $obs);
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':ua', substr($userAgent, 0, 500));
        $stmt->execute();
    }

    public function getApprovalLogs(int $projectId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM mkt_aprovacoes_log
            WHERE projeto_id = :projeto_id
            ORDER BY created_at DESC, id DESC
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addComment(int $projectId, ?int $milestoneId, int $authorId, string $message): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO mkt_comentarios (projeto_id, etapa_id, autor_id, mensagem)
            VALUES (:projeto_id, :etapa_id, :autor_id, :mensagem)
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->bindValue(':etapa_id', $milestoneId, PDO::PARAM_INT);
        $stmt->bindValue(':autor_id', $authorId, PDO::PARAM_INT);
        $stmt->bindValue(':mensagem', $message);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function getComments(int $projectId): array
    {
        $stmt = $this->db->prepare("
            SELECT cm.*, u.nome AS autor_nome, u.perfil AS autor_perfil, e.titulo AS etapa_titulo
            FROM mkt_comentarios cm
            JOIN users u ON u.id = cm.autor_id
            LEFT JOIN mkt_etapas e ON e.id = cm.etapa_id
            WHERE cm.projeto_id = :projeto_id
            ORDER BY cm.created_at DESC, cm.id DESC
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addAttachment(int $projectId, ?int $milestoneId, int $userId, array $fileMeta): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO mkt_anexos (projeto_id, etapa_id, usuario_id, nome_original, caminho_storage, mime_type, tamanho_bytes)
            VALUES (:projeto_id, :etapa_id, :usuario_id, :nome_original, :caminho_storage, :mime_type, :tamanho_bytes)
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->bindValue(':etapa_id', $milestoneId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':nome_original', $fileMeta['original_name']);
        $stmt->bindValue(':caminho_storage', $fileMeta['relative_path']);
        $stmt->bindValue(':mime_type', $fileMeta['mime_type']);
        $stmt->bindValue(':tamanho_bytes', (int)$fileMeta['size'], PDO::PARAM_INT);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function getAttachments(int $projectId): array
    {
        $stmt = $this->db->prepare("
            SELECT a.*, u.nome AS autor_nome, e.titulo AS etapa_titulo
            FROM mkt_anexos a
            JOIN users u ON u.id = a.usuario_id
            LEFT JOIN mkt_etapas e ON e.id = a.etapa_id
            WHERE a.projeto_id = :projeto_id
            ORDER BY a.created_at DESC, a.id DESC
        ");
        $stmt->bindValue(':projeto_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findAttachmentById(int $attachmentId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT a.*, p.cliente_id
            FROM mkt_anexos a
            JOIN mkt_projetos p ON p.id = a.projeto_id
            WHERE a.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $attachmentId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getClients(): array
    {
        return $this->db->query("SELECT id, nome, email, telefone FROM users WHERE perfil = 'cliente' ORDER BY nome ASC")->fetchAll();
    }

    public function getStaff(): array
    {
        return $this->db->query("SELECT id, nome, perfil FROM users WHERE perfil IN ('admin', 'tecnico') ORDER BY nome ASC")->fetchAll();
    }
}
