<?php
namespace app\Models;

use PDO;
use Exception;

class UserModel extends Model {
    
    /**
     * Busca um usuário específico pelo ID
     */
    public function getUserById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Atualiza os dados de um usuário (Admin/Funcionário)
     */
    public function updateUsuario($id, $data) {
        try {
            $sql = "
                UPDATE users SET 
                    nome = :nome, 
                    email = :email, 
                    telefone = :telefone,
                    cep = :cep,
                    logradouro = :logradouro,
                    numero = :numero,
                    complemento = :complemento,
                    bairro = :bairro,
                    cidade = :cidade,
                    estado = :estado,
                    perfil = :perfil,
                    permissoes = :permissoes
            ";
            
            if (!empty($data['senha_hash'])) {
                $sql .= ", senha = :senha";
            }
            
            $sql .= " WHERE id = :id AND perfil != 'cliente'";

            $stmt = $this->db->prepare($sql);
            
            $stmt->bindParam(':nome', $data['nome']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':telefone', $data['telefone']);
            $stmt->bindParam(':cep', $data['cep']);
            $stmt->bindParam(':logradouro', $data['logradouro']);
            $stmt->bindParam(':numero', $data['numero']);
            $stmt->bindParam(':complemento', $data['complemento']);
            $stmt->bindParam(':bairro', $data['bairro']);
            $stmt->bindParam(':cidade', $data['cidade']);
            $stmt->bindParam(':estado', $data['estado']);
            $stmt->bindParam(':perfil', $data['perfil']);
            $stmt->bindParam(':permissoes', $data['permissoes']);
            $stmt->bindParam(':id', $id);
            
            if (!empty($data['senha_hash'])) {
                $stmt->bindParam(':senha', $data['senha_hash']);
            }
            
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }
    public function updateClient($id, $data, $updateInternalNotes = true) {
        try {
            $sql = "
                UPDATE users SET 
                    tipo_pessoa = :tipo_pessoa,
                    nome = :nome, 
                    nome_fantasia = :nome_fantasia,
                    inscricao_estadual = :inscricao_estadual,
                    ie_isento = :ie_isento,
                    inscricao_municipal = :inscricao_municipal,
                    im_isento = :im_isento,
                    regime_tributario = :regime_tributario,
                    email = :email, 
                    email_financeiro = :email_financeiro,
                    telefone = :telefone,
                    cep = :cep,
                    logradouro = :logradouro,
                    numero = :numero,
                    complemento = :complemento,
                    bairro = :bairro,
                    cidade = :cidade,
                    estado = :estado,
                    responsavel_nome = :responsavel_nome,
                    informacoes_cliente = :informacoes_cliente
            ";
            if ($updateInternalNotes) {
                $sql .= ", observacoes_internas = :observacoes_internas";
            }
            $sql .= " WHERE id = :id AND perfil = 'cliente' AND deleted_at IS NULL";

            $stmt = $this->db->prepare($sql);
            
            $obsInternas = isset($data['observacoes_internas']) && $data['observacoes_internas'] !== ''
                ? $data['observacoes_internas']
                : null;
            $infoCliente = isset($data['informacoes_cliente']) && $data['informacoes_cliente'] !== ''
                ? $data['informacoes_cliente']
                : null;

            $tipoPessoa = strtoupper((string)($data['tipo_pessoa'] ?? 'PF')) === 'PJ' ? 'PJ' : 'PF';
            $stmt->bindValue(':tipo_pessoa', $tipoPessoa);
            $stmt->bindValue(':nome', $data['nome']);
            $stmt->bindValue(':nome_fantasia', ($data['nome_fantasia'] ?? '') !== '' ? $data['nome_fantasia'] : null);
            $stmt->bindValue(':inscricao_estadual', ($data['inscricao_estadual'] ?? '') !== '' ? $data['inscricao_estadual'] : null);
            $stmt->bindValue(':ie_isento', !empty($data['ie_isento']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':inscricao_municipal', ($data['inscricao_municipal'] ?? '') !== '' ? $data['inscricao_municipal'] : null);
            $stmt->bindValue(':im_isento', !empty($data['im_isento']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':regime_tributario', ($data['regime_tributario'] ?? '') !== '' ? $data['regime_tributario'] : null);
            $stmt->bindValue(':email', $data['email'] ?? '');
            $stmt->bindValue(':email_financeiro', ($data['email_financeiro'] ?? '') !== '' ? $data['email_financeiro'] : null);
            $stmt->bindValue(':telefone', $data['telefone'] ?? '');
            $stmt->bindValue(':cep', $data['cep'] ?? '');
            $stmt->bindValue(':logradouro', $data['logradouro'] ?? '');
            $stmt->bindValue(':numero', $data['numero'] ?? '');
            $stmt->bindValue(':complemento', $data['complemento'] ?? '');
            $stmt->bindValue(':bairro', $data['bairro'] ?? '');
            $stmt->bindValue(':cidade', $data['cidade'] ?? '');
            $stmt->bindValue(':estado', strtoupper(substr((string)($data['estado'] ?? ''), 0, 2)));
            $stmt->bindValue(':responsavel_nome', $data['responsavel_nome'] ?? '');
            $stmt->bindValue(':informacoes_cliente', $infoCliente, $infoCliente === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            if ($updateInternalNotes) {
                $stmt->bindValue(':observacoes_internas', $obsInternas, $obsInternas === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            }
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('[UserModel::updateClient] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retorna exclusivamente os dados públicos/fiscais permitidos do cliente para exibição no Portal do Cliente.
     * Nunca expõe senha, permissões internas ou observacoes_internas (exclusivas DevSolutio).
     */
    public function getClientPublicProfile($id) {
        $stmt = $this->db->prepare("
            SELECT id, tipo_pessoa, nome, nome_fantasia, cpf_cnpj,
                   inscricao_estadual, ie_isento, inscricao_municipal, im_isento,
                   regime_tributario, email, email_financeiro, telefone, responsavel_nome,
                   cep, logradouro, numero, complemento, bairro, cidade, estado,
                   informacoes_cliente, parent_client_id, subconta_permissoes,
                   ativo, forcar_troca_senha, created_at
            FROM users
            WHERE id = :id AND perfil = 'cliente' AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }

    public function getUserByCpfCnpj($cpf_cnpj) {
        $raw = trim((string)$cpf_cnpj);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $stmt = $this->db->prepare("
            SELECT * FROM users
            WHERE deleted_at IS NULL
              AND (cpf_cnpj = :raw OR REPLACE(REPLACE(REPLACE(REPLACE(cpf_cnpj, '.', ''), '-', ''), '/', ''), ' ', '') = :digits)
            LIMIT 1
        ");
        $stmt->bindValue(':raw', $raw);
        $stmt->bindValue(':digits', $digits !== '' ? $digits : $raw);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Busca usuário para login por CPF/CNPJ (com ou sem máscara) ou por e-mail (para subcontas de funcionários).
     */
    public function findByLoginIdentifier($identifier) {
        $raw = trim((string)$identifier);
        if ($raw === '') {
            return false;
        }
        if (str_contains($raw, '@')) {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE deleted_at IS NULL AND LOWER(email) = LOWER(:email) LIMIT 1");
            $stmt->bindValue(':email', $raw);
            $stmt->execute();
            return $stmt->fetch();
        }
        return $this->getUserByCpfCnpj($raw);
    }

    /**
     * Busca um usuário pelo Email (usado para evitar duplicidade)
     */
    public function getUserByEmail($email) {
        if (empty($email)) return false;
        $stmt = $this->db->prepare("SELECT * FROM users WHERE deleted_at IS NULL AND LOWER(email) = LOWER(:email) LIMIT 1");
        $stmt->bindValue(':email', trim((string)$email));
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Busca todos os usuários do sistema, EXCETO clientes (Apenas Admin e Tecnicos para a tela de Permissões)
     */
    public function getAllUsers() {
        $stmt = $this->db->query("SELECT id, nome, cpf_cnpj, email, telefone, perfil, permissoes FROM users WHERE perfil != 'cliente' AND deleted_at IS NULL ORDER BY nome ASC");
        return $stmt->fetchAll();
    }

    /**
     * Busca todos os usuários cadastrados (Geral - Admin)
     */
    public function getAllUsersAdminList() {
        $stmt = $this->db->query("SELECT id, nome, cpf_cnpj, email, telefone, perfil, permissoes FROM users WHERE deleted_at IS NULL ORDER BY nome ASC");
        return $stmt->fetchAll();
    }

    /**
     * Busca clientes principais (exclui soft-deleted e subcontas de funcionários).
     */
    public function getAllClients($includeInactive = false) {
        $sql = "
            SELECT id, tipo_pessoa, nome, nome_fantasia, cpf_cnpj, email, email_financeiro, telefone,
                   cidade, estado, ativo, forcar_troca_senha, created_at,
                   (SELECT COUNT(*) FROM users sub WHERE sub.parent_client_id = users.id AND sub.deleted_at IS NULL) AS total_subcontas
            FROM users
            WHERE perfil = 'cliente' AND deleted_at IS NULL AND (parent_client_id IS NULL OR parent_client_id = 0)
        ";
        if (!$includeInactive) {
            $sql .= " AND ativo = 1";
        }
        $sql .= " ORDER BY nome ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Cria um novo usuário Cliente (com suporte completo aos dados fiscais NFS-e/NF-e).
     * Retorna o ID criado (int) ou false em caso de erro.
     */
    public function createUser($data) {
        try {
            $tipoPessoa = strtoupper((string)($data['tipo_pessoa'] ?? ''));
            if (!in_array($tipoPessoa, ['PF', 'PJ'], true)) {
                $digits = preg_replace('/\D+/', '', (string)($data['cpf_cnpj'] ?? ''));
                $tipoPessoa = strlen((string)$digits) > 11 ? 'PJ' : 'PF';
            }

            $stmt = $this->db->prepare("
                INSERT INTO users (
                    tipo_pessoa, nome, nome_fantasia, cpf_cnpj,
                    inscricao_estadual, ie_isento, inscricao_municipal, im_isento, regime_tributario,
                    email, email_financeiro, telefone, responsavel_nome,
                    cep, logradouro, numero, complemento, bairro, cidade, estado,
                    senha, perfil, ativo, forcar_troca_senha
                ) VALUES (
                    :tipo_pessoa, :nome, :nome_fantasia, :cpf_cnpj,
                    :inscricao_estadual, :ie_isento, :inscricao_municipal, :im_isento, :regime_tributario,
                    :email, :email_financeiro, :telefone, :responsavel_nome,
                    :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :estado,
                    :senha, 'cliente', 1, :forcar_troca_senha
                )
            ");

            $stmt->bindValue(':tipo_pessoa', $tipoPessoa);
            $stmt->bindValue(':nome', $data['nome']);
            $stmt->bindValue(':nome_fantasia', ($data['nome_fantasia'] ?? '') !== '' ? $data['nome_fantasia'] : null);
            $stmt->bindValue(':cpf_cnpj', $data['cpf_cnpj']);
            $stmt->bindValue(':inscricao_estadual', ($data['inscricao_estadual'] ?? '') !== '' ? $data['inscricao_estadual'] : null);
            $stmt->bindValue(':ie_isento', !empty($data['ie_isento']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':inscricao_municipal', ($data['inscricao_municipal'] ?? '') !== '' ? $data['inscricao_municipal'] : null);
            $stmt->bindValue(':im_isento', !empty($data['im_isento']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':regime_tributario', ($data['regime_tributario'] ?? '') !== '' ? $data['regime_tributario'] : null);
            $stmt->bindValue(':email', $data['email'] ?? '');
            $stmt->bindValue(':email_financeiro', ($data['email_financeiro'] ?? '') !== '' ? $data['email_financeiro'] : null);
            $stmt->bindValue(':telefone', $data['telefone'] ?? '');
            $stmt->bindValue(':responsavel_nome', $data['responsavel_nome'] ?? '');
            $stmt->bindValue(':cep', $data['cep'] ?? '');
            $stmt->bindValue(':logradouro', $data['logradouro'] ?? '');
            $stmt->bindValue(':numero', $data['numero'] ?? '');
            $stmt->bindValue(':complemento', $data['complemento'] ?? '');
            $stmt->bindValue(':bairro', $data['bairro'] ?? '');
            $stmt->bindValue(':cidade', $data['cidade'] ?? '');
            $stmt->bindValue(':estado', strtoupper(substr((string)($data['estado'] ?? ''), 0, 2)));
            $stmt->bindValue(':senha', $data['senha_hash']);
            $stmt->bindValue(':forcar_troca_senha', !empty($data['forcar_troca_senha']) ? 1 : 0, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return (int)$this->db->lastInsertId();
            }
            return false;
        } catch (Exception $e) {
            error_log('[UserModel::createUser] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ativa ou inativa um cliente (sem excluir histórico).
     */
    public function toggleClientActive($id): ?bool {
        $user = $this->getUserById($id);
        if (!$user || $user['perfil'] !== 'cliente' || !empty($user['deleted_at'])) {
            return null;
        }
        $novoStatus = !empty($user['ativo']) ? 0 : 1;
        $stmt = $this->db->prepare("UPDATE users SET ativo = :ativo WHERE id = :id AND perfil = 'cliente'");
        $stmt->bindValue(':ativo', $novoStatus, PDO::PARAM_INT);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        return $stmt->execute() ? ($novoStatus === 1) : null;
    }

    /**
     * Reseta ou troca a senha de um cliente. Se $newPlainPassword for vazio, usa o CPF/CNPJ (apenas números).
     */
    public function resetClientPassword($id, ?string $newPlainPassword = null, bool $forceChange = true): bool {
        $user = $this->getUserById($id);
        if (!$user || $user['perfil'] !== 'cliente' || !empty($user['deleted_at'])) {
            return false;
        }
        $plain = trim((string)$newPlainPassword);
        if ($plain === '') {
            $plain = preg_replace('/\D+/', '', (string)$user['cpf_cnpj']) ?? '';
        }
        if ($plain === '') {
            return false;
        }
        $hash = \app\Helpers\Security::hashPassword($plain);
        $stmt = $this->db->prepare("UPDATE users SET senha = :senha, forcar_troca_senha = :f WHERE id = :id");
        $stmt->bindValue(':senha', $hash);
        $stmt->bindValue(':f', $forceChange ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Marca que o usuário já trocou a senha inicial.
     */
    public function markPasswordChanged($id, string $newHash): bool {
        $stmt = $this->db->prepare("UPDATE users SET senha = :senha, forcar_troca_senha = 0 WHERE id = :id");
        $stmt->bindValue(':senha', $newHash);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Soft delete de cliente (preserva integralmente histórico financeiro, OS, contratos e vendas).
     */
    public function softDeleteClient($id): bool {
        $stmt = $this->db->prepare("
            UPDATE users
            SET ativo = 0, deleted_at = NOW()
            WHERE id = :id AND perfil = 'cliente' AND deleted_at IS NULL
        ");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            // Inativa também subcontas vinculadas a este CNPJ
            $sub = $this->db->prepare("UPDATE users SET ativo = 0, deleted_at = NOW() WHERE parent_client_id = :pid AND deleted_at IS NULL");
            $sub->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $sub->execute();
            return true;
        }
        return false;
    }

    // =========================================================================
    // SUBCONTAS DE FUNCIONÁRIOS (CLIENTES PJ / CNPJ)
    // =========================================================================

    public function getSubaccountsByParent($parentClientId): array {
        $stmt = $this->db->prepare("
            SELECT id, nome, cpf_cnpj, email, telefone, subconta_permissoes, ativo, forcar_troca_senha, created_at
            FROM users
            WHERE parent_client_id = :pid AND perfil = 'cliente' AND deleted_at IS NULL
            ORDER BY nome ASC
        ");
        $stmt->bindValue(':pid', (int)$parentClientId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createSubaccount($parentClientId, array $data) {
        try {
            $perms = is_array($data['permissoes'] ?? null)
                ? json_encode(array_values($data['permissoes']))
                : json_encode(['abrir_chamados', 'ver_os']);

            $stmt = $this->db->prepare("
                INSERT INTO users (
                    tipo_pessoa, nome, cpf_cnpj, email, telefone, senha, perfil,
                    parent_client_id, subconta_permissoes, ativo, forcar_troca_senha
                ) VALUES (
                    'PF', :nome, :cpf_cnpj, :email, :telefone, :senha, 'cliente',
                    :parent_id, :perms, 1, :forcar_troca
                )
            ");
            $stmt->bindValue(':nome', $data['nome']);
            $stmt->bindValue(':cpf_cnpj', $data['cpf_cnpj']);
            $stmt->bindValue(':email', $data['email']);
            $stmt->bindValue(':telefone', $data['telefone'] ?? '');
            $stmt->bindValue(':senha', $data['senha_hash']);
            $stmt->bindValue(':parent_id', (int)$parentClientId, PDO::PARAM_INT);
            $stmt->bindValue(':perms', $perms);
            $stmt->bindValue(':forcar_troca', !empty($data['forcar_troca_senha']) ? 1 : 0, PDO::PARAM_INT);
            if ($stmt->execute()) {
                return (int)$this->db->lastInsertId();
            }
            return false;
        } catch (Exception $e) {
            error_log('[UserModel::createSubaccount] ' . $e->getMessage());
            return false;
        }
    }

    public function updateSubaccount($subId, $parentClientId, array $data): bool {
        $perms = is_array($data['permissoes'] ?? null)
            ? json_encode(array_values($data['permissoes']))
            : json_encode(['abrir_chamados', 'ver_os']);
        $sql = "
            UPDATE users SET
                nome = :nome,
                email = :email,
                telefone = :telefone,
                subconta_permissoes = :perms
        ";
        if (!empty($data['senha_hash'])) {
            $sql .= ", senha = :senha, forcar_troca_senha = 1";
        }
        $sql .= " WHERE id = :id AND parent_client_id = :pid AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':nome', $data['nome']);
        $stmt->bindValue(':email', $data['email']);
        $stmt->bindValue(':telefone', $data['telefone'] ?? '');
        $stmt->bindValue(':perms', $perms);
        if (!empty($data['senha_hash'])) {
            $stmt->bindValue(':senha', $data['senha_hash']);
        }
        $stmt->bindValue(':id', (int)$subId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', (int)$parentClientId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function toggleSubaccountActive($subId, $parentClientId): bool {
        $stmt = $this->db->prepare("
            UPDATE users SET ativo = IF(ativo = 1, 0, 1)
            WHERE id = :id AND parent_client_id = :pid AND deleted_at IS NULL
        ");
        $stmt->bindValue(':id', (int)$subId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', (int)$parentClientId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deleteSubaccount($subId, $parentClientId): bool {
        $stmt = $this->db->prepare("
            UPDATE users SET ativo = 0, deleted_at = NOW()
            WHERE id = :id AND parent_client_id = :pid AND deleted_at IS NULL
        ");
        $stmt->bindValue(':id', (int)$subId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', (int)$parentClientId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Cria um novo usuário diretamente pelo Admin
     */
    public function createUserByAdmin($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (nome, cpf_cnpj, email, telefone, senha, perfil, permissoes) 
                VALUES (:nome, :cpf_cnpj, :email, :telefone, :senha, :perfil, :permissoes)
            ");
            
            $stmt->bindParam(':nome', $data['nome']);
            $stmt->bindParam(':cpf_cnpj', $data['cpf_cnpj']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':telefone', $data['telefone']);
            $stmt->bindParam(':senha', $data['senha_hash']);
            $stmt->bindParam(':perfil', $data['perfil']);
            $stmt->bindParam(':permissoes', $data['permissoes']);
            
            return $stmt->execute();
        } catch (\PDOException $e) {
            error_log("Erro ao criar usuário: " . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log("Erro ao criar usuário: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Atualiza as permissões granulares de um usuário
     */
    public function updateUserPermissions($id, $permissoes) {
        $stmt = $this->db->prepare("UPDATE users SET permissoes = :permissoes WHERE id = :id");
        $stmt->bindParam(':permissoes', $permissoes);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    /**
     * Atualiza apenas o hash da senha (ex.: migração transparente para Argon2id).
     */
    public function updatePasswordHash($id, $newHash) {
        $stmt = $this->db->prepare("UPDATE users SET senha = :senha WHERE id = :id");
        $stmt->bindValue(':senha', $newHash);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Exclui um usuário (apenas staff; clientes usam softDeleteClient)
     */
    public function deleteUser($id) {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}