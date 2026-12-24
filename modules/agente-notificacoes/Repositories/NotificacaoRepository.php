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
        $uid = !empty($data['user_id']) ? (int)$data['user_id'] : null;
        $stmt->bindValue(':uid', $uid, $uid === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':contato', (string)($data['contato'] ?? ''));
        $stmt->bindValue(':tipo', (string)($data['tipo_pendencia'] ?? ''));
        $stmt->bindValue(':ent_tipo', (string)($data['entidade_tipo'] ?? ''));
        $stmt->bindValue(':ent_id', (int)($data['entidade_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':canal', (string)($data['canal'] ?? 'email'));
        $stmt->bindValue(':status', (string)($data['status'] ?? 'erro'));
        $stmt->bindValue(':erro', $data['detalhes_erro'] ?? null);
        $stmt->execute();
    }

    public function listRecentLogs(int $limit = 50): array
    {
        try {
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
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] listRecentLogs: ' . $e->getMessage());
            return [];
        }
    }

    /** 1. Propostas de Marketing aguardando aprovação do cliente */
    public function findPendingMarketingProposals(): array
    {
        try {
            return $this->db->query("
                SELECT p.id, p.titulo, p.valor, p.token_aprovacao, p.cliente_id,
                       u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
                FROM mkt_projetos p
                JOIN users u ON u.id = p.cliente_id
                WHERE p.status IN ('proposta', 'ajuste_solicitado')
            ")->fetchAll();
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] findPendingMarketingProposals: ' . $e->getMessage());
            return [];
        }
    }

    /** 2. Etapas de Marketing aguardando material ou aprovação do cliente */
    public function findMarketingStagesWaitingClient(): array
    {
        try {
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
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] findMarketingStagesWaitingClient: ' . $e->getMessage());
            return [];
        }
    }

    /** 3. Orçamentos de OS aguardando aprovação do cliente */
    public function findPendingOsBudgets(): array
    {
        try {
            return $this->db->query("
                SELECT o.id, o.codigo_os, o.marca, o.modelo, o.valor_total, o.token_aprovacao, o.cliente_id,
                       u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
                FROM os_ordens o
                JOIN users u ON u.id = o.cliente_id
                WHERE o.orcamento_status = 'aguardando_aprovacao'
                  AND o.status NOT IN ('cancelada', 'entregue')
            ")->fetchAll();
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] findPendingOsBudgets: ' . $e->getMessage());
            return [];
        }
    }

    /** 4. Cobranças Mercado Pago próximas do vencimento ou em atraso */
    public function findUpcomingAndOverdueInvoices(int $daysBefore): array
    {
        try {
            // Atualiza faturas vencidas antes de varrer
            $this->db->exec("UPDATE mp_pagamentos SET status = 'vencido' WHERE status = 'pendente' AND vencimento < CURDATE()");

            $stmt = $this->db->prepare("
                SELECT p.id, p.external_reference, p.descricao, p.valor, p.valor_original, p.juros_isentos, p.vencimento, p.status, p.cliente_id,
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
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] findUpcomingAndOverdueInvoices: ' . $e->getMessage());
            return [];
        }
    }

    /** 5. Template configurável pelo administrador (mensagens_automaticas_config) */
    public function getMessageTemplate(string $chave): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM mensagens_automaticas_config WHERE chave = :chave LIMIT 1");
            $stmt->bindValue(':chave', $chave);
            $stmt->execute();
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] getMessageTemplate: ' . $e->getMessage());
            return null;
        }
    }

    /** Lista todos os templates configuráveis (semeando padrões caso a tabela esteja vazia). */
    public function listMessageTemplates(): array
    {
        try {
            $rows = $this->db->query("SELECT * FROM mensagens_automaticas_config ORDER BY id ASC")->fetchAll();
            if (empty($rows)) {
                $this->seedDefaultTemplates();
                $rows = $this->db->query("SELECT * FROM mensagens_automaticas_config ORDER BY id ASC")->fetchAll();
            }
            return $rows;
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] listMessageTemplates: ' . $e->getMessage());
            return [];
        }
    }

    public function saveMessageTemplate(
        string $chave,
        string $assuntoEmail,
        string $templateMensagem,
        int $ativo,
        int $cooldownHoras,
        ?int $updatedBy = null
    ): bool {
        $stmt = $this->db->prepare("
            UPDATE mensagens_automaticas_config
            SET assunto_email = :assunto,
                template_mensagem = :corpo,
                ativo = :ativo,
                cooldown_horas = :cooldown,
                updated_by = :uid
            WHERE chave = :chave
        ");
        $stmt->bindValue(':assunto', $assuntoEmail);
        $stmt->bindValue(':corpo', $templateMensagem);
        $stmt->bindValue(':ativo', $ativo ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':cooldown', max(1, min(720, $cooldownHoras)), PDO::PARAM_INT);
        $stmt->bindValue(':uid', $updatedBy, $updatedBy === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':chave', $chave);
        return $stmt->execute();
    }

    private function seedDefaultTemplates(): void
    {
        $defaults = [
            [
                'chave'    => 'orcamento_pendente',
                'titulo'   => 'Boas-vindas e Lembrete de Orçamento em Aberto',
                'assunto'  => 'DevSolutio — Seu orçamento {{titulo_orcamento}} aguarda sua aprovação',
                'corpo'    => 'Olá, {{nome_cliente}}! Que alegria ter você como nosso cliente na DevSolutio! Passando rapidamente para dar as boas-vindas e lembrar que temos um orçamento em aberto esperando por você ({{titulo_orcamento}} - R$ {{valor}}). Se tiver qualquer dúvida ou quiser fazer algum ajuste, estamos à disposição para conversar. Você pode revisar e aprovar diretamente pelo link abaixo: {{link_orcamento}}. Um forte abraço, Equipe DevSolutio!',
                'cooldown' => 48,
            ],
            [
                'chave'    => 'contrato_vencimento',
                'titulo'   => 'Lembrete de Vencimento de Mensalidade de Contrato',
                'assunto'  => 'DevSolutio — Lembrete de Mensalidade do Contrato ({{vencimento}})',
                'corpo'    => 'Olá, {{nome_cliente}}! Passando para lembrar que a mensalidade do seu contrato DevSolutio ({{descricao}}) no valor de R$ {{valor}} vence em {{vencimento}}. Você pode pagar rapidamente via Pix ou Cartão pelo link: {{link_pagamento}}. Qualquer dúvida, conte com a nossa equipe!',
                'cooldown' => 24,
            ],
        ];

        $ins = $this->db->prepare("
            INSERT IGNORE INTO mensagens_automaticas_config (chave, titulo, assunto_email, template_mensagem, ativo, cooldown_horas)
            VALUES (:chave, :titulo, :assunto, :corpo, 1, :cooldown)
        ");
        foreach ($defaults as $d) {
            $ins->execute([
                ':chave'    => $d['chave'],
                ':titulo'   => $d['titulo'],
                ':assunto'  => $d['assunto'],
                ':corpo'    => $d['corpo'],
                ':cooldown' => $d['cooldown'],
            ]);
        }
    }

    /** 6. Orçamentos comerciais (tabela budgets) com status Pendente / Em Aberto */
    public function findPendingBudgets(): array
    {
        try {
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
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] findPendingBudgets: ' . $e->getMessage());
            return [];
        }
    }

    /** 7. Contratos ativos com cobrança recorrente mensal habilitada */
    public function findActiveAutoBillingContracts(): array
    {
        try {
            return $this->db->query("
                SELECT c.*,
                       u.nome AS cliente_nome,
                       COALESCE(NULLIF(u.email_financeiro, ''), u.email) AS cliente_email,
                       u.telefone AS cliente_telefone
                FROM contracts c
                JOIN users u ON u.id = c.cliente_id
                WHERE c.status = 'ativo'
                  AND c.auto_cobrar = 1
                  AND (c.data_validade IS NULL OR c.data_validade >= CURDATE())
                  AND u.ativo = 1
                  AND u.deleted_at IS NULL
                ORDER BY c.id ASC
            ")->fetchAll();
        } catch (\Throwable $e) {
            error_log('[NotificacaoRepository] findActiveAutoBillingContracts: ' . $e->getMessage());
            return [];
        }
    }
}
