<?php
namespace app\Models;

class ConfigModel extends Model {

    // ==========================================
    // FORNECEDORES
    // ==========================================

    public function getAllSuppliers() {
        $stmt = $this->db->query("SELECT * FROM suppliers ORDER BY nome ASC");
        return $stmt->fetchAll();
    }

    public function createSupplier($data) {
        $stmt = $this->db->prepare("
            INSERT INTO suppliers (nome, cnpj, telefone, email) 
            VALUES (:nome, :cnpj, :telefone, :email)
        ");
        $stmt->bindParam(':nome', $data['nome']);
        $stmt->bindParam(':cnpj', $data['cnpj']);
        $stmt->bindParam(':telefone', $data['telefone']);
        $stmt->bindParam(':email', $data['email']);
        return $stmt->execute();
    }

    // ==========================================
    // ATIVOS E PATRIMÔNIO
    // ==========================================

    public function getAllAssets() {
        $stmt = $this->db->query("
            SELECT a.*, u.nome as cliente_nome, s.nome as fornecedor_nome 
            FROM assets a
            LEFT JOIN users u ON a.cliente_id = u.id
            LEFT JOIN suppliers s ON a.fornecedor_id = s.id
            ORDER BY a.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    public function getAssetsByClient($cliente_id) {
        $stmt = $this->db->prepare("
            SELECT a.*, s.nome as fornecedor_nome 
            FROM assets a
            LEFT JOIN suppliers s ON a.fornecedor_id = s.id
            WHERE a.cliente_id = :cliente_id 
            ORDER BY a.created_at DESC
        ");
        $stmt->bindParam(':cliente_id', $cliente_id);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createAsset($data) {
        $stmt = $this->db->prepare("
            INSERT INTO assets (cliente_id, fornecedor_id, nome_equipamento, numero_serie, data_compra, garantia_meses) 
            VALUES (:cliente_id, :fornecedor_id, :nome_equipamento, :numero_serie, :data_compra, :garantia_meses)
        ");
        
        $stmt->bindParam(':cliente_id', $data['cliente_id']);
        $stmt->bindParam(':fornecedor_id', $data['fornecedor_id']);
        $stmt->bindParam(':nome_equipamento', $data['nome_equipamento']);
        $stmt->bindParam(':numero_serie', $data['numero_serie']);
        $stmt->bindParam(':data_compra', $data['data_compra']);
        $stmt->bindParam(':garantia_meses', $data['garantia_meses']);
        
        return $stmt->execute();
    }

    // ==========================================
    // EMPRESA (DADOS CORPORATIVOS)
    // ==========================================

    public function getCompanyInfo() {
        $stmt = $this->db->query("SELECT * FROM companies LIMIT 1");
        return $stmt->fetch();
    }

    public function getAllCompanies() {
        return $this->db->query("SELECT * FROM companies ORDER BY id ASC")->fetchAll();
    }

    public function updateCompany($data) {
        $existing = $this->getCompanyInfo();
        $logo = $data['logo_url'] ?? null;

        $cols = $this->db->query("SHOW COLUMNS FROM companies")->fetchAll(\PDO::FETCH_COLUMN);
        $hasContactCols = in_array('telefone', $cols, true)
            && in_array('email_contato', $cols, true)
            && in_array('endereco_completo', $cols, true);

        $fields = [
            'razao_social' => $data['razao_social'],
            'cnpj' => $data['cnpj'],
            'matriz_filial' => $data['matriz_filial'],
        ];
        if ($hasContactCols) {
            $fields['telefone'] = $data['telefone'] ?? null;
            $fields['email_contato'] = $data['email_contato'] ?? null;
            $fields['endereco_completo'] = $data['endereco_completo'] ?? null;
        }
        if ($logo) {
            $fields['logo_url'] = $logo;
        }

        if ($existing) {
            $sets = [];
            foreach (array_keys($fields) as $col) {
                $sets[] = "{$col} = :{$col}";
            }
            $sql = "UPDATE companies SET " . implode(', ', $sets) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', (int)$existing['id'], \PDO::PARAM_INT);
        } else {
            $colNames = implode(', ', array_keys($fields));
            $placeholders = implode(', ', array_map(static fn($c) => ':' . $c, array_keys($fields)));
            $stmt = $this->db->prepare("INSERT INTO companies ({$colNames}) VALUES ({$placeholders})");
        }

        foreach ($fields as $col => $val) {
            $stmt->bindValue(':' . $col, $val);
        }

        return $stmt->execute();
    }
}
