<?php
declare(strict_types=1);

namespace Modules\FinanceiroC6\Repositories;

use Config\Database;
use PDO;

class CobrancaRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function listAll(): array
    {
        $sql = "
            SELECT c.*, u.nome AS cliente_nome, u.cpf_cnpj AS cliente_cpf_cnpj, u.email AS cliente_email
            FROM c6_cobrancas c
            JOIN users u ON u.id = c.cliente_id
            ORDER BY c.created_at DESC, c.id DESC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function listByClient(int $clientId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM c6_cobrancas
            WHERE cliente_id = :cliente_id
            ORDER BY FIELD(status, 'vencido', 'pendente', 'pago', 'cancelado'), vencimento ASC, id DESC
        ");
        $stmt->bindValue(':cliente_id', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT c.*, u.nome AS cliente_nome, u.cpf_cnpj AS cliente_cpf_cnpj, u.email AS cliente_email, u.telefone AS cliente_telefone
            FROM c6_cobrancas c
            JOIN users u ON u.id = c.cliente_id
            WHERE c.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByTxid(string $txid): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM c6_cobrancas WHERE txid = :txid LIMIT 1");
        $stmt->bindValue(':txid', $txid);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO c6_cobrancas (
                txid, cliente_id, origem_tipo, origem_id, competencia, descricao, valor, vencimento,
                status, pix_copia_cola, pix_qrcode_base64, c6_loc_id, c6_raw_response, financeiro_contabil_id
            ) VALUES (
                :txid, :cliente_id, :origem_tipo, :origem_id, :competencia, :descricao, :valor, :vencimento,
                'pendente', :pix_copia_cola, :pix_qrcode_base64, :c6_loc_id, :c6_raw_response, :financeiro_contabil_id
            )
        ");
        $stmt->bindValue(':txid', $data['txid']);
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':origem_tipo', $data['origem_tipo']);
        $stmt->bindValue(':origem_id', !empty($data['origem_id']) ? (int)$data['origem_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':competencia', $data['competencia'] ?: null);
        $stmt->bindValue(':descricao', $data['descricao']);
        $stmt->bindValue(':valor', $data['valor']);
        $stmt->bindValue(':vencimento', $data['vencimento']);
        $stmt->bindValue(':pix_copia_cola', $data['pix_copia_cola'] ?: null);
        $stmt->bindValue(':pix_qrcode_base64', $data['pix_qrcode_base64'] ?: null);
        $stmt->bindValue(':c6_loc_id', $data['c6_loc_id'] ?: null);
        $stmt->bindValue(':c6_raw_response', $data['c6_raw_response'] ?: null);
        $stmt->bindValue(':financeiro_contabil_id', !empty($data['financeiro_contabil_id']) ? (int)$data['financeiro_contabil_id'] : null, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function markOverdue(): void
    {
        $this->db->exec("UPDATE c6_cobrancas SET status = 'vencido' WHERE status = 'pendente' AND vencimento < CURDATE()");
    }

    public function logWebhook(array $log): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO c6_webhook_logs (
                txid, e2e_id, evento, assinatura_valida, processado, ip_origem, headers_json, payload_raw, mensagem_erro
            ) VALUES (
                :txid, :e2e_id, :evento, :assinatura_valida, :processado, :ip_origem, :headers_json, :payload_raw, :mensagem_erro
            )
        ");
        $stmt->bindValue(':txid', $log['txid'] ?? null);
        $stmt->bindValue(':e2e_id', $log['e2e_id'] ?? null);
        $stmt->bindValue(':evento', $log['evento'] ?? 'pix.received');
        $stmt->bindValue(':assinatura_valida', !empty($log['assinatura_valida']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':processado', !empty($log['processado']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':ip_origem', $log['ip_origem'] ?? '0.0.0.0');
        $stmt->bindValue(':headers_json', $log['headers_json'] ?? null);
        $stmt->bindValue(':payload_raw', $log['payload_raw'] ?? '');
        $stmt->bindValue(':mensagem_erro', $log['mensagem_erro'] ?? null);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function listRecentWebhookLogs(int $limit = 25): array
    {
        $stmt = $this->db->prepare("SELECT * FROM c6_webhook_logs ORDER BY created_at DESC, id DESC LIMIT :lim");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getClients(): array
    {
        return $this->db->query("SELECT id, nome, cpf_cnpj, email FROM users WHERE perfil = 'cliente' ORDER BY nome ASC")->fetchAll();
    }

    public function getActiveRecurringMarketingProjects(): array
    {
        return $this->db->query("
            SELECT p.*, u.nome AS cliente_nome, u.cpf_cnpj AS cliente_cpf_cnpj
            FROM mkt_projetos p
            JOIN users u ON u.id = p.cliente_id
            WHERE p.tipo_cobranca = 'mensal' AND p.status IN ('aprovado', 'em_andamento') AND p.valor > 0
        ")->fetchAll();
    }

    public function existsForOriginAndCompetence(string $origemTipo, int $origemId, string $competencia): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1 FROM c6_cobrancas
            WHERE origem_tipo = :ot AND origem_id = :oid AND competencia = :comp AND status != 'cancelado'
            LIMIT 1
        ");
        $stmt->bindValue(':ot', $origemTipo);
        $stmt->bindValue(':oid', $origemId, PDO::PARAM_INT);
        $stmt->bindValue(':comp', $competencia);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }
}
