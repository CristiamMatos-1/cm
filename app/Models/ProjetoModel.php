<?php
namespace app\Models;

class ProjetoModel extends Model {

    public function getAllProjetos() {
        $stmt = $this->db->query("
            SELECT p.*, c.nome as cliente_nome, e.nome as engenheiro_nome 
            FROM projetos_software p
            JOIN users c ON p.cliente_id = c.id
            LEFT JOIN users e ON p.engenheiro_id = e.id
            WHERE p.deleted_at IS NULL
            ORDER BY p.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    public function getProjetosByCliente($cliente_id) {
        $stmt = $this->db->prepare("
            SELECT p.*, e.nome as engenheiro_nome 
            FROM projetos_software p
            LEFT JOIN users e ON p.engenheiro_id = e.id
            WHERE p.cliente_id = :cliente_id AND p.deleted_at IS NULL
            ORDER BY p.created_at DESC
        ");
        $stmt->bindParam(':cliente_id', $cliente_id);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getProjetoById($id) {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome as cliente_nome, e.nome as engenheiro_nome 
            FROM projetos_software p
            JOIN users c ON p.cliente_id = c.id
            LEFT JOIN users e ON p.engenheiro_id = e.id
            WHERE p.id = :id AND p.deleted_at IS NULL
        ");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function criarProjeto($data) {
        $stmt = $this->db->prepare("
            INSERT INTO projetos_software 
            (cliente_id, engenheiro_id, nome_projeto, descricao, requisitos_partes_interessadas, requisitos_sistema, criterios_aceite, documentacao, link_repositorio, link_producao, status, data_inicio, data_previsao_fim) 
            VALUES 
            (:cliente_id, :engenheiro_id, :nome_projeto, :descricao, :req_partes, :req_sistema, :criterios_aceite, :documentacao, :link_repositorio, :link_producao, :status, :data_inicio, :data_previsao_fim)
        ");

        $stmt->bindValue(':cliente_id', $data['cliente_id']);
        $stmt->bindValue(':engenheiro_id', $data['engenheiro_id']);
        $stmt->bindValue(':nome_projeto', $data['nome_projeto']);
        $stmt->bindValue(':descricao', $data['descricao']);
        $stmt->bindValue(':req_partes', ($data['requisitos_partes_interessadas'] ?? '') !== '' ? $data['requisitos_partes_interessadas'] : null);
        $stmt->bindValue(':req_sistema', ($data['requisitos_sistema'] ?? '') !== '' ? $data['requisitos_sistema'] : null);
        $stmt->bindValue(':criterios_aceite', ($data['criterios_aceite'] ?? '') !== '' ? $data['criterios_aceite'] : null);
        $stmt->bindValue(':documentacao', $data['documentacao']);
        $stmt->bindValue(':link_repositorio', $data['link_repositorio']);
        $stmt->bindValue(':link_producao', $data['link_producao']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':data_inicio', $data['data_inicio']);
        $stmt->bindValue(':data_previsao_fim', $data['data_previsao_fim']);

        return $stmt->execute();
    }

    public function atualizarProjeto($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE projetos_software SET 
                engenheiro_id = :engenheiro_id,
                nome_projeto = :nome_projeto,
                descricao = :descricao,
                requisitos_partes_interessadas = :req_partes,
                requisitos_sistema = :req_sistema,
                criterios_aceite = :criterios_aceite,
                documentacao = :documentacao,
                link_repositorio = :link_repositorio,
                link_producao = :link_producao,
                status = :status,
                data_inicio = :data_inicio,
                data_previsao_fim = :data_previsao_fim
            WHERE id = :id
        ");

        $stmt->bindValue(':engenheiro_id', $data['engenheiro_id']);
        $stmt->bindValue(':nome_projeto', $data['nome_projeto']);
        $stmt->bindValue(':descricao', $data['descricao']);
        $stmt->bindValue(':req_partes', ($data['requisitos_partes_interessadas'] ?? '') !== '' ? $data['requisitos_partes_interessadas'] : null);
        $stmt->bindValue(':req_sistema', ($data['requisitos_sistema'] ?? '') !== '' ? $data['requisitos_sistema'] : null);
        $stmt->bindValue(':criterios_aceite', ($data['criterios_aceite'] ?? '') !== '' ? $data['criterios_aceite'] : null);
        $stmt->bindValue(':documentacao', $data['documentacao']);
        $stmt->bindValue(':link_repositorio', $data['link_repositorio']);
        $stmt->bindValue(':link_producao', $data['link_producao']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':data_inicio', $data['data_inicio']);
        $stmt->bindValue(':data_previsao_fim', $data['data_previsao_fim']);
        $stmt->bindValue(':id', (int)$id, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Arquivamento seguro (soft delete — ISO/IEC 12207 processo de descarte/retirada).
     */
    public function arquivarProjeto($id): bool {
        $stmt = $this->db->prepare("UPDATE projetos_software SET deleted_at = NOW() WHERE id = :id");
        $stmt->bindValue(':id', (int)$id, \PDO::PARAM_INT);
        return $stmt->execute();
    }
}
