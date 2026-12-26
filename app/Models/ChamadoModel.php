<?php
namespace app\Models;

use PDO;
use Exception;

class ChamadoModel extends Model {
    private $ticketColumns = null;
    
    /**
     * Retorna o total de chamados de um cliente específico
     */
    public function countByCliente($cliente_id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tickets WHERE cliente_id = :cliente_id");
        $stmt->bindParam(':cliente_id', $cliente_id);
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    /**
     * Retorna os últimos chamados de um cliente
     */
    public function getLatestByCliente($cliente_id, $limit = 5) {
        $stmt = $this->db->prepare("SELECT * FROM tickets WHERE cliente_id = :cliente_id ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindParam(':cliente_id', $cliente_id);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Retorna o total de chamados no sistema (Para Admin)
     */
    public function countAll() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM tickets");
        return $stmt->fetch()['total'];
    }

    public const PRIORIDADES = [
        'baixa'   => 'Baixa',
        'normal'  => 'Normal',
        'alta'    => 'Alta',
        'urgente' => 'Urgente / Crítica',
    ];

    public const CATEGORIAS = [
        'Suporte Técnico',
        'Infraestrutura e Redes',
        'Hardware / Bancada',
        'Sistemas / Engenharia de Software',
        'Segurança e Acessos',
        'Marketing Digital',
        'Financeiro / Comercial',
        'Outro',
    ];

    /**
     * Retorna todos os chamados do sistema (Para Equipe DevSolutio) com filtros opcionais.
     */
    public function getAllChamados(?string $status = null, ?string $prioridade = null) {
        $select = "SELECT t.*, u.nome as cliente_nome, u.telefone as cliente_telefone, tec.nome as tecnico_nome";
        $joins = " FROM tickets t JOIN users u ON t.cliente_id = u.id LEFT JOIN users tec ON t.tecnico_id = tec.id";

        if ($this->hasTicketColumn('asset_id')) {
            $select .= ", a.nome_equipamento as asset_nome, a.tag_patrimonio as asset_tag";
            $joins .= " LEFT JOIN assets a ON t.asset_id = a.id";
        }
        if ($this->hasTicketColumn('os_id')) {
            $select .= ", o.codigo_os as os_codigo";
            $joins .= " LEFT JOIN os_ordens o ON t.os_id = o.id";
        }
        if ($this->hasTicketColumn('aberto_por_user_id')) {
            $select .= ", ab.nome as aberto_por_nome";
            $joins .= " LEFT JOIN users ab ON t.aberto_por_user_id = ab.id";
        }

        $where = [];
        $params = [];
        if ($status !== null && $status !== '') {
            $where[] = "t.status = :status";
            $params[':status'] = $status;
        }
        if ($prioridade !== null && $prioridade !== '' && $this->hasTicketColumn('prioridade')) {
            $where[] = "t.prioridade = :prioridade";
            $params[':prioridade'] = $prioridade;
        }

        $sql = $select . $joins . (!empty($where) ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY t.created_at DESC, t.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Retorna o total de chamados atribuídos a um técnico
     */
    public function countByTecnico($tecnico_id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tickets WHERE tecnico_id = :tecnico_id");
        $stmt->bindParam(':tecnico_id', $tecnico_id);
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    /**
     * Cria um novo chamado no banco (suportando abertura pelo Cliente ou pela Equipe Interna DevSolutio).
     */
    public function createTicket($data) {
        $cols = ['cliente_id', 'tipo_servico', 'descricao', 'status'];
        $vals = [
            'cliente_id'   => (int)$data['cliente_id'],
            'tipo_servico' => (string)$data['tipo_servico'],
            'descricao'    => (string)$data['descricao'],
            'status'       => (string)($data['status'] ?? 'aberto'),
        ];

        $optionalMap = [
            'asset_id'           => !empty($data['asset_id']) ? (int)$data['asset_id'] : null,
            'os_id'              => !empty($data['os_id']) ? (int)$data['os_id'] : null,
            'aberto_por_user_id' => !empty($data['aberto_por_user_id']) ? (int)$data['aberto_por_user_id'] : null,
            'solicitante_nome'   => isset($data['solicitante_nome']) && trim((string)$data['solicitante_nome']) !== '' ? trim((string)$data['solicitante_nome']) : null,
            'categoria'          => isset($data['categoria']) && trim((string)$data['categoria']) !== '' ? trim((string)$data['categoria']) : 'Suporte Técnico',
            'prioridade'         => isset($data['prioridade']) && array_key_exists((string)$data['prioridade'], self::PRIORIDADES) ? (string)$data['prioridade'] : 'normal',
            'atendimento'        => isset($data['atendimento']) && in_array((string)$data['atendimento'], ['remoto', 'presencial'], true) ? (string)$data['atendimento'] : null,
            'tecnico_id'             => !empty($data['tecnico_id']) ? (int)$data['tecnico_id'] : null,
            'programador_id'         => !empty($data['programador_id']) ? (int)$data['programador_id'] : null,
            'engenheiro_id'          => !empty($data['engenheiro_id']) ? (int)$data['engenheiro_id'] : null,
            'requisitos_solicitacao' => isset($data['requisitos_solicitacao']) && trim((string)$data['requisitos_solicitacao']) !== '' ? trim((string)$data['requisitos_solicitacao']) : null,
            'criterios_aceite'       => isset($data['criterios_aceite']) && trim((string)$data['criterios_aceite']) !== '' ? trim((string)$data['criterios_aceite']) : null,
        ];

        foreach ($optionalMap as $col => $val) {
            if ($this->hasTicketColumn($col)) {
                $cols[] = $col;
                $vals[$col] = $val;
            }
        }

        $placeholders = array_map(static fn(string $c): string => ':' . $c, $cols);
        $stmt = $this->db->prepare(
            'INSERT INTO tickets (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')'
        );

        foreach ($cols as $c) {
            $v = $vals[$c];
            if ($v === null) {
                $stmt->bindValue(':' . $c, null, PDO::PARAM_NULL);
            } elseif (is_int($v)) {
                $stmt->bindValue(':' . $c, $v, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':' . $c, (string)$v);
            }
        }

        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Adiciona uma mídia vinculada ao chamado
     */
    public function addMedia($ticket_id, $user_id, $file_url, $tipo) {
        $stmt = $this->db->prepare("
            INSERT INTO ticket_media (ticket_id, user_id, file_url, tipo) 
            VALUES (:ticket_id, :user_id, :file_url, :tipo)
        ");
        
        $stmt->bindParam(':ticket_id', $ticket_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':file_url', $file_url);
        $stmt->bindParam(':tipo', $tipo);
        
        return $stmt->execute();
    }

    /**
     * Retorna a fila de chamados (Abertos ou Atribuídos ao Técnico logado)
     */
    public function getFilaChamados($tecnico_id) {
        $stmt = $this->db->prepare("
            SELECT t.*, u.nome as cliente_nome 
            FROM tickets t 
            JOIN users u ON t.cliente_id = u.id
            WHERE t.status = 'aberto' OR t.tecnico_id = :tecnico_id 
            ORDER BY t.created_at ASC
        ");
        $stmt->bindParam(':tecnico_id', $tecnico_id);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Busca os detalhes de um chamado específico
     */
    public function getById($id) {
        $select = "
            SELECT t.*, 
                   c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email, 
                   tec.nome as tecnico_nome
        ";
        $joins = "
            FROM tickets t 
            JOIN users c ON t.cliente_id = c.id
            LEFT JOIN users tec ON t.tecnico_id = tec.id
        ";

        if ($this->hasTicketColumn('programador_id')) {
            $select .= ", prog.nome as programador_nome";
            $joins .= " LEFT JOIN users prog ON t.programador_id = prog.id";
        }

        if ($this->hasTicketColumn('engenheiro_id')) {
            $select .= ", eng.nome as engenheiro_nome";
            $joins .= " LEFT JOIN users eng ON t.engenheiro_id = eng.id";
        }

        if ($this->hasTicketColumn('asset_id')) {
            $select .= ", a.nome_equipamento as asset_nome, a.tag_patrimonio as asset_tag";
            $joins .= " LEFT JOIN assets a ON t.asset_id = a.id";
        }

        if ($this->hasTicketColumn('os_id')) {
            $select .= ", o.codigo_os as os_codigo";
            $joins .= " LEFT JOIN os_ordens o ON t.os_id = o.id";
        }

        if ($this->hasTicketColumn('aberto_por_user_id')) {
            $select .= ", ab.nome as aberto_por_nome";
            $joins .= " LEFT JOIN users ab ON t.aberto_por_user_id = ab.id";
        }

        $stmt = $this->db->prepare($select . " " . $joins . " WHERE t.id = :id");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Atualiza dados avançados do chamado pela Equipe Interna (Atribuição, ITSM, Patrimônio/OS, Valores, Pagamento)
     */
    public function atualizarChamadoAdmin($id, $dados) {
        $updatableColumns = [
            'tecnico_id',
            'programador_id',
            'engenheiro_id',
            'status',
            'prioridade',
            'categoria',
            'solicitante_nome',
            'tipo_servico',
            'atendimento',
            'asset_id',
            'os_id',
            'relatorio_final',
            'valor_pecas',
            'valor_mao_obra',
            'valor_servico',
            'forma_pagamento',
            'autorizado_por',
            'requisitos_solicitacao',
            'criterios_aceite'
        ];

        $sets = [];
        $params = [':id' => (int)$id];

        foreach ($updatableColumns as $column) {
            if (array_key_exists($column, $dados) && $this->hasTicketColumn($column)) {
                $sets[] = $column . ' = :' . $column;
                $params[':' . $column] = $dados[$column];
            }
        }

        if (($dados['status'] ?? null) === 'finalizado' && $this->hasTicketColumn('closed_at')) {
            $sets[] = "closed_at = NOW()";
        }

        if (isset($dados['data_autorizacao']) && $this->hasTicketColumn('data_autorizacao')) {
            $sets[] = "data_autorizacao = :data_autorizacao";
            $params[':data_autorizacao'] = $dados['data_autorizacao'];
        }

        if (empty($sets)) {
            return false;
        }

        $query = "UPDATE tickets SET " . implode(', ', $sets) . " WHERE id = :id";
        $stmt = $this->db->prepare($query);

        return $stmt->execute($params);
    }

    /**
     * Registra um evento na linha do tempo de atendimento do chamado (ticket_historico).
     */
    public function addHistory(
        int $ticketId,
        ?int $userId,
        string $autorNome,
        string $tipoEvento,
        string $mensagem,
        ?string $statusAnterior = null,
        ?string $statusNovo = null
    ): bool {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO ticket_historico (ticket_id, user_id, acao, status_anterior, status_novo, comentario)
                VALUES (:tid, :uid, :acao, :st_ant, :st_nov, :msg)
            ");
            $stmt->bindValue(':tid', $ticketId, PDO::PARAM_INT);
            $stmt->bindValue(':uid', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':acao', $tipoEvento);
            $stmt->bindValue(':st_ant', $statusAnterior, $statusAnterior === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':st_nov', $statusNovo, $statusNovo === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':msg', $mensagem);
            return $stmt->execute();
        } catch (\Throwable $e) {
            error_log('[ChamadoModel::addHistory] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retorna o histórico completo de atendimento de um chamado.
     */
    public function getHistory(int $ticketId): array {
        try {
            $stmt = $this->db->prepare("
                SELECT h.*,
                       COALESCE(u.nome, 'Equipe DevSolutio') AS autor_nome,
                       h.acao AS tipo_evento,
                       h.comentario AS mensagem
                FROM ticket_historico h
                LEFT JOIN users u ON u.id = h.user_id
                WHERE h.ticket_id = :tid
                ORDER BY h.created_at DESC, h.id DESC
            ");
            $stmt->bindValue(':tid', $ticketId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            error_log('[ChamadoModel::getHistory] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retorna as Ordens de Serviço (os_ordens) de um cliente para vinculação ao chamado ITSM.
     */
    public function getOrdersByClient(int $clienteId): array {
        try {
            $stmt = $this->db->prepare("
                SELECT id, codigo_os, marca, modelo, status
                FROM os_ordens
                WHERE cliente_id = :cid
                ORDER BY id DESC
                LIMIT 50
            ");
            $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Exclui um chamado do sistema
     */
    public function deleteTicket($id) {
        $stmt = $this->db->prepare("DELETE FROM tickets WHERE id = :id");
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    /**
     * Busca todas as mídias de um chamado
     */
    public function getMediaByTicket($ticket_id) {
        $stmt = $this->db->prepare("SELECT * FROM ticket_media WHERE ticket_id = :ticket_id ORDER BY created_at ASC");
        $stmt->bindParam(':ticket_id', $ticket_id);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Atribui um chamado a um técnico e muda status para andamento
     */
    public function assumirChamado($ticket_id, $tecnico_id) {
        $stmt = $this->db->prepare("
            UPDATE tickets SET tecnico_id = :tecnico_id, status = 'andamento' 
            WHERE id = :ticket_id
        ");
        $stmt->bindParam(':ticket_id', $ticket_id);
        $stmt->bindParam(':tecnico_id', $tecnico_id);
        return $stmt->execute();
    }

    /**
     * Atualiza dados da triagem/atendimento do chamado
     */
    public function atualizarTriagem($ticket_id, $atendimento, $status, $relatorio) {
        // Se o status mudar para finalizado e a coluna existir, registramos a hora de fechamento.
        if ($status === 'finalizado' && $this->hasTicketColumn('closed_at')) {
            $stmt = $this->db->prepare("
                UPDATE tickets 
                SET atendimento = :atendimento, status = :status, relatorio_final = :relatorio, closed_at = NOW() 
                WHERE id = :ticket_id
            ");
        } else {
            $stmt = $this->db->prepare("
                UPDATE tickets 
                SET atendimento = :atendimento, status = :status, relatorio_final = :relatorio 
                WHERE id = :ticket_id
            ");
        }
        
        $stmt->bindParam(':ticket_id', $ticket_id);
        $stmt->bindParam(':atendimento', $atendimento);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':relatorio', $relatorio);
        return $stmt->execute();
    }

    private function hasTicketColumn($columnName) {
        if ($this->ticketColumns === null) {
            $stmt = $this->db->query("SHOW COLUMNS FROM tickets");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $this->ticketColumns = array_fill_keys($columns, true);
        }

        return isset($this->ticketColumns[$columnName]);
    }
}
