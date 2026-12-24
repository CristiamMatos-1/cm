<?php
declare(strict_types=1);

namespace Modules\Vendas\Repositories;

use Config\Database;
use PDO;

/**
 * Repositório PDO do Catálogo Incrementável de Produtos e Serviços.
 */
final class CatalogoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function listAll(?string $tipo = null, bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM catalogo_itens WHERE 1=1';
        $params = [];
        if ($onlyActive) {
            $sql .= ' AND ativo = 1';
        }
        if ($tipo !== null && in_array($tipo, ['produto', 'servico'], true)) {
            $sql .= ' AND tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        $sql .= ' ORDER BY tipo ASC, categoria ASC, nome ASC';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM catalogo_itens WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO catalogo_itens (tipo, codigo_sku, nome, categoria, descricao_tecnica, preco_padrao, unidade, controla_estoque, estoque_atual, ativo)
            VALUES (:tipo, :sku, :nome, :categoria, :descricao, :preco, :unidade, :controla_estoque, :estoque_atual, 1)
        ");
        $tipo = ($data['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto';
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':sku', ($data['codigo_sku'] ?? '') !== '' ? $data['codigo_sku'] : null);
        $stmt->bindValue(':nome', trim((string)$data['nome']));
        $stmt->bindValue(':categoria', ($data['categoria'] ?? '') !== '' ? trim((string)$data['categoria']) : 'Geral');
        $stmt->bindValue(':descricao', ($data['descricao_tecnica'] ?? '') !== '' ? trim((string)$data['descricao_tecnica']) : null);
        $stmt->bindValue(':preco', number_format((float)$data['preco_padrao'], 2, '.', ''));
        $stmt->bindValue(':unidade', ($data['unidade'] ?? '') !== '' ? strtoupper(substr(trim((string)$data['unidade']), 0, 20)) : 'UN');
        $stmt->bindValue(':controla_estoque', !empty($data['controla_estoque']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':estoque_atual', (int)($data['estoque_atual'] ?? 0), PDO::PARAM_INT);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE catalogo_itens SET
                tipo = :tipo,
                codigo_sku = :sku,
                nome = :nome,
                categoria = :categoria,
                descricao_tecnica = :descricao,
                preco_padrao = :preco,
                unidade = :unidade,
                controla_estoque = :controla_estoque,
                estoque_atual = :estoque_atual,
                ativo = :ativo
            WHERE id = :id
        ");
        $tipo = ($data['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto';
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':sku', ($data['codigo_sku'] ?? '') !== '' ? $data['codigo_sku'] : null);
        $stmt->bindValue(':nome', trim((string)$data['nome']));
        $stmt->bindValue(':categoria', ($data['categoria'] ?? '') !== '' ? trim((string)$data['categoria']) : 'Geral');
        $stmt->bindValue(':descricao', ($data['descricao_tecnica'] ?? '') !== '' ? trim((string)$data['descricao_tecnica']) : null);
        $stmt->bindValue(':preco', number_format((float)$data['preco_padrao'], 2, '.', ''));
        $stmt->bindValue(':unidade', ($data['unidade'] ?? '') !== '' ? strtoupper(substr(trim((string)$data['unidade']), 0, 20)) : 'UN');
        $stmt->bindValue(':controla_estoque', !empty($data['controla_estoque']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':estoque_atual', (int)($data['estoque_atual'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':ativo', !isset($data['ativo']) || !empty($data['ativo']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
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
