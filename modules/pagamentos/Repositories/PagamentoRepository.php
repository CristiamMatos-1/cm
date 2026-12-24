<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Repositories;

use Config\Database;
use PDO;

/**
 * Repositório PDO das cobranças/pagamentos Mercado Pago e logs de Webhook.
 */
final class PagamentoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function listAll(?string $status = null): array
    {
        $sql = "
            SELECT p.*, u.nome AS cliente_nome, u.email AS cliente_email, u.cpf_cnpj AS cliente_documento
            FROM mp_pagamentos p
            JOIN users u ON u.id = p.cliente_id
        ";
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE p.status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listByCliente(int $clienteId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.nome AS cliente_nome, u.email AS cliente_email, u.cpf_cnpj AS cliente_documento
            FROM mp_pagamentos p
            JOIN users u ON u.id = p.cliente_id
            WHERE p.cliente_id = :cid
            ORDER BY FIELD(p.status, 'vencido', 'pendente', 'em_analise', 'rejeitado', 'pago', 'estornado', 'cancelado'), p.vencimento ASC, p.id DESC
        ");
        $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.nome AS cliente_nome, u.email AS cliente_email, u.cpf_cnpj AS cliente_documento, u.telefone AS cliente_telefone
            FROM mp_pagamentos p
            JOIN users u ON u.id = p.cliente_id
            WHERE p.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByExternalReference(string $ref): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM mp_pagamentos WHERE external_reference = :ref LIMIT 1');
        $stmt->bindValue(':ref', $ref);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByMpPaymentId(string $mpPaymentId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM mp_pagamentos WHERE mp_payment_id = :mpid LIMIT 1');
        $stmt->bindValue(':mpid', $mpPaymentId);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO mp_pagamentos (
                external_reference, idempotency_key, cliente_id, origem_tipo, origem_id, competencia,
                descricao, valor, valor_original, vencimento, gateway, ambiente, status, financeiro_contabil_id
            ) VALUES (
                :external_reference, :idempotency_key, :cliente_id, :origem_tipo, :origem_id, :competencia,
                :descricao, :valor, :valor_original, :vencimento, :gateway, :ambiente, :status, :financeiro_contabil_id
            )
        ");
        $stmt->bindValue(':external_reference', $data['external_reference']);
        $stmt->bindValue(':idempotency_key', $data['idempotency_key'] ?? null);
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':origem_tipo', $data['origem_tipo'] ?? 'avulso');
        $stmt->bindValue(':origem_id', $data['origem_id'] !== null ? (int)$data['origem_id'] : null, $data['origem_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':competencia', $data['competencia'] ?? null);
        $stmt->bindValue(':descricao', $data['descricao']);
        $stmt->bindValue(':valor', $data['valor']);
        $stmt->bindValue(':valor_original', $data['valor_original'] ?? $data['valor']);
        $stmt->bindValue(':vencimento', $data['vencimento']);
        $stmt->bindValue(':gateway', $data['gateway'] ?? 'mercadopago');
        $stmt->bindValue(':ambiente', ($data['ambiente'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox');
        $stmt->bindValue(':status', $data['status'] ?? 'pendente');
        $stmt->bindValue(':financeiro_contabil_id', $data['financeiro_contabil_id'] !== null ? (int)$data['financeiro_contabil_id'] : null, $data['financeiro_contabil_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function updatePaymentResult(int $id, array $data): void
    {
        $stmt = $this->db->prepare("
            UPDATE mp_pagamentos SET
                idempotency_key   = COALESCE(:idempotency_key, idempotency_key),
                ambiente          = COALESCE(:ambiente, ambiente),
                mp_payment_id     = COALESCE(:mp_payment_id, mp_payment_id),
                payment_method_id = COALESCE(:payment_method_id, payment_method_id),
                payment_type_id   = COALESCE(:payment_type_id, payment_type_id),
                installments      = COALESCE(:installments, installments),
                mp_status         = COALESCE(:mp_status, mp_status),
                mp_status_detail  = COALESCE(:mp_status_detail, mp_status_detail),
                status            = COALESCE(:status, status),
                qr_code           = COALESCE(:qr_code, qr_code),
                qr_code_base64    = COALESCE(:qr_code_base64, qr_code_base64),
                ticket_url        = COALESCE(:ticket_url, ticket_url),
                expires_at        = COALESCE(:expires_at, expires_at),
                pago_em           = COALESCE(:pago_em, pago_em),
                raw_response      = COALESCE(:raw_response, raw_response)
            WHERE id = :id
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':idempotency_key', $data['idempotency_key'] ?? null);
        $stmt->bindValue(':ambiente', $data['ambiente'] ?? null);
        $stmt->bindValue(':mp_payment_id', $data['mp_payment_id'] ?? null);
        $stmt->bindValue(':payment_method_id', $data['payment_method_id'] ?? null);
        $stmt->bindValue(':payment_type_id', $data['payment_type_id'] ?? null);
        $stmt->bindValue(':installments', isset($data['installments']) ? (int)$data['installments'] : null, isset($data['installments']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':mp_status', $data['mp_status'] ?? null);
        $stmt->bindValue(':mp_status_detail', $data['mp_status_detail'] ?? null);
        $stmt->bindValue(':status', $data['status'] ?? null);
        $stmt->bindValue(':qr_code', $data['qr_code'] ?? null);
        $stmt->bindValue(':qr_code_base64', $data['qr_code_base64'] ?? null);
        $stmt->bindValue(':ticket_url', $data['ticket_url'] ?? null);
        $stmt->bindValue(':expires_at', $data['expires_at'] ?? null);
        $stmt->bindValue(':pago_em', $data['pago_em'] ?? null);
        $stmt->bindValue(':raw_response', $data['raw_response'] ?? null);
        $stmt->execute();
    }

    public function logWebhook(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO mp_webhook_logs (
                mp_event_id, mp_data_id, event_type, event_action, x_request_id, x_signature_header,
                assinatura_valida, processado, ip_origem, headers_json, payload_raw, mensagem_erro
            ) VALUES (
                :mp_event_id, :mp_data_id, :event_type, :event_action, :x_request_id, :x_signature_header,
                :assinatura_valida, :processado, :ip_origem, :headers_json, :payload_raw, :mensagem_erro
            )
        ");
        $stmt->bindValue(':mp_event_id', $data['mp_event_id'] ?? null);
        $stmt->bindValue(':mp_data_id', $data['mp_data_id'] ?? null);
        $stmt->bindValue(':event_type', substr((string)($data['event_type'] ?? 'payment'), 0, 80));
        $stmt->bindValue(':event_action', $data['event_action'] ?? null);
        $stmt->bindValue(':x_request_id', $data['x_request_id'] ?? null);
        $stmt->bindValue(':x_signature_header', isset($data['x_signature_header']) ? substr((string)$data['x_signature_header'], 0, 255) : null);
        $stmt->bindValue(':assinatura_valida', !empty($data['assinatura_valida']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':processado', !empty($data['processado']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':ip_origem', substr((string)($data['ip_origem'] ?? '0.0.0.0'), 0, 45));
        $stmt->bindValue(':headers_json', $data['headers_json'] ?? null);
        $stmt->bindValue(':payload_raw', (string)($data['payload_raw'] ?? ''));
        $stmt->bindValue(':mensagem_erro', $data['mensagem_erro'] ?? null);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function updateWebhookLog(int $logId, bool $processado, ?string $erro = null): void
    {
        $stmt = $this->db->prepare('UPDATE mp_webhook_logs SET processado = :p, mensagem_erro = :e WHERE id = :id');
        $stmt->bindValue(':p', $processado ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':e', $erro);
        $stmt->bindValue(':id', $logId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function listRecentWebhooks(int $limit = 20): array
    {
        $stmt = $this->db->prepare('SELECT * FROM mp_webhook_logs ORDER BY id DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listClientes(): array
    {
        return $this->db->query("SELECT id, nome, cpf_cnpj, email FROM users WHERE perfil = 'cliente' ORDER BY nome ASC")->fetchAll();
    }

    public function listProjetosMarketingMensaisAtivos(): array
    {
        return $this->db->query("
            SELECT p.*, u.nome AS cliente_nome, u.cpf_cnpj, u.email
            FROM mkt_projetos p
            JOIN users u ON u.id = p.cliente_id
            WHERE p.tipo_cobranca = 'mensal' AND p.status IN ('aprovado', 'em_andamento')
        ")->fetchAll();
    }

    public function existeCobrancaMensalMarketing(int $projetoId, string $competencia): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM mp_pagamentos
            WHERE origem_tipo = 'marketing_mensalidade' AND origem_id = :pid AND competencia = :comp AND status <> 'cancelado'
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->bindValue(':comp', $competencia);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }
}
