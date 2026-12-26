<?php
declare(strict_types=1);

namespace Modules\Vendas\Repositories;

use Config\Database;
use Modules\Vendas\Services\HardwareCatalogService;
use PDO;

/**
 * Repositório PDO do Catálogo Unificado de Hardware (Desktop & Notebook), Produtos e Serviços com Ficha Fiscal NF-e.
 */
final class CatalogoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Popula o catálogo padrão de 32 hardwares (Desktop & Notebook) com preços de mercado e dados NF-e
     * apenas se ainda não houver itens de hardware cadastrados (100% aditivo, nunca sobrescreve itens existentes).
     */
    public function ensureDefaultHardwareCatalogSeeded(): void
    {
        try {
            $count = (int)$this->db->query("SELECT COUNT(*) FROM catalogo_itens WHERE plataforma IN ('DESKTOP', 'NOTEBOOK', 'AMBOS')")->fetchColumn();
            if ($count > 0) {
                return;
            }
            foreach (HardwareCatalogService::defaultHardwareCatalog() as $hw) {
                $this->create($hw);
            }
        } catch (\Throwable $e) {
            error_log('[CatalogoRepository::ensureDefaultHardwareCatalogSeeded] ' . $e->getMessage());
        }
    }

    public function listAll(?string $tipo = null, bool $onlyActive = true, ?string $plataforma = null, string $busca = ''): array
    {
        $this->ensureDefaultHardwareCatalogSeeded();

        $sql = 'SELECT * FROM catalogo_itens WHERE 1=1';
        $params = [];
        if ($onlyActive) {
            $sql .= ' AND ativo = 1';
        }
        if ($tipo !== null && in_array($tipo, ['produto', 'servico'], true)) {
            $sql .= ' AND tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        if ($plataforma !== null && $plataforma !== '') {
            $platUpper = strtoupper(trim($plataforma));
            if ($platUpper === 'HARDWARE') {
                $sql .= " AND plataforma IN ('DESKTOP', 'NOTEBOOK', 'AMBOS')";
            } elseif (in_array($platUpper, ['DESKTOP', 'NOTEBOOK', 'AMBOS', 'GERAL'], true)) {
                $sql .= ' AND plataforma = :plat';
                $params[':plat'] = $platUpper;
            }
        }
        if (trim($busca) !== '') {
            $sql .= ' AND (nome LIKE :q1 OR marca LIKE :q2 OR modelo LIKE :q3 OR categoria LIKE :q4 OR codigo_sku LIKE :q5 OR ncm LIKE :q6 OR descricao_tecnica LIKE :q7)';
            $like = '%' . trim($busca) . '%';
            for ($i = 1; $i <= 7; $i++) {
                $params[':q' . $i] = $like;
            }
        }
        $sql .= " ORDER BY FIELD(plataforma, 'NOTEBOOK', 'DESKTOP', 'AMBOS', 'GERAL'), categoria ASC, nome ASC";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Retorna hardwares/peças ativos para vínculo direto nas Ordens de Serviço (Assistência Técnica),
     * priorizando a plataforma do equipamento da OS (notebook ou desktop) + itens compatíveis com ambos.
     */
    public function listHardwareForOs(?string $tipoEquipamento = null): array
    {
        $this->ensureDefaultHardwareCatalogSeeded();
        $prefer = $tipoEquipamento === 'desktop' ? 'DESKTOP' : ($tipoEquipamento === 'notebook' ? 'NOTEBOOK' : '');
        $orderExpr = $prefer === 'DESKTOP'
            ? "FIELD(plataforma, 'DESKTOP', 'AMBOS', 'NOTEBOOK', 'GERAL')"
            : "FIELD(plataforma, 'NOTEBOOK', 'AMBOS', 'DESKTOP', 'GERAL')";

        $stmt = $this->db->query("
            SELECT * FROM catalogo_itens
            WHERE ativo = 1 AND tipo = 'produto'
            ORDER BY {$orderExpr}, categoria ASC, nome ASC
        ");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM catalogo_itens WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO catalogo_itens (
                tipo, plataforma, codigo_sku, ean_gtin, ncm, cest, cfop_interno, cfop_interestadual,
                origem_mercadoria, csosn_cst, aliquota_icms, aliquota_pis, aliquota_cofins, aliquota_ipi,
                aliquota_tributo_aprox, nome, marca, modelo, categoria, descricao_tecnica,
                preco_padrao, preco_custo, unidade, controla_estoque, estoque_atual,
                garantia_meses, fornecedor_ref,
                ml_preco_min, ml_preco_medio, ml_preco_max, ml_url_referencia, ml_consultado_em, margem_lucro_padrao,
                ativo
            ) VALUES (
                :tipo, :plataforma, :sku, :ean_gtin, :ncm, :cest, :cfop_interno, :cfop_interestadual,
                :origem_mercadoria, :csosn_cst, :aliquota_icms, :aliquota_pis, :aliquota_cofins, :aliquota_ipi,
                :aliquota_tributo_aprox, :nome, :marca, :modelo, :categoria, :descricao,
                :preco, :preco_custo, :unidade, :controla_estoque, :estoque_atual,
                :garantia_meses, :fornecedor_ref,
                :ml_preco_min, :ml_preco_medio, :ml_preco_max, :ml_url_referencia, :ml_consultado_em, :margem_lucro_padrao,
                1
            )
        ");
        $this->bindCatalogoValues($stmt, $data);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE catalogo_itens SET
                tipo = :tipo,
                plataforma = :plataforma,
                codigo_sku = :sku,
                ean_gtin = :ean_gtin,
                ncm = :ncm,
                cest = :cest,
                cfop_interno = :cfop_interno,
                cfop_interestadual = :cfop_interestadual,
                origem_mercadoria = :origem_mercadoria,
                csosn_cst = :csosn_cst,
                aliquota_icms = :aliquota_icms,
                aliquota_pis = :aliquota_pis,
                aliquota_cofins = :aliquota_cofins,
                aliquota_ipi = :aliquota_ipi,
                aliquota_tributo_aprox = :aliquota_tributo_aprox,
                nome = :nome,
                marca = :marca,
                modelo = :modelo,
                categoria = :categoria,
                descricao_tecnica = :descricao,
                preco_padrao = :preco,
                preco_custo = :preco_custo,
                unidade = :unidade,
                controla_estoque = :controla_estoque,
                estoque_atual = :estoque_atual,
                garantia_meses = :garantia_meses,
                fornecedor_ref = :fornecedor_ref,
                ml_preco_min = :ml_preco_min,
                ml_preco_medio = :ml_preco_medio,
                ml_preco_max = :ml_preco_max,
                ml_url_referencia = :ml_url_referencia,
                ml_consultado_em = :ml_consultado_em,
                margem_lucro_padrao = :margem_lucro_padrao,
                ativo = :ativo
            WHERE id = :id
        ");
        $this->bindCatalogoValues($stmt, $data);
        $stmt->bindValue(':ativo', !isset($data['ativo']) || !empty($data['ativo']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    private function bindCatalogoValues(\PDOStatement $stmt, array $data): void
    {
        $tipo = ($data['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto';
        $platRaw = strtoupper(trim((string)($data['plataforma'] ?? 'GERAL')));
        $plataforma = in_array($platRaw, ['DESKTOP', 'NOTEBOOK', 'AMBOS', 'GERAL'], true) ? $platRaw : 'GERAL';
        $ean = trim((string)($data['ean_gtin'] ?? ''));
        if ($ean === '') {
            $ean = 'SEM GTIN';
        }
        $ncm = preg_replace('/[^0-9.]/', '', (string)($data['ncm'] ?? ''));
        $cest = preg_replace('/[^0-9.]/', '', (string)($data['cest'] ?? ''));
        $cfopInt = preg_replace('/[^0-9]/', '', (string)($data['cfop_interno'] ?? '5102')) ?: '5102';
        $cfopExt = preg_replace('/[^0-9]/', '', (string)($data['cfop_interestadual'] ?? '6102')) ?: '6102';
        $origem = max(0, min(8, (int)($data['origem_mercadoria'] ?? 0)));
        $csosn = preg_replace('/[^0-9]/', '', (string)($data['csosn_cst'] ?? '102')) ?: '102';

        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':plataforma', $plataforma);
        $stmt->bindValue(':sku', ($data['codigo_sku'] ?? '') !== '' ? substr(trim((string)$data['codigo_sku']), 0, 60) : null);
        $stmt->bindValue(':ean_gtin', substr($ean, 0, 20));
        $stmt->bindValue(':ncm', $ncm !== '' ? substr($ncm, 0, 10) : null);
        $stmt->bindValue(':cest', $cest !== '' ? substr($cest, 0, 10) : null);
        $stmt->bindValue(':cfop_interno', substr($cfopInt, 0, 6));
        $stmt->bindValue(':cfop_interestadual', substr($cfopExt, 0, 6));
        $stmt->bindValue(':origem_mercadoria', $origem, PDO::PARAM_INT);
        $stmt->bindValue(':csosn_cst', substr($csosn, 0, 4));
        $stmt->bindValue(':aliquota_icms', number_format(max(0.0, min(35.0, (float)($data['aliquota_icms'] ?? 18.00))), 2, '.', ''));
        $stmt->bindValue(':aliquota_pis', number_format(max(0.0, min(15.0, (float)($data['aliquota_pis'] ?? 0.65))), 2, '.', ''));
        $stmt->bindValue(':aliquota_cofins', number_format(max(0.0, min(20.0, (float)($data['aliquota_cofins'] ?? 3.00))), 2, '.', ''));
        $stmt->bindValue(':aliquota_ipi', number_format(max(0.0, min(50.0, (float)($data['aliquota_ipi'] ?? 0.00))), 2, '.', ''));
        $stmt->bindValue(':aliquota_tributo_aprox', number_format(max(0.0, min(50.0, (float)($data['aliquota_tributo_aprox'] ?? 4.00))), 2, '.', ''));
        $stmt->bindValue(':nome', substr(trim((string)$data['nome']), 0, 180));
        $stmt->bindValue(':marca', ($data['marca'] ?? '') !== '' ? substr(trim((string)$data['marca']), 0, 80) : null);
        $stmt->bindValue(':modelo', ($data['modelo'] ?? '') !== '' ? substr(trim((string)$data['modelo']), 0, 120) : null);
        $stmt->bindValue(':categoria', ($data['categoria'] ?? '') !== '' ? substr(trim((string)$data['categoria']), 0, 100) : 'Geral');
        $stmt->bindValue(':descricao', ($data['descricao_tecnica'] ?? '') !== '' ? trim((string)$data['descricao_tecnica']) : null);
        $stmt->bindValue(':preco', number_format(max(0.0, (float)($data['preco_padrao'] ?? 0)), 2, '.', ''));
        $stmt->bindValue(':preco_custo', number_format(max(0.0, (float)($data['preco_custo'] ?? 0)), 2, '.', ''));
        $stmt->bindValue(':unidade', ($data['unidade'] ?? '') !== '' ? strtoupper(substr(trim((string)$data['unidade']), 0, 20)) : 'UN');
        $stmt->bindValue(':controla_estoque', !empty($data['controla_estoque']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':estoque_atual', max(0, (int)($data['estoque_atual'] ?? 0)), PDO::PARAM_INT);
        $stmt->bindValue(':garantia_meses', max(0, (int)($data['garantia_meses'] ?? 12)), PDO::PARAM_INT);
        $stmt->bindValue(':fornecedor_ref', ($data['fornecedor_ref'] ?? '') !== '' ? substr(trim((string)$data['fornecedor_ref']), 0, 120) : null);

        $mlMin = isset($data['ml_preco_min']) && $data['ml_preco_min'] !== '' && $data['ml_preco_min'] !== null ? number_format(max(0.0, (float)$data['ml_preco_min']), 2, '.', '') : null;
        $mlMed = isset($data['ml_preco_medio']) && $data['ml_preco_medio'] !== '' && $data['ml_preco_medio'] !== null ? number_format(max(0.0, (float)$data['ml_preco_medio']), 2, '.', '') : null;
        $mlMax = isset($data['ml_preco_max']) && $data['ml_preco_max'] !== '' && $data['ml_preco_max'] !== null ? number_format(max(0.0, (float)$data['ml_preco_max']), 2, '.', '') : null;
        $mlUrl = trim((string)($data['ml_url_referencia'] ?? ''));
        $mlDt = trim((string)($data['ml_consultado_em'] ?? ''));
        $margemPadrao = isset($data['margem_lucro_padrao']) && $data['margem_lucro_padrao'] !== '' ? max(0.0, min(500.0, (float)$data['margem_lucro_padrao'])) : 30.00;

        $stmt->bindValue(':ml_preco_min', $mlMin);
        $stmt->bindValue(':ml_preco_medio', $mlMed);
        $stmt->bindValue(':ml_preco_max', $mlMax);
        $stmt->bindValue(':ml_url_referencia', $mlUrl !== '' ? substr($mlUrl, 0, 500) : null);
        $stmt->bindValue(':ml_consultado_em', $mlDt !== '' ? $mlDt : null);
        $stmt->bindValue(':margem_lucro_padrao', number_format($margemPadrao, 2, '.', ''));
    }

    public function toggleActive(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE catalogo_itens SET ativo = IF(ativo = 1, 0, 1) WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM catalogo_itens WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function decrementStock(int $itemId, float $qty): void
    {
        $stmt = $this->db->prepare('UPDATE catalogo_itens SET estoque_atual = GREATEST(0, estoque_atual - :q) WHERE id = :id AND controla_estoque = 1');
        $stmt->bindValue(':q', (int)ceil($qty), PDO::PARAM_INT);
        $stmt->bindValue(':id', $itemId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
