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

    public function getAssetById($id) {
        $stmt = $this->db->prepare("
            SELECT a.*, u.nome as cliente_nome, s.nome as fornecedor_nome
            FROM assets a
            LEFT JOIN users u ON a.cliente_id = u.id
            LEFT JOIN suppliers s ON a.fornecedor_id = s.id
            WHERE a.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', (int)$id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    public function createAsset($data) {
        $stmt = $this->db->prepare("
            INSERT INTO assets (
                cliente_id, fornecedor_id, nome_equipamento, tag_patrimonio, categoria,
                marca, modelo, numero_serie, data_compra, garantia_meses,
                localizacao_setor, observacoes, status
            ) VALUES (
                :cliente_id, :fornecedor_id, :nome_equipamento, :tag_patrimonio, :categoria,
                :marca, :modelo, :numero_serie, :data_compra, :garantia_meses,
                :localizacao_setor, :observacoes, :status
            )
        ");

        $fornecedorId = !empty($data['fornecedor_id']) ? (int)$data['fornecedor_id'] : null;
        $clienteId = !empty($data['cliente_id']) ? (int)$data['cliente_id'] : null;
        $status = in_array($data['status'] ?? 'ativo', ['ativo', 'manutencao', 'baixado'], true) ? $data['status'] : 'ativo';

        $stmt->bindValue(':cliente_id', $clienteId, $clienteId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':fornecedor_id', $fornecedorId, $fornecedorId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':nome_equipamento', $data['nome_equipamento']);
        $stmt->bindValue(':tag_patrimonio', ($data['tag_patrimonio'] ?? '') !== '' ? $data['tag_patrimonio'] : null);
        $stmt->bindValue(':categoria', ($data['categoria'] ?? '') !== '' ? $data['categoria'] : 'Computador / Notebook');
        $stmt->bindValue(':marca', ($data['marca'] ?? '') !== '' ? $data['marca'] : null);
        $stmt->bindValue(':modelo', ($data['modelo'] ?? '') !== '' ? $data['modelo'] : null);
        $stmt->bindValue(':numero_serie', ($data['numero_serie'] ?? '') !== '' ? $data['numero_serie'] : null);
        $stmt->bindValue(':data_compra', !empty($data['data_compra']) ? $data['data_compra'] : null);
        $stmt->bindValue(':garantia_meses', (int)($data['garantia_meses'] ?? 0), \PDO::PARAM_INT);
        $stmt->bindValue(':localizacao_setor', ($data['localizacao_setor'] ?? '') !== '' ? $data['localizacao_setor'] : null);
        $stmt->bindValue(':observacoes', ($data['observacoes'] ?? '') !== '' ? $data['observacoes'] : null);
        $stmt->bindValue(':status', $status);

        return $stmt->execute();
    }

    public function updateAsset($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE assets SET
                cliente_id = COALESCE(:cliente_id, cliente_id),
                fornecedor_id = :fornecedor_id,
                nome_equipamento = :nome_equipamento,
                tag_patrimonio = :tag_patrimonio,
                categoria = :categoria,
                marca = :marca,
                modelo = :modelo,
                numero_serie = :numero_serie,
                data_compra = :data_compra,
                garantia_meses = :garantia_meses,
                localizacao_setor = :localizacao_setor,
                observacoes = :observacoes,
                status = :status
            WHERE id = :id
        ");
        $fornecedorId = !empty($data['fornecedor_id']) ? (int)$data['fornecedor_id'] : null;
        $clienteId = !empty($data['cliente_id']) ? (int)$data['cliente_id'] : null;
        $status = in_array($data['status'] ?? 'ativo', ['ativo', 'manutencao', 'baixado'], true) ? $data['status'] : 'ativo';

        $stmt->bindValue(':cliente_id', $clienteId, $clienteId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':fornecedor_id', $fornecedorId, $fornecedorId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':nome_equipamento', $data['nome_equipamento']);
        $stmt->bindValue(':tag_patrimonio', ($data['tag_patrimonio'] ?? '') !== '' ? $data['tag_patrimonio'] : null);
        $stmt->bindValue(':categoria', ($data['categoria'] ?? '') !== '' ? $data['categoria'] : 'Computador / Notebook');
        $stmt->bindValue(':marca', ($data['marca'] ?? '') !== '' ? $data['marca'] : null);
        $stmt->bindValue(':modelo', ($data['modelo'] ?? '') !== '' ? $data['modelo'] : null);
        $stmt->bindValue(':numero_serie', ($data['numero_serie'] ?? '') !== '' ? $data['numero_serie'] : null);
        $stmt->bindValue(':data_compra', !empty($data['data_compra']) ? $data['data_compra'] : null);
        $stmt->bindValue(':garantia_meses', (int)($data['garantia_meses'] ?? 0), \PDO::PARAM_INT);
        $stmt->bindValue(':localizacao_setor', ($data['localizacao_setor'] ?? '') !== '' ? $data['localizacao_setor'] : null);
        $stmt->bindValue(':observacoes', ($data['observacoes'] ?? '') !== '' ? $data['observacoes'] : null);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', (int)$id, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function deleteAsset($id) {
        $stmt = $this->db->prepare("DELETE FROM assets WHERE id = :id");
        $stmt->bindValue(':id', (int)$id, \PDO::PARAM_INT);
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

    /**
     * Retorna o caminho relativo do papel timbrado personalizado configurado em companies.papel_timbrado_url.
     */
    public function getLetterheadRelativePath(): ?string {
        try {
            $stmt = $this->db->query("SELECT papel_timbrado_url FROM companies ORDER BY id ASC LIMIT 1");
            $val = $stmt ? $stmt->fetchColumn() : false;
            if (!is_string($val)) {
                return null;
            }
            $val = ltrim(trim($val), '/');
            return $val !== '' ? $val : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Atualiza (ou restaura para NULL) o papel timbrado ativo da empresa.
     * Cria o registro padrão da DevSolutio caso a tabela companies ainda esteja vazia.
     */
    public function updateLetterhead(?string $relativePath): bool {
        $existing = $this->getCompanyInfo();
        $clean = ($relativePath !== null && trim($relativePath) !== '') ? ltrim(trim($relativePath), '/') : null;

        if ($existing) {
            $stmt = $this->db->prepare("UPDATE companies SET papel_timbrado_url = :url WHERE id = :id");
            $stmt->bindValue(':url', $clean, $clean === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
            $stmt->bindValue(':id', (int)$existing['id'], \PDO::PARAM_INT);
            return $stmt->execute();
        }

        $stmt = $this->db->prepare("
            INSERT INTO companies (razao_social, cnpj, matriz_filial, papel_timbrado_url)
            VALUES (:razao, :cnpj, 'matriz', :url)
        ");
        $stmt->bindValue(':razao', 'DevSolutio Tecnologia e Soluções Digitais');
        $stmt->bindValue(':cnpj', '00.000.000/0001-00');
        $stmt->bindValue(':url', $clean, $clean === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        return $stmt->execute();
    }
}
