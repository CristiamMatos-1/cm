<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Repositories;

use Config\Database;
use Modules\AssistenciaTecnica\Services\LaborPricingService;
use PDO;

class OrdemServicoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Popula o catálogo de mão de obra especializada (Nova Lima / Grande BH - MG)
     * apenas se a tabela ainda estiver vazia (100% seguro, nunca sobrescreve edições).
     */
    public function ensureDefaultCatalogSeeded(): void
    {
        try {
            $count = (int)$this->db->query("SELECT COUNT(*) FROM os_mao_obra_catalogo")->fetchColumn();
            if ($count > 0) {
                return;
            }
            $stmt = $this->db->prepare("
                INSERT INTO os_mao_obra_catalogo
                    (nome, categoria, descricao_tecnica, valor_padrao, custo_operacional, aliquota_iss, aliquota_federal, codigo_servico_lc116, ativo)
                VALUES
                    (:nome, :categoria, :descricao_tecnica, :valor_padrao, :custo_operacional, :aliquota_iss, :aliquota_federal, :codigo_servico_lc116, 1)
            ");
            foreach (LaborPricingService::defaultCatalogServices() as $srv) {
                $stmt->execute([
                    ':nome'                 => $srv['nome'],
                    ':categoria'            => $srv['categoria'],
                    ':descricao_tecnica'    => $srv['descricao_tecnica'],
                    ':valor_padrao'         => $srv['valor_padrao'],
                    ':custo_operacional'    => $srv['custo_operacional'],
                    ':aliquota_iss'         => $srv['aliquota_iss'],
                    ':aliquota_federal'     => $srv['aliquota_federal'],
                    ':codigo_servico_lc116' => $srv['codigo_servico_lc116'],
                ]);
            }
        } catch (\Throwable $e) {
            error_log('[OrdemServicoRepository::ensureDefaultCatalogSeeded] ' . $e->getMessage());
        }
    }

    public function listLaborCatalog(bool $onlyActive = false, string $busca = ''): array
    {
        $this->ensureDefaultCatalogSeeded();
        $sql = "SELECT * FROM os_mao_obra_catalogo WHERE 1=1";
        $params = [];
        if ($onlyActive) {
            $sql .= " AND ativo = 1";
        }
        if (trim($busca) !== '') {
            $sql .= " AND (nome LIKE :q1 OR categoria LIKE :q2 OR descricao_tecnica LIKE :q3)";
            $like = '%' . trim($busca) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        $sql .= " ORDER BY ativo DESC, categoria ASC, nome ASC";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findLaborCatalogById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM os_mao_obra_catalogo WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveLaborCatalogItem(array $data, ?int $id = null): int
    {
        if ($id !== null && $id > 0) {
            $stmt = $this->db->prepare("
                UPDATE os_mao_obra_catalogo SET
                    nome = :nome,
                    categoria = :categoria,
                    descricao_tecnica = :descricao_tecnica,
                    valor_padrao = :valor_padrao,
                    custo_operacional = :custo_operacional,
                    aliquota_iss = :aliquota_iss,
                    aliquota_federal = :aliquota_federal,
                    codigo_servico_lc116 = :codigo_servico_lc116,
                    ativo = :ativo
                WHERE id = :id
            ");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO os_mao_obra_catalogo
                    (nome, categoria, descricao_tecnica, valor_padrao, custo_operacional, aliquota_iss, aliquota_federal, codigo_servico_lc116, ativo)
                VALUES
                    (:nome, :categoria, :descricao_tecnica, :valor_padrao, :custo_operacional, :aliquota_iss, :aliquota_federal, :codigo_servico_lc116, :ativo)
            ");
        }

        $stmt->bindValue(':nome', $data['nome']);
        $stmt->bindValue(':categoria', $data['categoria'] ?: 'Manutenção Geral');
        $stmt->bindValue(':descricao_tecnica', ($data['descricao_tecnica'] ?? '') !== '' ? $data['descricao_tecnica'] : null);
        $stmt->bindValue(':valor_padrao', max(0.0, round((float)$data['valor_padrao'], 2)));
        $stmt->bindValue(':custo_operacional', max(0.0, round((float)($data['custo_operacional'] ?? 0), 2)));
        $stmt->bindValue(':aliquota_iss', max(0.0, min(5.0, round((float)($data['aliquota_iss'] ?? LaborPricingService::ISS_NOVA_LIMA_PADRAO), 2))));
        $stmt->bindValue(':aliquota_federal', max(0.0, min(35.0, round((float)($data['aliquota_federal'] ?? LaborPricingService::FEDERAL_SERVICO_PADRAO), 2))));
        $stmt->bindValue(':codigo_servico_lc116', $data['codigo_servico_lc116'] ?: '14.01');
        $stmt->bindValue(':ativo', isset($data['ativo']) ? (int)$data['ativo'] : 1, PDO::PARAM_INT);
        $stmt->execute();

        return ($id !== null && $id > 0) ? $id : (int)$this->db->lastInsertId();
    }

    public function toggleLaborCatalogItem(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE os_mao_obra_catalogo SET ativo = CASE WHEN ativo = 1 THEN 0 ELSE 1 END WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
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
                   t.nome AS tecnico_nome,
                   a.nome_equipamento AS asset_nome, a.tag_patrimonio AS asset_tag
            FROM os_ordens o
            JOIN users c ON c.id = o.cliente_id
            LEFT JOIN users t ON t.id = o.tecnico_id
            LEFT JOIN assets a ON a.id = o.asset_id
            WHERE o.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAssetsByClient(int $clienteId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, nome_equipamento, tag_patrimonio, categoria, marca, modelo, numero_serie
            FROM assets
            WHERE cliente_id = :cid
            ORDER BY nome_equipamento ASC
        ");
        $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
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
                codigo_os, cliente_id, tecnico_id, asset_id, tipo_equipamento, marca, modelo,
                numero_serie, acessorios_deixados, descricao_servico, defeito_relatado,
                checklist_entrada, laudo_inicial, solucao_aplicada, usou_pecas, pecas_trocadas,
                valor_pecas, valor_mao_obra, valor_total,
                status, token_aprovacao
            ) VALUES (
                :codigo_os, :cliente_id, :tecnico_id, :asset_id, :tipo_equipamento, :marca, :modelo,
                :numero_serie, :acessorios_deixados, :descricao_servico, :defeito_relatado,
                :checklist_entrada, :laudo_inicial, :solucao_aplicada, :usou_pecas, :pecas_trocadas,
                :valor_pecas, :valor_mao_obra, :valor_total,
                :status, :token_aprovacao
            )
        ");
        $valorPecas = round((float)($data['valor_pecas'] ?? 0), 2);
        $valorMaoObra = round((float)($data['valor_mao_obra'] ?? 0), 2);
        $valorTotal = round($valorPecas + $valorMaoObra, 2);

        $stmt->bindValue(':codigo_os', $data['codigo_os']);
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tecnico_id', !empty($data['tecnico_id']) ? (int)$data['tecnico_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':asset_id', !empty($data['asset_id']) ? (int)$data['asset_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':tipo_equipamento', $data['tipo_equipamento']);
        $stmt->bindValue(':marca', $data['marca']);
        $stmt->bindValue(':modelo', $data['modelo']);
        $stmt->bindValue(':numero_serie', ($data['numero_serie'] ?? '') !== '' ? $data['numero_serie'] : null);
        $stmt->bindValue(':acessorios_deixados', ($data['acessorios_deixados'] ?? '') !== '' ? $data['acessorios_deixados'] : null);
        $stmt->bindValue(':descricao_servico', ($data['descricao_servico'] ?? '') !== '' ? $data['descricao_servico'] : null);
        $stmt->bindValue(':defeito_relatado', $data['defeito_relatado']);
        $stmt->bindValue(':checklist_entrada', $data['checklist_entrada']);
        $stmt->bindValue(':laudo_inicial', ($data['laudo_inicial'] ?? '') !== '' ? $data['laudo_inicial'] : null);
        $stmt->bindValue(':solucao_aplicada', ($data['solucao_aplicada'] ?? '') !== '' ? $data['solucao_aplicada'] : null);
        $stmt->bindValue(':usou_pecas', !empty($data['usou_pecas']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':pecas_trocadas', ($data['pecas_trocadas'] ?? '') !== '' ? $data['pecas_trocadas'] : null);
        $stmt->bindValue(':valor_pecas', $valorPecas);
        $stmt->bindValue(':valor_mao_obra', $valorMaoObra);
        $stmt->bindValue(':valor_total', $valorTotal);
        $stmt->bindValue(':status', !empty($data['status']) ? $data['status'] : 'aguardando_analise');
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
                descricao_servico = :descricao_servico,
                defeito_relatado = :defeito_relatado,
                laudo_inicial = :laudo_inicial,
                diagnostico_final = :diagnostico_final,
                solucao_aplicada = :solucao_aplicada,
                usou_pecas = :usou_pecas,
                pecas_trocadas = :pecas_trocadas,
                garantia_dias = :garantia_dias,
                orcamento_status = :orcamento_status"
            . ($isFinished ? ", finalizado_em = COALESCE(finalizado_em, NOW())" : "")
            . " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tecnico_id', !empty($data['tecnico_id']) ? (int)$data['tecnico_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':descricao_servico', ($data['descricao_servico'] ?? '') !== '' ? $data['descricao_servico'] : null);
        $stmt->bindValue(':defeito_relatado', $data['defeito_relatado']);
        $stmt->bindValue(':laudo_inicial', ($data['laudo_inicial'] ?? '') !== '' ? $data['laudo_inicial'] : null);
        $stmt->bindValue(':diagnostico_final', ($data['diagnostico_final'] ?? '') !== '' ? $data['diagnostico_final'] : null);
        $stmt->bindValue(':solucao_aplicada', ($data['solucao_aplicada'] ?? '') !== '' ? $data['solucao_aplicada'] : null);
        $stmt->bindValue(':usou_pecas', !empty($data['usou_pecas']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':pecas_trocadas', ($data['pecas_trocadas'] ?? '') !== '' ? $data['pecas_trocadas'] : null);
        $stmt->bindValue(':garantia_dias', max(0, (int)$data['garantia_dias']), PDO::PARAM_INT);
        $stmt->bindValue(':orcamento_status', $data['orcamento_status']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Compatibilidade retroativa: atualiza o item principal de mão de obra apenas se houver <= 1 item.
     */
    public function syncDirectLaborItem(int $ordemId, float $valorMaoObra, string $descricao = 'Mão de Obra — Manutenção Técnica'): void
    {
        $valorMaoObra = max(0.0, round($valorMaoObra, 2));
        $stmt = $this->db->prepare("SELECT * FROM os_orcamento_itens WHERE ordem_id = :ordem_id AND tipo = 'mao_obra' ORDER BY id ASC");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        if ($valorMaoObra <= 0) {
            if (count($rows) === 1) {
                $del = $this->db->prepare("DELETE FROM os_orcamento_itens WHERE id = :id");
                $del->bindValue(':id', (int)$rows[0]['id'], PDO::PARAM_INT);
                $del->execute();
            }
            return;
        }

        if (empty($rows)) {
            $this->addBudgetItem($ordemId, 'mao_obra', $descricao, 1, $valorMaoObra);
        } elseif (count($rows) === 1) {
            $aliqImp = (float)($rows[0]['aliquota_imposto'] ?? (LaborPricingService::ISS_NOVA_LIMA_PADRAO + LaborPricingService::FEDERAL_SERVICO_PADRAO));
            $valImp = round($valorMaoObra * ($aliqImp / 100), 2);
            $upd = $this->db->prepare("
                UPDATE os_orcamento_itens
                SET quantidade = 1, valor_unitario = :v, subtotal = :s, valor_imposto = :vi
                WHERE id = :id
            ");
            $upd->bindValue(':v', $valorMaoObra);
            $upd->bindValue(':s', $valorMaoObra);
            $upd->bindValue(':vi', $valImp);
            $upd->bindValue(':id', (int)$rows[0]['id'], PDO::PARAM_INT);
            $upd->execute();
        }
    }

    public function addBudgetItem(
        int $ordemId,
        string $tipo,
        string $descricao,
        int $quantidade,
        float $valorUnitario,
        array $meta = []
    ): int {
        $quantidade = max(1, $quantidade);
        $valorUnitario = max(0.0, round($valorUnitario, 2));
        $subtotal = round($quantidade * $valorUnitario, 2);

        $servicoCatalogoId = !empty($meta['servico_catalogo_id']) ? (int)$meta['servico_catalogo_id'] : null;
        $catalogoItemId = !empty($meta['catalogo_item_id']) ? (int)$meta['catalogo_item_id'] : null;
        $custoUnitario = max(0.0, round((float)($meta['custo_unitario'] ?? 0), 2));
        $ncm = !empty($meta['ncm']) ? substr(trim((string)$meta['ncm']), 0, 10) : null;
        $cfop = !empty($meta['cfop']) ? substr(trim((string)$meta['cfop']), 0, 6) : null;
        $eanGtin = !empty($meta['ean_gtin']) ? substr(trim((string)$meta['ean_gtin']), 0, 20) : null;

        if ($tipo === 'mao_obra') {
            $aliqIss = isset($meta['aliquota_iss'])
                ? max(0.0, min(5.0, round((float)$meta['aliquota_iss'], 2)))
                : LaborPricingService::ISS_NOVA_LIMA_PADRAO;
            $aliqFed = isset($meta['aliquota_federal'])
                ? max(0.0, min(35.0, round((float)$meta['aliquota_federal'], 2)))
                : LaborPricingService::FEDERAL_SERVICO_PADRAO;
            $aliqImp = round($aliqIss + $aliqFed, 2);
            $codigoLc116 = trim((string)($meta['codigo_servico_lc116'] ?? '14.01')) ?: '14.01';
        } else {
            $aliqIss = 0.00;
            $aliqImp = isset($meta['aliquota_imposto'])
                ? max(0.0, min(40.0, round((float)$meta['aliquota_imposto'], 2)))
                : LaborPricingService::TRIBUTO_PECA_PADRAO;
            $aliqFed = $aliqImp;
            $codigoLc116 = null;
        }

        $valorImposto = round($subtotal * ($aliqImp / 100), 2);

        $stmt = $this->db->prepare("
            INSERT INTO os_orcamento_itens (
                ordem_id, servico_catalogo_id, catalogo_item_id, tipo, descricao, quantidade, valor_unitario,
                custo_unitario, aliquota_iss, aliquota_federal, aliquota_imposto, valor_imposto,
                codigo_servico_lc116, ncm, cfop, ean_gtin, subtotal
            ) VALUES (
                :ordem_id, :servico_catalogo_id, :catalogo_item_id, :tipo, :descricao, :quantidade, :valor_unitario,
                :custo_unitario, :aliquota_iss, :aliquota_federal, :aliquota_imposto, :valor_imposto,
                :codigo_servico_lc116, :ncm, :cfop, :ean_gtin, :subtotal
            )
        ");
        $stmt->bindValue(':ordem_id', $ordemId, PDO::PARAM_INT);
        $stmt->bindValue(':servico_catalogo_id', $servicoCatalogoId, $servicoCatalogoId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':catalogo_item_id', $catalogoItemId, $catalogoItemId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
        $stmt->bindValue(':valor_unitario', $valorUnitario);
        $stmt->bindValue(':custo_unitario', $custoUnitario);
        $stmt->bindValue(':aliquota_iss', $aliqIss);
        $stmt->bindValue(':aliquota_federal', $aliqFed);
        $stmt->bindValue(':aliquota_imposto', $aliqImp);
        $stmt->bindValue(':valor_imposto', $valorImposto);
        $stmt->bindValue(':codigo_servico_lc116', $codigoLc116);
        $stmt->bindValue(':ncm', $ncm);
        $stmt->bindValue(':cfop', $cfop);
        $stmt->bindValue(':ean_gtin', $eanGtin);
        $stmt->bindValue(':subtotal', $subtotal);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function findBudgetItemById(int $itemId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM os_orcamento_itens WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $itemId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateBudgetItem(int $itemId, array $data): ?int
    {
        $current = $this->findBudgetItemById($itemId);
        if (!$current) {
            return null;
        }

        $tipo = (string)$current['tipo'];
        $descricao = trim((string)($data['descricao'] ?? $current['descricao']));
        if ($descricao === '') {
            $descricao = (string)$current['descricao'];
        }
        $quantidade = max(1, (int)($data['quantidade'] ?? $current['quantidade']));
        $valorUnitario = max(0.0, round((float)($data['valor_unitario'] ?? $current['valor_unitario']), 2));
        $subtotal = round($quantidade * $valorUnitario, 2);
        $custoUnitario = array_key_exists('custo_unitario', $data)
            ? max(0.0, round((float)$data['custo_unitario'], 2))
            : (float)($current['custo_unitario'] ?? 0);

        if ($tipo === 'mao_obra') {
            $aliqIss = array_key_exists('aliquota_iss', $data)
                ? max(0.0, min(5.0, round((float)$data['aliquota_iss'], 2)))
                : (float)($current['aliquota_iss'] ?? LaborPricingService::ISS_NOVA_LIMA_PADRAO);
            $aliqFed = array_key_exists('aliquota_federal', $data)
                ? max(0.0, min(35.0, round((float)$data['aliquota_federal'], 2)))
                : (float)($current['aliquota_federal'] ?? LaborPricingService::FEDERAL_SERVICO_PADRAO);
            $aliqImp = round($aliqIss + $aliqFed, 2);
            $codigoLc = trim((string)($data['codigo_servico_lc116'] ?? ($current['codigo_servico_lc116'] ?? '14.01'))) ?: '14.01';
        } else {
            $aliqIss = 0.00;
            $aliqImp = array_key_exists('aliquota_imposto', $data)
                ? max(0.0, min(40.0, round((float)$data['aliquota_imposto'], 2)))
                : (float)($current['aliquota_imposto'] ?? LaborPricingService::TRIBUTO_PECA_PADRAO);
            $aliqFed = $aliqImp;
            $codigoLc = null;
        }

        $valorImposto = round($subtotal * ($aliqImp / 100), 2);

        $stmt = $this->db->prepare("
            UPDATE os_orcamento_itens SET
                descricao = :descricao,
                quantidade = :quantidade,
                valor_unitario = :valor_unitario,
                custo_unitario = :custo_unitario,
                aliquota_iss = :aliquota_iss,
                aliquota_federal = :aliquota_federal,
                aliquota_imposto = :aliquota_imposto,
                valor_imposto = :valor_imposto,
                codigo_servico_lc116 = :codigo_servico_lc116,
                subtotal = :subtotal
            WHERE id = :id
        ");
        $stmt->bindValue(':descricao', $descricao);
        $stmt->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
        $stmt->bindValue(':valor_unitario', $valorUnitario);
        $stmt->bindValue(':custo_unitario', $custoUnitario);
        $stmt->bindValue(':aliquota_iss', $aliqIss);
        $stmt->bindValue(':aliquota_federal', $aliqFed);
        $stmt->bindValue(':aliquota_imposto', $aliqImp);
        $stmt->bindValue(':valor_imposto', $valorImposto);
        $stmt->bindValue(':codigo_servico_lc116', $codigoLc);
        $stmt->bindValue(':subtotal', $subtotal);
        $stmt->bindValue(':id', $itemId, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$current['ordem_id'];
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
        $itens = $this->getBudgetItems($ordemId);
        $pricing = new LaborPricingService();
        $resumo = $pricing->calcularResumoFinanceiroOs($itens);

        $qtdPecas = 0;
        foreach ($itens as $it) {
            if (($it['tipo'] ?? '') === 'peca') {
                $qtdPecas++;
            }
        }

        $upd = $this->db->prepare("
            UPDATE os_ordens
            SET valor_pecas = :pecas,
                valor_mao_obra = :mao_obra,
                valor_total = :total,
                valor_impostos = :impostos,
                valor_custo_total = :custo_total,
                lucro_liquido = :lucro_liquido,
                usou_pecas = CASE WHEN :qtd_pecas > 0 THEN 1 ELSE usou_pecas END
            WHERE id = :id
        ");
        $upd->bindValue(':pecas', $resumo['total_pecas']);
        $upd->bindValue(':mao_obra', $resumo['total_mao_obra']);
        $upd->bindValue(':total', $resumo['total_bruto']);
        $upd->bindValue(':impostos', $resumo['imposto_total']);
        $upd->bindValue(':custo_total', $resumo['custo_total']);
        $upd->bindValue(':lucro_liquido', $resumo['lucro_liquido']);
        $upd->bindValue(':qtd_pecas', $qtdPecas, PDO::PARAM_INT);
        $upd->bindValue(':id', $ordemId, PDO::PARAM_INT);
        $upd->execute();
    }

    public function getBudgetItems(int $ordemId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM os_orcamento_itens
            WHERE ordem_id = :ordem_id
            ORDER BY FIELD(tipo, 'mao_obra', 'peca'), id ASC
        ");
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
        return $this->db->query("SELECT id, nome, perfil FROM users WHERE perfil IN ('admin', 'engenheiro', 'tecnico') ORDER BY nome ASC")->fetchAll();
    }
}
