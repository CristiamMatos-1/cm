<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Repositories;

use Config\Database;
use PDO;

class NotificacaoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Regra anti-spam (Cooldown): retorna true se já houve envio bem-sucedido nas últimas N horas.
     */
    public function isInCooldown(
        string $contato,
        string $tipoPendencia,
        string $entidadeTipo,
        int $entidadeId,
        string $canal,
        int $cooldownHours
    ): bool {
        $stmt = $this->db->prepare("
            SELECT 1 FROM notificacoes_log
            WHERE destinatario_contato = :contato
              AND tipo_pendencia = :tipo
              AND entidade_tipo = :ent_tipo
              AND entidade_id = :ent_id
              AND canal = :canal
              AND status = 'enviado'
              AND enviado_em >= DATE_SUB(NOW(), INTERVAL :hours HOUR)
            LIMIT 1
        ");
        $stmt->bindValue(':contato', $contato);
        $stmt->bindValue(':tipo', $tipoPendencia);
        $stmt->bindValue(':ent_tipo', $entidadeTipo);
        $stmt->bindValue(':ent_id', $entidadeId, PDO::PARAM_INT);
        $stmt->bindValue(':canal', $canal);
        $stmt->bindValue(':hours', max(1, $cooldownHours), PDO::PARAM_INT);
        $stmt->execute();

        return (bool)$stmt->fetchColumn();
    }

    public function registerLog(array $data): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO notificacoes_log (
                destinatario_user_id, destinatario_contato, tipo_pendencia,
                entidade_tipo, entidade_id, canal, status, detalhes_erro, enviado_em
            ) VALUES (
                :uid, :contato, :tipo, :ent_tipo, :ent_id, :canal, :status, :erro, NOW()
            )
        ");
        $stmt->bindValue(':uid', !empty($data['user_id']) ? (int)$data['user_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':contato', $data['contato']);
        $stmt->bindValue(':tipo', $data['tipo_pendencia']);
        $stmt->bindValue(':ent_tipo', $data['entidade_tipo']);
        $stmt->bindValue(':ent_id', (int)$data['entidade_id'], PDO::PARAM_INT);
        $stmt->bindValue(':canal', $data['canal']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':erro', $data['detalhes_erro'] ?? null);
        $stmt->execute();
    }

    public function listRecentLogs(int $limit = 50): array
    {
        $stmt = $this->db->prepare("
            SELECT l.*, u.nome AS destinatario_nome
            FROM notificacoes_log l
            LEFT JOIN users u ON u.id = l.destinatario_user_id
            ORDER BY l.enviado_em DESC, l.id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** 1. Propostas de Marketing aguardando aprovação do cliente */
    public function findPendingMarketingProposals(): array
    {
        return $this->db->query("
            SELECT p.id, p.titulo, p.valor, p.token_aprovacao, p.cliente_id,
                   u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
            FROM mkt_projetos p
            JOIN users u ON u.id = p.cliente_id
            WHERE p.status IN ('proposta', 'ajuste_solicitado')
        ")->fetchAll();
    }

    /** 2. Etapas de Marketing aguardando material ou aprovação do cliente */
    public function findMarketingStagesWaitingClient(): array
    {
        return $this->db->query("
            SELECT e.id, e.titulo AS etapa_titulo, e.status AS etapa_status, e.prazo,
                   p.id AS projeto_id, p.titulo AS projeto_titulo, p.cliente_id,
                   u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
            FROM mkt_etapas e
            JOIN mkt_projetos p ON p.id = e.projeto_id
            JOIN users u ON u.id = p.cliente_id
            WHERE p.status IN ('aprovado', 'em_andamento')
              AND e.status != 'concluido'
              AND (e.aguardando_cliente = 1 OR e.status = 'em_aprovacao')
        ")->fetchAll();
    }

    /** 3. Orçamentos de OS aguardando aprovação do cliente */
    public function findPendingOsBudgets(): array
    {
        return $this->db->query("
            SELECT o.id, o.codigo_os, o.marca, o.modelo, o.valor_total, o.token_aprovacao, o.cliente_id,
                   u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
            FROM os_ordens o
            JOIN users u ON u.id = o.cliente_id
            WHERE o.orcamento_status = 'aguardando_aprovacao'
              AND o.status NOT IN ('cancelada', 'entregue')
        ")->fetchAll();
    }

    /** 4. Cobranças Mercado Pago próximas do vencimento ou em atraso */
    public function findUpcomingAndOverdueInvoices(int $daysBefore): array
    {
        // Atualiza faturas vencidas antes de varrer
        $this->db->exec("UPDATE mp_pagamentos SET status = 'vencido' WHERE status = 'pendente' AND vencimento < CURDATE()");

        $stmt = $this->db->prepare("
            SELECT p.id, p.external_reference, p.descricao, p.valor, p.vencimento, p.status, p.cliente_id,
                   (p.vencimento < CURDATE()) AS em_atraso,
                   u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
            FROM mp_pagamentos p
            JOIN users u ON u.id = p.cliente_id
            WHERE p.status IN ('pendente', 'vencido')
              AND p.vencimento <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
            ORDER BY p.vencimento ASC
        ");
        $stmt->bindValue(':days', max(1, $daysBefore), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** 5. Template configurável pelo administrador (mensagens_automaticas_config) */
    public function getMessageTemplate(string $chave): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM mensagens_automaticas_config WHERE chave = :chave LIMIT 1");
        $stmt->bindValue(':chave', $chave);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** 6. Orçamentos comerciais (tabela budgets) com status Pendente / Em Aberto */
    public function findPendingBudgets(): array
    {
        return $this->db->query("
            SELECT b.id, b.titulo, b.valor_total, b.token_autorizacao, b.data_validade, b.cliente_id,
                   u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
            FROM budgets b
            JOIN users u ON u.id = b.cliente_id
            WHERE b.status = 'pendente'
              AND (b.data_validade IS NULL OR b.data_validade >= CURDATE())
              AND u.ativo = 1
              AND u.deleted_at IS NULL
            ORDER BY b.created_at ASC
        ")->fetchAll();
    }

    /** 7. Contratos ativos com cobrança recorrente mensal habilitada */
    public function findActiveAutoBillingContracts(): array
    {
        return $this->db->query("
            SELECT c.*,
                   u.nome AS cliente_nome,
                   COALESCE(NULLIF(u.email_financeiro, ''), u.email) AS cliente_email,
                   u.telefone AS cliente_telefone
            FROM contracts c
            JOIN users u ON u.id = c.cliente_id
            WHERE c.status = 'ativo'
              AND c.auto_cobrar = 1
              AND c.data_validade >= CURDATE()
              AND u.ativo = 1
              AND u.deleted_at IS NULL
            ORDER BY c.id ASC
        ")->fetchAll();
    }
}
