<?php
declare(strict_types=1);

namespace Modules\Vendas\Repositories;

use Config\Database;
use PDO;

/**
 * Repositório PDO do Módulo de Vendas (vendas + venda_itens).
 */
final class VendasRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function listAll(?string $status = null): array
    {
        $sql = "
            SELECT v.*, u.nome AS cliente_nome, u.cpf_cnpj AS cliente_documento, u.telefone AS cliente_telefone, u.email AS cliente_email,
                   vend.nome AS vendedor_nome
            FROM vendas v
            JOIN users u ON u.id = v.cliente_id
            LEFT JOIN users vend ON vend.id = v.vendedor_id
        ";
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE v.status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY v.created_at DESC, v.id DESC';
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
            SELECT v.*, u.nome AS cliente_nome, vend.nome AS vendedor_nome
            FROM vendas v
            JOIN users u ON u.id = v.cliente_id
            LEFT JOIN users vend ON vend.id = v.vendedor_id
            WHERE v.cliente_id = :cid
            ORDER BY v.created_at DESC, v.id DESC
        ");
        $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT v.*, u.nome AS cliente_nome, u.nome_fantasia AS cliente_fantasia, u.cpf_cnpj AS cliente_documento,
                   u.email AS cliente_email, u.email_financeiro AS cliente_email_financeiro, u.telefone AS cliente_telefone,
                   u.logradouro, u.numero, u.complemento, u.bairro, u.cidade, u.estado, u.cep,
                   vend.nome AS vendedor_nome
            FROM vendas v
            JOIN users u ON u.id = v.cliente_id
            LEFT JOIN users vend ON vend.id = v.vendedor_id
            WHERE v.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    public function getItens(int $vendaId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM venda_itens WHERE venda_id = :vid ORDER BY id ASC');
        $stmt->bindValue(':vid', $vendaId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listClientesAtivos(): array
    {
        return $this->db->query("
            SELECT id, nome, cpf_cnpj, email, telefone
            FROM users
            WHERE perfil = 'cliente' AND deleted_at IS NULL AND ativo = 1 AND (parent_client_id IS NULL OR parent_client_id = 0)
            ORDER BY nome ASC
        ")->fetchAll();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM vendas WHERE id = :id AND status NOT IN ('paga', 'entregue')");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
