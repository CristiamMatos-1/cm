<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Repositories;

use Config\Database;
use PDO;

class OrdemServicoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function listAll(?string $statusFilter = null): array
    {
        $sql = "
            SELECT o.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.email AS cliente_email,
                   t.nome AS tecnico_nome
            FROM os_ordens o
            JOIN users c ON c.id = o.cliente_id
            LEFT JOIN users t ON t.id = o.tecnico_id
        ";
        if ($statusFilter !== null && $statusFilter !== '') {
            $sql .= " WHERE o.status = :status";
        }
        $sql .= " ORDER BY o.created_at DESC, o.id DESC";

        $stmt = $this->db->prepare($sql);
        if ($statusFilter !== null && $statusFilter !== '') {
            $stmt->bindValue(':status', $statusFilter);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listByClient(int $clientId): array
    {
        $stmt = $this->db->prepare("
            SELECT o.*, t.nome AS tecnico_nome
            FROM os_ordens o
            LEFT JOIN users t ON t.id = o.tecnico_id
            WHERE o.cliente_id = :cliente_id
            ORDER BY o.created_at DESC, o.id DESC
        ");
        $stmt->bindValue(':cliente_id', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT o.*, c.nome AS cliente_nome, c.cpf_cnpj AS cliente_cpf_cnpj,
                   c.telefone AS cliente_telefone, c.email AS cliente_email,
                   t.nome AS tecnico_nome
            FROM os_ordens o
            JOIN users c ON c.id = o.cliente_id
            LEFT JOIN users t ON t.id = o.tecnico_id
            WHERE o.id = :id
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
            SELECT o.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.email AS cliente_email,
                   t.nome AS tecnico_nome
            FROM os_ordens o
            JOIN users c ON c.id = o.cliente_id
            LEFT JOIN users t ON t.id = o.tecnico_id
            WHERE o.token_aprovacao = :token
            LIMIT 1
        ");
        $stmt->bindValue(':token', $token);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO os_ordens (
                codigo_os, cliente_id, tecnico_id, tipo_equipamento, marca, modelo,
                numero_serie, acessorios_deixados, defeito_relatado, checklist_entrada,
                status, token_aprovacao
            ) VALUES (
                :codigo_os, :cliente_id, :tecnico_id, :tipo_equipamento, :marca, :modelo,
                :numero_serie, :acessorios_deixados, :defeito_relatado, :checklist_entrada,
                'aguardando_analise', :token_aprovacao
            )
        ");
        $stmt->bindValue(':codigo_os', $data['codigo_os']);
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tecnico_id', !empty($data['tecnico_id']) ? (int)$data['tecnico_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':tipo_equipamento', $data['tipo_equipamento']);
        $stmt->bindValue(':marca', $data['marca']);
        $stmt->bindValue(':modelo', $data['modelo']);
        $stmt->bindValue(':numero_serie', $data['numero_serie'] ?: null);
        $stmt->bindValue(':acessorios_deixados', $data['acessorios_deixados'] ?: null);
        $stmt->bindValue(':defeito_relatado', $data['defeito_relatado']);
        $stmt->bindValue(':checklist_entrada', $data['checklist_entrada']);
        $stmt->bindValue(':token_aprovacao', $data['token_aprovacao']);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function updateExecution(int $id, array $data): bool
    {
        $isFinished = in_array($data['status'], ['pronto_retirada', 'entregue'], true);
        $sql = "
            UPDATE os_ordens SET
                tecnico_id = :tecnico_id,
                status = :status,
                laudo_inicial = :laudo_inicial,
                diagnostico_final = :diagnostico_final,
                solucao_aplicada = :solucao_aplicada,
                pecas_trocadas = :pecas_trocadas,
                garantia_dias = :garantia_dias,
                orcamento_status = :orcamento_status"
            . ($isFinished ? ", finalizado_em = COALESCE(finalizado_em, NOW())" : "")
            . " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tecnico_id', !empty($data['tecnico_id']) ? (int)$data['tecnico_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':laudo_inicial', $data['laudo_inicial'] ?: null);
        $stmt->bindValue(':diagnostico_final', $data['diagnostico_final'] ?: null);
        $stmt->bindValue(':solucao_aplicada', $data['solucao_aplicada'] ?: null);
        $stmt->bindValue(':pecas_trocadas', $data['pecas_trocadas'] ?: null);
        $stmt->bindValue(':garantia_dias', max(0, (int)$data['garantia_dias']), PDO::PARAM_INT);
        $stmt->bindValue(':orcamento_status', $data['orcamento_status']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function addBudgetItem(int $ordemId, string $tipo, string $descricao, int $quantidade, float $valorUnitario): int
    {
        $subtotal = round($quantidade * $valorUnitario, 2);
        $stmt = $this->db->prepare("
            INSERT INTO os_orcamento_itens (ordem_id, tipo, descricao, quantidade, valor_unitario, subtotal)
            VALUES (:ordem_id, :tipo, :descricao, :quantidade, :valor_unitario, :subtotal)
        ");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
        $stmt->bindValue(':valor_unitario', $valorUnitario);
        $stmt->bindValue(':subtotal', $subtotal);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function removeBudgetItem(int $itemId): ?int
    {
        $stmt = $this->db->prepare("SELECT ordem_id FROM os_orcamento_itens WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $itemId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $del = $this->db->prepare("DELETE FROM os_orcamento_itens WHERE id = :id");
        $del->bindValue(':id', $itemId, PDO::PARAM_INT);
        $del->execute();
        return (int)$row['ordem_id'];
    }

    public function recalculateTotals(int $ordemId): void
    {
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN tipo = 'peca' THEN subtotal ELSE 0 END), 0) AS pecas,
                COALESCE(SUM(CASE WHEN tipo = 'mao_obra' THEN subtotal ELSE 0 END), 0) AS mao_obra,
                COALESCE(SUM(subtotal), 0) AS total
            FROM os_orcamento_itens
            WHERE ordem_id = :ordem_id
        ");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->execute();
        $totals = $stmt->fetch() ?: ['pecas' => 0, 'mao_obra' => 0, 'total' => 0];

        $upd = $this->db->prepare("
            UPDATE os_ordens
            SET valor_pecas = :pecas, valor_mao_obra = :mao_obra, valor_total = :total
            WHERE id = :id
        ");
        $upd->bindValue(':pecas', $totals['pecas']);
        $upd->bindValue(':mao_obra', $totals['mao_obra']);
        $upd->bindValue(':total', $totals['total']);
        $upd->bindValue(':id', $ordemId, PDO::PARAM_INT);
        $upd->execute();
    }

    public function getBudgetItems(int $ordemId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM os_orcamento_itens WHERE ordem_id = :ordem_id ORDER BY tipo ASC, id ASC");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addPhoto(int $ordemId, int $userId, string $categoria, array $meta, ?string $legenda = null): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO os_fotos (ordem_id, usuario_id, categoria, nome_original, caminho_storage, mime_type, legenda)
            VALUES (:ordem_id, :usuario_id, :categoria, :nome_original, :caminho_storage, :mime_type, :legenda)
        ");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':categoria', $categoria);
        $stmt->bindValue(':nome_original', $meta['original_name']);
        $stmt->bindValue(':caminho_storage', $meta['relative_path']);
        $stmt->bindValue(':mime_type', $meta['mime_type']);
        $stmt->bindValue(':legenda', $legenda);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function getPhotos(int $ordemId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM os_fotos WHERE ordem_id = :ordem_id ORDER BY created_at ASC, id ASC");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findPhotoById(int $photoId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT f.*, o.cliente_id
            FROM os_fotos f
            JOIN os_ordens o ON o.id = f.ordem_id
            WHERE f.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $photoId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function logApproval(int $ordemId, string $acao, ?string $obs, string $ip, string $ua): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO os_aprovacoes_log (ordem_id, acao, observacao, ip_address, user_agent)
            VALUES (:ordem_id, :acao, :observacao, :ip, :ua)
        ");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->bindValue(':acao', $acao);
        $stmt->bindValue(':observacao', $obs);
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':ua', substr($ua, 0, 500));
        $stmt->execute();
    }

    public function getApprovalLogs(int $ordemId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM os_aprovacoes_log WHERE ordem_id = :ordem_id ORDER BY created_at DESC");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function markReportSent(int $ordemId): void
    {
        $stmt = $this->db->prepare("UPDATE os_ordens SET relatorio_enviado_em = NOW() WHERE id = :id");
        $stmt->bindValue(':id', $ordemId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function getClients(): array
    {
        return $this->db->query("SELECT id, nome, email, telefone FROM users WHERE perfil = 'cliente' ORDER BY nome ASC")->fetchAll();
    }

    public function getTechnicians(): array
    {
        return $this->db->query("SELECT id, nome, perfil FROM users WHERE perfil IN ('admin', 'tecnico') ORDER BY nome ASC")->fetchAll();
    }
}
