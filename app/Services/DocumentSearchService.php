<?php
declare(strict_types=1);

namespace app\Services;

use Config\Database;
use PDO;
use Throwable;

/**
 * Busca global 360º por CPF ou CNPJ (com ou sem máscara) em todo o sistema DevSolutio.
 * Retorna o dossiê completo de clientes (e subcontas/funcionários vinculados) e fornecedores,
 * consolidando contratos, notas fiscais, orçamentos, vendas, serviços avulsos, chamados ITSM,
 * ordens de serviço (OS), projetos de marketing, engenharia de software, patrimônio,
 * valores a receber (com juros legais/negociação), lançamentos contábeis e notificações.
 */
final class DocumentSearchService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public static function formatDocumento(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string)$raw);
        if (strlen($digits) === 11) {
            return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
        }
        if (strlen($digits) === 14) {
            return substr($digits, 0, 2) . '.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3) . '/' . substr($digits, 8, 4) . '-' . substr($digits, 12, 2);
        }
        return trim((string)$raw);
    }

    /**
     * Executa busca por CPF, CNPJ (com ou sem pontuação) ou nome/razão social.
     */
    public function buscar(string $termo): array
    {
        $termoTrim = trim($termo);
        $digits = preg_replace('/\D+/', '', $termoTrim);

        $resultado = [
            'termo'        => $termoTrim,
            'digits'       => $digits,
            'dossies'      => [],
            'fornecedores' => [],
            'total_itens'  => 0,
        ];

        if ($termoTrim === '' || (strlen($digits) < 3 && mb_strlen($termoTrim) < 2)) {
            return $resultado;
        }

        // 1. Busca usuários/clientes (por CPF/CNPJ normalizado; se não houver dígitos suficientes, busca também por nome/razão/email)
        $matchedUsers = $this->findUsersByDocumentOrTerm($termoTrim, $digits);

        // Consolida titulares (se o CPF buscado for de uma subconta/funcionário, inclui o titular PJ e destaca a subconta)
        $titularesMap = [];
        $subcontaMatchMap = [];

        foreach ($matchedUsers as $u) {
            $uid = (int)$u['id'];
            $parentId = !empty($u['parent_client_id']) ? (int)$u['parent_client_id'] : 0;

            if ($parentId > 0) {
                $subcontaMatchMap[$parentId][] = $u;
                if (!isset($titularesMap[$parentId])) {
                    $parent = $this->fetchUserById($parentId);
                    if ($parent) {
                        $titularesMap[$parentId] = $parent;
                    } else {
                        $titularesMap[$uid] = $u;
                    }
                }
            } else {
                $titularesMap[$uid] = $u;
            }
        }

        foreach ($titularesMap as $clienteId => $cliente) {
            $dossie = $this->montarDossieCliente($cliente, $subcontaMatchMap[$clienteId] ?? []);
            $resultado['dossies'][] = $dossie;
            $resultado['total_itens'] += (int)$dossie['totais']['registros_vinculados'];
        }

        // 2. Busca também Fornecedores por CNPJ/nome
        $resultado['fornecedores'] = $this->findSuppliers($termoTrim, $digits);
        $resultado['total_itens'] += count($resultado['fornecedores']);

        return $resultado;
    }

    private function findUsersByDocumentOrTerm(string $termo, string $digits): array
    {
        $normExpr = "REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(cpf_cnpj, ''), '.', ''), '-', ''), '/', ''), ' ', '')";
        $conditions = [];
        $params = [];

        if (strlen($digits) >= 3) {
            // Prioriza match exato ou por substring de dígitos no CPF/CNPJ
            $conditions[] = "{$normExpr} = :digits_exact";
            $conditions[] = "{$normExpr} LIKE :digits_like";
            $params[':digits_exact'] = $digits;
            $params[':digits_like'] = '%' . $digits . '%';
        }

        // Se o usuário digitou letras (ou além dos dígitos), permite buscar também por nome, nome fantasia ou e-mail
        if (preg_match('/[A-Za-zÀ-ÿ]/u', $termo)) {
            $conditions[] = 'nome LIKE :termo_like';
            $conditions[] = 'nome_fantasia LIKE :termo_like';
            $conditions[] = 'email LIKE :termo_like';
            $params[':termo_like'] = '%' . $termo . '%';
        }

        if (empty($conditions)) {
            return [];
        }

        $sql = "
            SELECT *
            FROM users
            WHERE deleted_at IS NULL
              AND (" . implode(' OR ', $conditions) . ")
            ORDER BY
                CASE WHEN {$normExpr} = :order_exact THEN 0 ELSE 1 END,
                CASE WHEN perfil = 'cliente' THEN 0 ELSE 1 END,
                nome ASC
            LIMIT 15
        ";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':order_exact', $digits !== '' ? $digits : $termo);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function fetchUserById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function findSuppliers(string $termo, string $digits): array
    {
        try {
            $normExpr = "REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(s.cnpj, ''), '.', ''), '-', ''), '/', ''), ' ', '')";
            $conditions = [];
            $params = [];

            if (strlen($digits) >= 3) {
                $conditions[] = "{$normExpr} = :d_exact";
                $conditions[] = "{$normExpr} LIKE :d_like";
                $params[':d_exact'] = $digits;
                $params[':d_like'] = '%' . $digits . '%';
            }
            if (preg_match('/[A-Za-zÀ-ÿ]/u', $termo)) {
                $conditions[] = 's.nome LIKE :t_like';
                $params[':t_like'] = '%' . $termo . '%';
            }
            if (empty($conditions)) {
                return [];
            }

            $stmt = $this->db->prepare("
                SELECT s.*,
                       (SELECT COUNT(*) FROM assets a WHERE a.fornecedor_id = s.id) AS total_ativos
                FROM suppliers s
                WHERE " . implode(' OR ', $conditions) . "
                ORDER BY s.nome ASC
                LIMIT 10
            ");
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            error_log('[DocumentSearchService::findSuppliers] ' . $e->getMessage());
            return [];
        }
    }

    private function montarDossieCliente(array $cliente, array $subcontasEncontradas = []): array
    {
        $cid = (int)$cliente['id'];

        $subcontas = $this->safeFetchAll(
            'SELECT id, nome, email, cpf_cnpj, telefone, ativo, created_at FROM users WHERE parent_client_id = :cid AND deleted_at IS NULL ORDER BY nome ASC',
            [':cid' => $cid]
        );
        $contratos = $this->safeFetchAll(
            'SELECT * FROM contracts WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $notas = $this->safeFetchAll(
            'SELECT * FROM invoices WHERE cliente_id = :cid ORDER BY data_emissao DESC, id DESC',
            [':cid' => $cid]
        );
        $orcamentos = $this->safeFetchAll(
            'SELECT * FROM budgets WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $vendas = $this->safeFetchAll(
            'SELECT * FROM vendas WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $avulsos = $this->safeFetchAll(
            'SELECT * FROM avulso_services WHERE cliente_id = :cid ORDER BY data_servico DESC, id DESC',
            [':cid' => $cid]
        );
        $chamados = $this->safeFetchAll(
            'SELECT * FROM tickets WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $ordensServico = $this->safeFetchAll(
            'SELECT * FROM os_ordens WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $marketing = $this->safeFetchAll(
            'SELECT * FROM mkt_projetos WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $projetosSoftware = $this->safeFetchAll(
            'SELECT * FROM projetos_software WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $estruturaRede = $this->safeFetchAll(
            'SELECT * FROM rede_projetos_os WHERE cliente_id = :cid ORDER BY created_at DESC, id DESC',
            [':cid' => $cid]
        );
        $patrimonio = $this->safeFetchAll(
            'SELECT a.*, s.nome AS fornecedor_nome FROM assets a LEFT JOIN suppliers s ON s.id = a.fornecedor_id WHERE a.cliente_id = :cid ORDER BY a.created_at DESC, a.id DESC',
            [':cid' => $cid]
        );
        $lancamentosContabeis = $this->safeFetchAll(
            'SELECT * FROM financeiro_contabil WHERE cliente_fornecedor_id = :cid ORDER BY data_vencimento DESC, id DESC LIMIT 30',
            [':cid' => $cid]
        );
        $notificacoes = $this->safeFetchAll(
            'SELECT * FROM notificacoes_log WHERE destinatario_user_id = :cid ORDER BY enviado_em DESC, id DESC LIMIT 15',
            [':cid' => $cid]
        );

        // Consolida recebíveis do cliente (com juros legais/isenção atualizados!)
        $recebiveis = [];
        $recebiveisResumo = [
            'total_pendente' => 0.0,
            'qtd_pendente'   => 0,
            'total_vencido'  => 0.0,
            'qtd_vencido'    => 0,
            'total_pago'     => 0.0,
            'qtd_pago'       => 0,
        ];
        try {
            $recSvc = new ReceivablesService($this->db);
            $recData = $recSvc->listarRecebiveis(['cliente_id' => $cid, 'status' => 'todos']);
            $recebiveis = $recData['itens'];
            $recebiveisResumo = $recData['resumo'];
        } catch (Throwable $e) {
            error_log('[DocumentSearchService::recebiveis] ' . $e->getMessage());
        }

        $totalRegistros = count($contratos)
            + count($notas)
            + count($orcamentos)
            + count($vendas)
            + count($avulsos)
            + count($chamados)
            + count($ordensServico)
            + count($marketing)
            + count($projetosSoftware)
            + count($estruturaRede)
            + count($patrimonio)
            + count($recebiveis);

        return [
            'cliente'                => $cliente,
            'documento_formatado'    => self::formatDocumento($cliente['cpf_cnpj'] ?? ''),
            'subcontas'              => $subcontas,
            'subcontas_encontradas'  => $subcontasEncontradas,
            'recebiveis'             => $recebiveis,
            'recebiveis_resumo'      => $recebiveisResumo,
            'contratos'              => $contratos,
            'notas'                  => $notas,
            'orcamentos'             => $orcamentos,
            'vendas'                 => $vendas,
            'avulsos'                => $avulsos,
            'chamados'               => $chamados,
            'ordens_servico'         => $ordensServico,
            'marketing'              => $marketing,
            'projetos_software'      => $projetosSoftware,
            'estrutura_rede'         => $estruturaRede,
            'patrimonio'             => $patrimonio,
            'lancamentos_contabeis'  => $lancamentosContabeis,
            'notificacoes'           => $notificacoes,
            'totais'                 => [
                'registros_vinculados' => $totalRegistros,
                'contratos'            => count($contratos),
                'notas'                => count($notas),
                'orcamentos'           => count($orcamentos),
                'vendas'               => count($vendas),
                'avulsos'              => count($avulsos),
                'chamados'             => count($chamados),
                'ordens_servico'       => count($ordensServico),
                'marketing'            => count($marketing),
                'projetos_software'    => count($projetosSoftware),
                'estrutura_rede'       => count($estruturaRede),
                'patrimonio'           => count($patrimonio),
                'recebiveis_abertos'   => (int)($recebiveisResumo['qtd_pendente'] ?? 0),
                'valor_em_aberto'      => (float)($recebiveisResumo['total_pendente'] ?? 0),
                'valor_pago'           => (float)($recebiveisResumo['total_pago'] ?? 0),
            ],
        ];
    }

    private function safeFetchAll(string $sql, array $params): array
    {
        try {
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            error_log('[DocumentSearchService::safeFetchAll] ' . $e->getMessage());
            return [];
        }
    }
}
