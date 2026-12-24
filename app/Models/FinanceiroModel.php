<?php
namespace app\Models;

use PDO;

class FinanceiroModel extends Model {

    // ==========================================
    // CONTRATOS
    // ==========================================

    public function getAllContratos() {
        $stmt = $this->db->query("
            SELECT c.*, u.nome as cliente_nome, u.telefone as cliente_telefone, u.email as cliente_email
            FROM contracts c
            JOIN users u ON c.cliente_id = u.id
            ORDER BY c.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    public function getContratosByCliente($cliente_id) {
        $stmt = $this->db->prepare("SELECT * FROM contracts WHERE cliente_id = :cliente_id ORDER BY created_at DESC");
        $stmt->bindValue(':cliente_id', (int)$cliente_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getContratoById($id) {
        $stmt = $this->db->prepare("
            SELECT c.*,
                   u.nome as cliente_nome, u.nome_fantasia as cliente_nome_fantasia,
                   u.cpf_cnpj as cliente_cpf_cnpj, u.email as cliente_email, u.email_financeiro as cliente_email_financeiro,
                   u.telefone as cliente_telefone, u.inscricao_estadual as cliente_ie, u.inscricao_municipal as cliente_im,
                   u.cep as cliente_cep, u.logradouro as cliente_logradouro, u.numero as cliente_numero,
                   u.complemento as cliente_complemento, u.bairro as cliente_bairro,
                   u.cidade as cliente_cidade, u.estado as cliente_estado, u.regime_tributario as cliente_regime
            FROM contracts c
            JOIN users u ON c.cliente_id = u.id
            WHERE c.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createContrato($data) {
        $stmt = $this->db->prepare("
            INSERT INTO contracts (
                cliente_id, objeto_contrato, valor_mensal, dia_vencimento, auto_cobrar,
                data_inicio, data_validade, prazo_renovacao_anos, conteudo_sla, status
            ) VALUES (
                :cliente_id, :objeto_contrato, :valor_mensal, :dia_vencimento, :auto_cobrar,
                :data_inicio, :data_validade, :prazo_renovacao_anos, :conteudo_sla, 'ativo'
            )
        ");

        $dia = max(1, min(28, (int)($data['dia_vencimento'] ?? 10)));
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':objeto_contrato', ($data['objeto_contrato'] ?? '') !== '' ? $data['objeto_contrato'] : null);
        $stmt->bindValue(':valor_mensal', $data['valor_mensal']);
        $stmt->bindValue(':dia_vencimento', $dia, PDO::PARAM_INT);
        $stmt->bindValue(':auto_cobrar', isset($data['auto_cobrar']) ? (int)!empty($data['auto_cobrar']) : 1, PDO::PARAM_INT);
        $stmt->bindValue(':data_inicio', $data['data_inicio']);
        $stmt->bindValue(':data_validade', $data['data_validade']);
        $stmt->bindValue(':prazo_renovacao_anos', max(1, (int)($data['prazo_renovacao_anos'] ?? 1)), PDO::PARAM_INT);
        $stmt->bindValue(':conteudo_sla', $data['conteudo_sla'] ?? '');

        if ($stmt->execute()) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    public function updateContrato($id, $data) {
        $dia = max(1, min(28, (int)($data['dia_vencimento'] ?? 10)));
        $status = in_array($data['status'] ?? 'ativo', ['ativo', 'inativo', 'cancelado'], true) ? $data['status'] : 'ativo';

        $stmt = $this->db->prepare("
            UPDATE contracts SET
                objeto_contrato = :objeto_contrato,
                valor_mensal = :valor_mensal,
                dia_vencimento = :dia_vencimento,
                auto_cobrar = :auto_cobrar,
                data_inicio = :data_inicio,
                data_validade = :data_validade,
                prazo_renovacao_anos = :prazo_renovacao_anos,
                conteudo_sla = :conteudo_sla,
                status = :status
            WHERE id = :id
        ");

        $stmt->bindValue(':objeto_contrato', ($data['objeto_contrato'] ?? '') !== '' ? $data['objeto_contrato'] : null);
        $stmt->bindValue(':valor_mensal', $data['valor_mensal']);
        $stmt->bindValue(':dia_vencimento', $dia, PDO::PARAM_INT);
        $stmt->bindValue(':auto_cobrar', isset($data['auto_cobrar']) ? (int)!empty($data['auto_cobrar']) : 1, PDO::PARAM_INT);
        $stmt->bindValue(':data_inicio', $data['data_inicio']);
        $stmt->bindValue(':data_validade', $data['data_validade']);
        $stmt->bindValue(':prazo_renovacao_anos', max(1, (int)($data['prazo_renovacao_anos'] ?? 1)), PDO::PARAM_INT);
        $stmt->bindValue(':conteudo_sla', $data['conteudo_sla'] ?? '');
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // ==========================================
    // NOTAS FISCAIS (PDF + XML)
    // ==========================================

    public function getAllNotas() {
        $stmt = $this->db->query("
            SELECT i.*, u.nome as cliente_nome
            FROM invoices i
            JOIN users u ON i.cliente_id = u.id
            ORDER BY i.data_emissao DESC, i.id DESC
        ");
        return $stmt->fetchAll();
    }

    public function getNotasByCliente($cliente_id) {
        $stmt = $this->db->prepare("SELECT * FROM invoices WHERE cliente_id = :cliente_id ORDER BY data_emissao DESC, id DESC");
        $stmt->bindValue(':cliente_id', (int)$cliente_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getNotaById($id) {
        $stmt = $this->db->prepare("
            SELECT i.*, u.nome as cliente_nome
            FROM invoices i
            JOIN users u ON i.cliente_id = u.id
            WHERE i.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createNotaFiscal($data) {
        $stmt = $this->db->prepare("
            INSERT INTO invoices (
                cliente_id, contrato_id, numero_nf, tipo_nf, chave_acesso,
                valor, data_emissao, arquivo_url, arquivo_xml_url, observacoes
            ) VALUES (
                :cliente_id, :contrato_id, :numero_nf, :tipo_nf, :chave_acesso,
                :valor, :data_emissao, :arquivo_url, :arquivo_xml_url, :observacoes
            )
        ");

        $tipoNf = in_array($data['tipo_nf'] ?? 'NFS-e', ['NFS-e', 'NF-e', 'Recibo'], true) ? $data['tipo_nf'] : 'NFS-e';
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':contrato_id', !empty($data['contrato_id']) ? (int)$data['contrato_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':numero_nf', $data['numero_nf']);
        $stmt->bindValue(':tipo_nf', $tipoNf);
        $stmt->bindValue(':chave_acesso', ($data['chave_acesso'] ?? '') !== '' ? $data['chave_acesso'] : null);
        $stmt->bindValue(':valor', $data['valor']);
        $stmt->bindValue(':data_emissao', $data['data_emissao']);
        $stmt->bindValue(':arquivo_url', $data['arquivo_url']);
        $stmt->bindValue(':arquivo_xml_url', ($data['arquivo_xml_url'] ?? '') !== '' ? $data['arquivo_xml_url'] : null);
        $stmt->bindValue(':observacoes', ($data['observacoes'] ?? '') !== '' ? $data['observacoes'] : null);

        if ($stmt->execute()) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    public function updateNotaFiscal($id, $data) {
        $sql = "UPDATE invoices SET numero_nf = :numero_nf, tipo_nf = :tipo_nf, chave_acesso = :chave_acesso, valor = :valor, data_emissao = :data_emissao, observacoes = :observacoes";
        if (isset($data['arquivo_url'])) {
            $sql .= ", arquivo_url = :arquivo_url";
        }
        if (isset($data['arquivo_xml_url'])) {
            $sql .= ", arquivo_xml_url = :arquivo_xml_url";
        }
        $sql .= " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $tipoNf = in_array($data['tipo_nf'] ?? 'NFS-e', ['NFS-e', 'NF-e', 'Recibo'], true) ? $data['tipo_nf'] : 'NFS-e';
        $stmt->bindValue(':numero_nf', $data['numero_nf']);
        $stmt->bindValue(':tipo_nf', $tipoNf);
        $stmt->bindValue(':chave_acesso', ($data['chave_acesso'] ?? '') !== '' ? $data['chave_acesso'] : null);
        $stmt->bindValue(':valor', $data['valor']);
        $stmt->bindValue(':data_emissao', $data['data_emissao']);
        $stmt->bindValue(':observacoes', ($data['observacoes'] ?? '') !== '' ? $data['observacoes'] : null);
        if (isset($data['arquivo_url'])) {
            $stmt->bindValue(':arquivo_url', $data['arquivo_url']);
        }
        if (isset($data['arquivo_xml_url'])) {
            $stmt->bindValue(':arquivo_xml_url', $data['arquivo_xml_url']);
        }
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
