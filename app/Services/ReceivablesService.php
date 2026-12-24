<?php
declare(strict_types=1);

namespace app\Services;

use Config\Database;
use Modules\Pagamentos\Services\PagamentoService;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Serviço unificado de Valores a Receber da DevSolutio.
 * Consolida pendências de Contratos, Orçamentos, Vendas, Serviços Avulsos,
 * Ordens de Serviço (OS), Projetos de Marketing, Cobranças MP e Lançamentos Contábeis,
 * com suporte a baixa manual (recebimento por outra plataforma) e detalhamento completo para o Portal do Cliente.
 */
final class ReceivablesService
{
    private PDO $db;

    public const PLATAFORMAS_BAIXA = [
        'PIX Direto (Banco)'             => 'PIX Direto (Conta Bancária)',
        'Transferência / TED / DOC'      => 'Transferência Bancária / TED / DOC',
        'Cartão / Maquininha Externa'    => 'Cartão / Maquininha Externa',
        'Dinheiro / Espécie'             => 'Dinheiro / Espécie',
        'Mercado Pago (Link / Externo)'  => 'Mercado Pago (Externo / Manual)',
        'Outra Plataforma'               => 'Outra Plataforma',
    ];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Lista todos os recebíveis consolidados sem duplicidade entre mp_pagamentos, módulos e contábil.
     */
    public function listarRecebiveis(array $filtros = []): array
    {
        $clienteFiltro = isset($filtros['cliente_id']) && (int)$filtros['cliente_id'] > 0
            ? (int)$filtros['cliente_id']
            : null;
        $origemFiltro = trim((string)($filtros['origem'] ?? ''));
        $statusFiltro = trim((string)($filtros['status'] ?? 'pendente'));
        if (!in_array($statusFiltro, ['pendente', 'pago', 'todos'], true)) {
            $statusFiltro = 'pendente';
        }
        $busca = mb_strtolower(trim((string)($filtros['busca'] ?? '')));
        $apenasAprovadosCliente = !empty($filtros['apenas_aprovados_cliente']);
        $competenciaAtual = date('Y-m');
        $hoje = date('Y-m-d');

        $itens = [];
        $coveredMpByOrigem = [];
        $coveredMpById = [];
        $coveredContabilIds = [];

        // 1. Cobranças em mp_pagamentos (fonte principal de cobranças geradas)
        try {
            $sql = "
                SELECT p.*, u.nome AS cliente_nome, u.email AS cliente_email, u.telefone AS cliente_telefone
                FROM mp_pagamentos p
                LEFT JOIN users u ON u.id = p.cliente_id
                WHERE p.status NOT IN ('cancelado', 'estornado')
            ";
            $params = [];
            if ($clienteFiltro !== null) {
                $sql .= ' AND p.cliente_id = :cid';
                $params[':cid'] = $clienteFiltro;
            }
            $sql .= ' ORDER BY p.vencimento ASC, p.id DESC';
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, PDO::PARAM_INT);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll();

            foreach ($rows as $r) {
                $mpId = (int)$r['id'];
                $coveredMpById[$mpId] = true;
                if (!empty($r['financeiro_contabil_id'])) {
                    $coveredContabilIds[(int)$r['financeiro_contabil_id']] = true;
                }

                $oTipo = (string)($r['origem_tipo'] ?? 'avulso');
                $oId = !empty($r['origem_id']) ? (int)$r['origem_id'] : 0;
                $comp = (string)($r['competencia'] ?? '');
                if ($oId > 0) {
                    $coveredMpByOrigem[$oTipo . ':' . $oId] = (string)$r['status'];
                    if ($oTipo === 'servico_avulso') {
                        $coveredMpByOrigem['avulso:' . $oId] = (string)$r['status'];
                    }
                    if ($comp !== '') {
                        $coveredMpByOrigem[$oTipo . ':' . $oId . ':' . $comp] = (string)$r['status'];
                    }
                }

                $isPaid = ($r['status'] ?? '') === 'pago';
                $venc = (string)($r['vencimento'] ?? $hoje);
                $st = $isPaid ? 'pago' : ($venc < $hoje ? 'vencido' : (string)$r['status']);

                [$grupo, $origemLabel, $adminUrl] = $this->mapOrigemMp($oTipo, $oId, $mpId);
                $tituloCurto = $this->buildTituloCurtoMp($oTipo, $oId, $mpId, $comp);

                $valorBase = isset($r['valor_original']) && $r['valor_original'] !== null
                    ? (float)$r['valor_original']
                    : (float)$r['valor'];

                $itens[] = [
                    'uid'                  => 'mp_pagamento:' . $mpId,
                    'entidade'             => 'mp_pagamento',
                    'entidade_id'          => $mpId,
                    'origem_grupo'         => $grupo,
                    'origem_label'         => $origemLabel,
                    'titulo_curto'         => $tituloCurto,
                    'descricao'            => (string)($r['descricao'] ?? $tituloCurto),
                    'cliente_id'           => (int)$r['cliente_id'],
                    'cliente_nome'         => (string)($r['cliente_nome'] ?? 'Cliente #' . (int)$r['cliente_id']),
                    'valor_original'       => $valorBase,
                    'valor'                => (float)$r['valor'],
                    'vencimento'           => $venc,
                    'status'               => $st,
                    'status_label'         => $this->statusLabel($st),
                    'pago_em'              => $r['pago_em'] ?? null,
                    'forma_pagamento'      => (string)($r['baixa_plataforma'] ?: ($r['payment_method_id'] ?: '')),
                    'baixa_observacao'     => $r['baixa_observacao'] ?? null,
                    'juros_isentos'        => !empty($r['juros_isentos']),
                    'juros_isentos_motivo' => $r['juros_isentos_motivo'] ?? null,
                    'valor_multa'          => (float)($r['valor_multa'] ?? 0),
                    'valor_juros'          => (float)($r['valor_juros'] ?? 0),
                    'dias_atraso'          => (int)($r['dias_atraso'] ?? 0),
                    'mp_pagamento_id'      => $mpId,
                    'origem_tipo'          => $oTipo,
                    'origem_id'            => $oId,
                    'competencia'          => $comp !== '' ? $comp : null,
                    'external_ref'         => (string)($r['external_reference'] ?? ''),
                    'admin_url'            => $adminUrl,
                    'pode_baixar'          => !$isPaid,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] mp_pagamentos: ' . $e->getMessage());
        }

        // 2. Contratos Ativos sem cobrança gerada/paga na competência atual
        try {
            $sql = "
                SELECT c.*, u.nome AS cliente_nome
                FROM contracts c
                LEFT JOIN users u ON u.id = c.cliente_id
                WHERE COALESCE(c.status, 'ativo') = 'ativo' AND c.valor_mensal > 0
            ";
            if ($clienteFiltro !== null) {
                $sql .= ' AND c.cliente_id = :cid';
            }
            $stmt = $this->db->prepare($sql);
            if ($clienteFiltro !== null) {
                $stmt->bindValue(':cid', $clienteFiltro, PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll() as $c) {
                $cid = (int)$c['id'];
                if (isset($coveredMpByOrigem['contrato:' . $cid . ':' . $competenciaAtual])) {
                    continue;
                }
                $dia = max(1, min(28, (int)($c['dia_vencimento'] ?? 10)));
                $venc = $competenciaAtual . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);
                $st = $venc < $hoje ? 'vencido' : 'pendente';
                $desc = 'Mensalidade Contrato #' . $cid . ' (' . date('m/Y') . ')';
                if (!empty($c['objeto_contrato'])) {
                    $desc .= ' — ' . trim((string)$c['objeto_contrato']);
                }

                $itens[] = [
                    'uid'              => 'contrato:' . $cid,
                    'entidade'         => 'contrato',
                    'entidade_id'      => $cid,
                    'origem_grupo'     => 'contrato',
                    'origem_label'     => 'Contrato',
                    'titulo_curto'     => 'Contrato #' . $cid . ' · Mensalidade ' . date('m/Y'),
                    'descricao'        => $desc,
                    'cliente_id'       => (int)$c['cliente_id'],
                    'cliente_nome'     => (string)($c['cliente_nome'] ?? 'Cliente #' . (int)$c['cliente_id']),
                    'valor'            => (float)$c['valor_mensal'],
                    'vencimento'       => $venc,
                    'status'           => $st,
                    'status_label'     => $this->statusLabel($st),
                    'pago_em'          => null,
                    'forma_pagamento'  => '',
                    'baixa_observacao' => null,
                    'mp_pagamento_id'  => null,
                    'origem_tipo'      => 'contrato',
                    'origem_id'        => $cid,
                    'competencia'      => $competenciaAtual,
                    'external_ref'     => 'CTR-' . $cid . '-' . $competenciaAtual,
                    'admin_url'        => '/admin/editarContrato/' . $cid,
                    'pode_baixar'      => true,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] contracts: ' . $e->getMessage());
        }

        // 3. Orçamentos (pendentes ou aprovados em aberto / Pagar Depois) sem cobrança ativa já listada
        try {
            $statusIn = $apenasAprovadosCliente ? "('aprovado')" : "('pendente', 'aprovado')";
            $sql = "
                SELECT b.*, u.nome AS cliente_nome
                FROM budgets b
                LEFT JOIN users u ON u.id = b.cliente_id
                WHERE b.status IN {$statusIn} AND b.valor_total > 0 AND COALESCE(b.pago, 0) = 0
            ";
            if ($clienteFiltro !== null) {
                $sql .= ' AND b.cliente_id = :cid';
            }
            $stmt = $this->db->prepare($sql);
            if ($clienteFiltro !== null) {
                $stmt->bindValue(':cid', $clienteFiltro, PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll() as $b) {
                $bid = (int)$b['id'];
                $mpRef = !empty($b['mp_pagamento_id']) ? (int)$b['mp_pagamento_id'] : 0;
                if (($mpRef > 0 && isset($coveredMpById[$mpRef])) || isset($coveredMpByOrigem['orcamento:' . $bid])) {
                    continue;
                }
                $venc = !empty($b['data_validade']) ? (string)$b['data_validade'] : date('Y-m-d', strtotime((string)($b['created_at'] ?? 'now')));
                $st = $venc < $hoje ? 'vencido' : 'pendente';
                $tagSub = ($b['status'] === 'pendente')
                    ? 'Aguardando Aprovação'
                    : (!empty($b['pagar_depois']) ? 'Aprovado · Pagar Depois' : 'Aprovado · Em Aberto');

                $itens[] = [
                    'uid'              => 'orcamento:' . $bid,
                    'entidade'         => 'orcamento',
                    'entidade_id'      => $bid,
                    'origem_grupo'     => 'orcamento',
                    'origem_label'     => 'Orçamento',
                    'titulo_curto'     => 'Orçamento #' . $bid . ' · ' . $tagSub,
                    'descricao'        => trim((string)($b['titulo'] ?? '')) . (!empty($b['descricao']) ? "\n" . (string)$b['descricao'] : ''),
                    'cliente_id'       => (int)$b['cliente_id'],
                    'cliente_nome'     => (string)($b['cliente_nome'] ?? 'Cliente #' . (int)$b['cliente_id']),
                    'valor'            => (float)$b['valor_total'],
                    'vencimento'       => $venc,
                    'status'           => $st,
                    'status_label'     => $tagSub,
                    'pago_em'          => null,
                    'forma_pagamento'  => '',
                    'baixa_observacao' => null,
                    'mp_pagamento_id'  => null,
                    'origem_tipo'      => 'orcamento',
                    'origem_id'        => $bid,
                    'competencia'      => null,
                    'external_ref'     => 'ORC-' . $bid,
                    'admin_url'        => '/admin/editarOrcamento/' . $bid,
                    'pode_baixar'      => true,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] budgets: ' . $e->getMessage());
        }

        // 4. Vendas (orçamento ou aprovadas / Pagar Depois) ainda não pagas
        try {
            $statusIn = $apenasAprovadosCliente ? "('aprovada')" : "('orcamento', 'aprovada')";
            $sql = "
                SELECT v.*, u.nome AS cliente_nome
                FROM vendas v
                LEFT JOIN users u ON u.id = v.cliente_id
                WHERE v.status IN {$statusIn} AND v.valor_total > 0
            ";
            if ($clienteFiltro !== null) {
                $sql .= ' AND v.cliente_id = :cid';
            }
            $stmt = $this->db->prepare($sql);
            if ($clienteFiltro !== null) {
                $stmt->bindValue(':cid', $clienteFiltro, PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll() as $v) {
                $vid = (int)$v['id'];
                $mpRef = !empty($v['mp_pagamento_id']) ? (int)$v['mp_pagamento_id'] : 0;
                if (($mpRef > 0 && isset($coveredMpById[$mpRef])) || isset($coveredMpByOrigem['venda:' . $vid])) {
                    continue;
                }
                $venc = date('Y-m-d', strtotime((string)($v['created_at'] ?? 'now')));
                $st = 'pendente';
                $tagSub = $v['status'] === 'orcamento'
                    ? 'Proposta de Venda'
                    : (!empty($v['pagar_depois']) ? 'Aprovada · Pagar Depois' : 'Aprovada · Em Aberto');

                $itens[] = [
                    'uid'              => 'venda:' . $vid,
                    'entidade'         => 'venda',
                    'entidade_id'      => $vid,
                    'origem_grupo'     => 'venda',
                    'origem_label'     => 'Venda',
                    'titulo_curto'     => 'Venda ' . (string)$v['codigo_venda'],
                    'descricao'        => 'Venda ' . (string)$v['codigo_venda'] . (!empty($v['observacoes']) ? ' — ' . (string)$v['observacoes'] : ''),
                    'cliente_id'       => (int)$v['cliente_id'],
                    'cliente_nome'     => (string)($v['cliente_nome'] ?? 'Cliente #' . (int)$v['cliente_id']),
                    'valor'            => (float)$v['valor_total'],
                    'vencimento'       => $venc,
                    'status'           => $st,
                    'status_label'     => $tagSub,
                    'pago_em'          => null,
                    'forma_pagamento'  => (string)($v['forma_pagamento'] ?? ''),
                    'baixa_observacao' => null,
                    'mp_pagamento_id'  => null,
                    'origem_tipo'      => 'venda',
                    'origem_id'        => $vid,
                    'competencia'      => null,
                    'external_ref'     => (string)$v['codigo_venda'],
                    'admin_url'        => '/m/vendas/ver/' . $vid,
                    'pode_baixar'      => true,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] vendas: ' . $e->getMessage());
        }

        // 5. Serviços Avulsos em aberto
        try {
            $sql = "
                SELECT a.*, u.nome AS cliente_nome
                FROM avulso_services a
                LEFT JOIN users u ON u.id = a.cliente_id
                WHERE a.status = 'pendente' AND a.valor > 0
            ";
            if ($apenasAprovadosCliente) {
                $sql .= ' AND (a.aprovado_em IS NOT NULL OR a.pagar_depois = 1)';
            }
            if ($clienteFiltro !== null) {
                $sql .= ' AND a.cliente_id = :cid';
            }
            $stmt = $this->db->prepare($sql);
            if ($clienteFiltro !== null) {
                $stmt->bindValue(':cid', $clienteFiltro, PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll() as $a) {
                $aid = (int)$a['id'];
                $mpRef = !empty($a['mp_pagamento_id']) ? (int)$a['mp_pagamento_id'] : 0;
                if (($mpRef > 0 && isset($coveredMpById[$mpRef]))
                    || isset($coveredMpByOrigem['avulso:' . $aid])
                    || isset($coveredMpByOrigem['servico_avulso:' . $aid])) {
                    continue;
                }
                $venc = !empty($a['data_servico']) ? (string)$a['data_servico'] : $hoje;
                $st = $venc < $hoje ? 'vencido' : 'pendente';

                $itens[] = [
                    'uid'              => 'avulso:' . $aid,
                    'entidade'         => 'avulso',
                    'entidade_id'      => $aid,
                    'origem_grupo'     => 'avulso',
                    'origem_label'     => 'Serviço Avulso',
                    'titulo_curto'     => 'Serviço Avulso #' . $aid,
                    'descricao'        => (string)($a['descricao'] ?? 'Serviço Avulso #' . $aid),
                    'cliente_id'       => (int)$a['cliente_id'],
                    'cliente_nome'     => (string)($a['cliente_nome'] ?? 'Cliente #' . (int)$a['cliente_id']),
                    'valor'            => (float)$a['valor'],
                    'vencimento'       => $venc,
                    'status'           => $st,
                    'status_label'     => !empty($a['pagar_depois']) ? 'Pagar Depois' : $this->statusLabel($st),
                    'pago_em'          => null,
                    'forma_pagamento'  => '',
                    'baixa_observacao' => null,
                    'mp_pagamento_id'  => null,
                    'origem_tipo'      => 'avulso',
                    'origem_id'        => $aid,
                    'competencia'      => null,
                    'external_ref'     => 'AVU-' . $aid,
                    'admin_url'        => '/admin/editarServicoAvulso/' . $aid,
                    'pode_baixar'      => true,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] avulso_services: ' . $e->getMessage());
        }

        // 6. Ordens de Serviço (Assistência Técnica) não pagas com valor > 0
        try {
            $sql = "
                SELECT o.*, u.nome AS cliente_nome
                FROM os_ordens o
                LEFT JOIN users u ON u.id = o.cliente_id
                WHERE COALESCE(o.pago, 0) = 0
                  AND o.valor_total > 0
                  AND o.status <> 'cancelada'
                  AND o.orcamento_status <> 'recusado'
            ";
            if ($apenasAprovadosCliente) {
                $sql .= " AND o.orcamento_status = 'aprovado'";
            }
            if ($clienteFiltro !== null) {
                $sql .= ' AND o.cliente_id = :cid';
            }
            $stmt = $this->db->prepare($sql);
            if ($clienteFiltro !== null) {
                $stmt->bindValue(':cid', $clienteFiltro, PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll() as $o) {
                $oid = (int)$o['id'];
                if (isset($coveredMpByOrigem['os:' . $oid])) {
                    continue;
                }
                $venc = date('Y-m-d', strtotime((string)($o['finalizado_em'] ?: ($o['created_at'] ?? 'now'))));
                $st = 'pendente';

                $itens[] = [
                    'uid'              => 'os:' . $oid,
                    'entidade'         => 'os',
                    'entidade_id'      => $oid,
                    'origem_grupo'     => 'os',
                    'origem_label'     => 'Ordem de Serviço',
                    'titulo_curto'     => 'OS ' . (string)$o['codigo_os'],
                    'descricao'        => 'OS ' . (string)$o['codigo_os'] . ' — ' . trim((string)$o['marca'] . ' ' . (string)$o['modelo']) . (!empty($o['descricao_servico']) ? ' · ' . (string)$o['descricao_servico'] : ''),
                    'cliente_id'       => (int)$o['cliente_id'],
                    'cliente_nome'     => (string)($o['cliente_nome'] ?? 'Cliente #' . (int)$o['cliente_id']),
                    'valor'            => (float)$o['valor_total'],
                    'vencimento'       => $venc,
                    'status'           => $st,
                    'status_label'     => 'Em Aberto',
                    'pago_em'          => null,
                    'forma_pagamento'  => '',
                    'baixa_observacao' => null,
                    'mp_pagamento_id'  => null,
                    'origem_tipo'      => 'os',
                    'origem_id'        => $oid,
                    'competencia'      => null,
                    'external_ref'     => (string)$o['codigo_os'],
                    'admin_url'        => '/m/assistencia-tecnica/ver/' . $oid,
                    'pode_baixar'      => true,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] os_ordens: ' . $e->getMessage());
        }

        // 7. Projetos de Marketing Digital ativos com valor DevSolutio a receber
        try {
            $sql = "
                SELECT m.*, u.nome AS cliente_nome
                FROM mkt_projetos m
                LEFT JOIN users u ON u.id = m.cliente_id
                WHERE m.status IN ('aprovado', 'em_andamento')
                  AND (COALESCE(m.valor_devsolutio, 0) > 0 OR m.valor > 0)
            ";
            if ($clienteFiltro !== null) {
                $sql .= ' AND m.cliente_id = :cid';
            }
            $stmt = $this->db->prepare($sql);
            if ($clienteFiltro !== null) {
                $stmt->bindValue(':cid', $clienteFiltro, PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll() as $m) {
                $mid = (int)$m['id'];
                $isMensal = ($m['tipo_cobranca'] ?? 'mensal') === 'mensal';
                if ($isMensal && isset($coveredMpByOrigem['marketing_mensalidade:' . $mid . ':' . $competenciaAtual])) {
                    continue;
                }
                if (!$isMensal && isset($coveredMpByOrigem['marketing_mensalidade:' . $mid])) {
                    continue;
                }
                $valorCobrar = (float)($m['valor_devsolutio'] ?? 0) > 0 ? (float)$m['valor_devsolutio'] : (float)$m['valor'];
                $dia = max(1, min(28, (int)($m['dia_vencimento'] ?? 10)));
                $venc = $competenciaAtual . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);
                $st = $venc < $hoje ? 'vencido' : 'pendente';

                $itens[] = [
                    'uid'              => 'marketing:' . $mid,
                    'entidade'         => 'marketing',
                    'entidade_id'      => $mid,
                    'origem_grupo'     => 'marketing',
                    'origem_label'     => 'Marketing Digital',
                    'titulo_curto'     => 'Marketing #' . $mid . ($isMensal ? ' · Mensalidade ' . date('m/Y') : ' · Projeto'),
                    'descricao'        => (string)$m['titulo'] . ($isMensal ? ' (' . date('m/Y') . ')' : ''),
                    'cliente_id'       => (int)$m['cliente_id'],
                    'cliente_nome'     => (string)($m['cliente_nome'] ?? 'Cliente #' . (int)$m['cliente_id']),
                    'valor'            => $valorCobrar,
                    'vencimento'       => $venc,
                    'status'           => $st,
                    'status_label'     => $this->statusLabel($st),
                    'pago_em'          => null,
                    'forma_pagamento'  => '',
                    'baixa_observacao' => null,
                    'mp_pagamento_id'  => null,
                    'origem_tipo'      => 'marketing_mensalidade',
                    'origem_id'        => $mid,
                    'competencia'      => $isMensal ? $competenciaAtual : null,
                    'external_ref'     => 'MKT-' . $mid . ($isMensal ? '-' . $competenciaAtual : ''),
                    'admin_url'        => '/m/marketing/ver/' . $mid,
                    'pode_baixar'      => true,
                ];
            }
        } catch (Throwable $e) {
            error_log('[ReceivablesService] mkt_projetos: ' . $e->getMessage());
        }

        // 8. Lançamentos Contábeis (receitas manuais) não vinculados a mp_pagamentos
        if ($clienteFiltro === null) {
            try {
                $stmt = $this->db->query("
                    SELECT f.*, u.nome AS cliente_nome
                    FROM financeiro_contabil f
                    LEFT JOIN users u ON u.id = f.cliente_fornecedor_id
                    WHERE f.tipo = 'receita' AND f.status IN ('pendente', 'pago') AND f.valor > 0
                    ORDER BY f.data_vencimento ASC, f.id DESC
                ");
                foreach ($stmt->fetchAll() as $f) {
                    $fid = (int)$f['id'];
                    if (isset($coveredContabilIds[$fid])) {
                        continue;
                    }
                    $isPaid = ($f['status'] ?? '') === 'pago';
                    $venc = (string)($f['data_vencimento'] ?? $hoje);
                    $st = $isPaid ? 'pago' : ($venc < $hoje ? 'vencido' : 'pendente');

                    $itens[] = [
                        'uid'              => 'contabil:' . $fid,
                        'entidade'         => 'contabil',
                        'entidade_id'      => $fid,
                        'origem_grupo'     => 'contabil',
                        'origem_label'     => 'Lançamento Manual',
                        'titulo_curto'         => 'Receita #' . $fid,
                        'descricao'            => (string)$f['descricao'],
                        'cliente_id'           => !empty($f['cliente_fornecedor_id']) ? (int)$f['cliente_fornecedor_id'] : null,
                        'cliente_nome'         => (string)($f['cliente_nome'] ?: 'Receita Avulsa / Sem Cliente'),
                        'valor_original'       => (float)$f['valor'],
                        'valor'                => (float)$f['valor'],
                        'vencimento'           => $venc,
                        'status'               => $st,
                        'status_label'         => $this->statusLabel($st),
                        'pago_em'              => $f['data_pagamento'] ?? null,
                        'forma_pagamento'      => (string)($f['forma_recebimento'] ?? ''),
                        'baixa_observacao'     => $f['observacao_baixa'] ?? null,
                        'juros_isentos'        => !empty($f['juros_isentos']),
                        'juros_isentos_motivo' => $f['juros_isentos_motivo'] ?? null,
                        'mp_pagamento_id'      => null,
                        'origem_tipo'          => 'contabil',
                        'origem_id'            => $fid,
                        'competencia'          => null,
                        'external_ref'         => 'FIN-' . $fid,
                        'admin_url'            => '/admin/contabil#lancamento-' . $fid,
                        'pode_baixar'          => !$isPaid,
                    ];
                }
            } catch (Throwable $e) {
                error_log('[ReceivablesService] financeiro_contabil: ' . $e->getMessage());
            }
        }

        // Aplica cálculo automático de multa e juros legais por dia de atraso em TODOS os itens em aberto
        $lateFeeService = new LateFeeService($this->db);
        foreach ($itens as &$it) {
            $isPaid = ($it['status'] ?? '') === 'pago';
            $valorBase = isset($it['valor_original']) ? (float)$it['valor_original'] : (float)$it['valor'];
            $jurosIsentos = !empty($it['juros_isentos']);

            if ($isPaid) {
                $it['valor_original'] = $valorBase;
                $it['dias_atraso'] = (int)($it['dias_atraso'] ?? 0);
                $it['valor_multa'] = (float)($it['valor_multa'] ?? 0);
                $it['valor_juros'] = (float)($it['valor_juros'] ?? 0);
                $it['total_encargos'] = round($it['valor_multa'] + $it['valor_juros'], 2);
                $it['juros_isentos'] = $jurosIsentos;
                $it['juros_isentos_motivo'] = $it['juros_isentos_motivo'] ?? null;
                continue;
            }

            $calc = $lateFeeService->calcular($valorBase, (string)($it['vencimento'] ?? ''), false, $jurosIsentos, $hoje);
            $it['valor_original']       = $calc['valor_original'];
            $it['dias_atraso']          = $calc['dias_atraso'];
            $it['valor_multa']          = $calc['valor_multa'];
            $it['valor_juros']          = $calc['valor_juros'];
            $it['total_encargos']       = $calc['total_encargos'];
            $it['valor']                = $calc['valor_atualizado'];
            $it['juros_isentos']        = $jurosIsentos;
            $it['juros_isentos_motivo'] = $it['juros_isentos_motivo'] ?? null;
            if ($calc['em_atraso'] && ($it['status'] ?? '') === 'pendente') {
                $it['status'] = 'vencido';
                $it['status_label'] = 'Vencido (' . $calc['dias_atraso'] . 'd)';
            } elseif ($calc['em_atraso'] && ($it['status'] ?? '') === 'vencido') {
                $it['status_label'] = 'Vencido (' . $calc['dias_atraso'] . 'd)';
            }
        }
        unset($it);

        // Calcula resumo global ANTES dos filtros visuais (mas já respeitando filtro de cliente)
        $resumo = [
            'total_pendente'           => 0.0,
            'qtd_pendente'             => 0,
            'total_vencido'            => 0.0,
            'qtd_vencido'              => 0,
            'total_encargos_pendentes' => 0.0,
            'total_pago'               => 0.0,
            'qtd_pago'                 => 0,
            'por_origem'               => [],
        ];

        foreach ($itens as $it) {
            if ($it['status'] === 'pago') {
                $resumo['total_pago'] += $it['valor'];
                $resumo['qtd_pago']++;
            } else {
                $resumo['total_pendente'] += $it['valor'];
                $resumo['qtd_pendente']++;
                $resumo['total_encargos_pendentes'] += (float)($it['total_encargos'] ?? 0);
                if ($it['status'] === 'vencido') {
                    $resumo['total_vencido'] += $it['valor'];
                    $resumo['qtd_vencido']++;
                }
                $g = $it['origem_grupo'];
                if (!isset($resumo['por_origem'][$g])) {
                    $resumo['por_origem'][$g] = ['label' => $it['origem_label'], 'qtd' => 0, 'total' => 0.0];
                }
                $resumo['por_origem'][$g]['qtd']++;
                $resumo['por_origem'][$g]['total'] += $it['valor'];
            }
        }

        // Aplica filtros de status, origem e busca
        $filtrados = array_values(array_filter($itens, static function (array $it) use ($statusFiltro, $origemFiltro, $busca): bool {
            if ($statusFiltro === 'pendente' && $it['status'] === 'pago') {
                return false;
            }
            if ($statusFiltro === 'pago' && $it['status'] !== 'pago') {
                return false;
            }
            if ($origemFiltro !== '' && $it['origem_grupo'] !== $origemFiltro) {
                return false;
            }
            if ($busca !== '') {
                $haystack = mb_strtolower(
                    $it['titulo_curto'] . ' ' . $it['descricao'] . ' ' . $it['cliente_nome'] . ' ' . $it['origem_label'] . ' ' . $it['external_ref']
                );
                if (mb_strpos($haystack, $busca) === false) {
                    return false;
                }
            }
            return true;
        }));

        // Ordena: vencidos primeiro, depois pendentes por vencimento crescente, depois pagos por data decrescente
        usort($filtrados, static function (array $a, array $b): int {
            $order = ['vencido' => 1, 'pendente' => 2, 'em_analise' => 3, 'rejeitado' => 4, 'pago' => 5];
            $oa = $order[$a['status']] ?? 9;
            $ob = $order[$b['status']] ?? 9;
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }
            if ($a['status'] === 'pago') {
                return strcmp((string)($b['pago_em'] ?? $b['vencimento']), (string)($a['pago_em'] ?? $a['vencimento']));
            }
            return strcmp((string)$a['vencimento'], (string)$b['vencimento']);
        });

        return [
            'itens'  => $filtrados,
            'resumo' => $resumo,
        ];
    }

    /**
     * Garante geração automática de mensalidades de contratos com antecedência configurada (padrão 10 dias)
     * e disparo de lembrete ao cliente (com throttle de 1h na sessão quando não forçado).
     */
    public function garantirMensalidadesProximas(bool $forcar = false, ?string $dataRef = null): array
    {
        if (!$forcar && session_status() === PHP_SESSION_ACTIVE) {
            $lastRun = (int)($_SESSION['__last_contract_billing_check'] ?? 0);
            if ((time() - $lastRun) < 3600) {
                return ['skipped' => true, 'created_charges' => 0, 'sent' => 0];
            }
            $_SESSION['__last_contract_billing_check'] = time();
        }

        try {
            $dispatcher = new \Modules\AgenteNotificacoes\Services\NotificacaoDispatcher();
            return $dispatcher->processMonthlyContractsOnly($dataRef);
        } catch (Throwable $e) {
            error_log('[ReceivablesService::garantirMensalidadesProximas] ' . $e->getMessage());
            return ['error' => $e->getMessage(), 'created_charges' => 0, 'sent' => 0];
        }
    }

    /**
     * Retira ou restaura juros/multa de qualquer recebível em atraso (EXCLUSIVO ADMINISTRADOR em negociação).
     */
    public function alternarIsencaoJuros(
        string $entidade,
        int $entidadeId,
        bool $isentar,
        int $adminId,
        ?string $motivo = null,
        ?string $competencia = null
    ): array {
        if ($entidadeId <= 0) {
            throw new RuntimeException('Registro financeiro inválido.');
        }

        $motivoClean = $motivo !== null && trim($motivo) !== '' ? mb_substr(trim($motivo), 0, 255) : 'Negociação autorizada pelo administrador';
        $competencia = ($competencia && preg_match('/^\d{4}-\d{2}$/', $competencia)) ? $competencia : date('Y-m');

        if ($entidade === 'contabil') {
            $stmt = $this->db->prepare("
                UPDATE financeiro_contabil
                SET juros_isentos = :ji,
                    juros_isentos_por = :jpor,
                    juros_isentos_em = :jem,
                    juros_isentos_motivo = :jmot
                WHERE id = :id AND status <> 'pago'
            ");
            $stmt->bindValue(':ji', $isentar ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':jpor', $isentar ? $adminId : null, $isentar ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':jem', $isentar ? date('Y-m-d H:i:s') : null, $isentar ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':jmot', $isentar ? $motivoClean : null, $isentar ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            return [
                'ok'       => true,
                'mensagem' => $isentar
                    ? 'Juros e multa retirados com sucesso para negociação (Receita #' . $entidadeId . ').'
                    : 'Cálculo automático de juros restaurado (Receita #' . $entidadeId . ').',
            ];
        }

        $pagService = new PagamentoService();
        $cobrancaId = $entidade === 'mp_pagamento'
            ? $entidadeId
            : $this->garantirCobrancaParaEntidade($entidade, $entidadeId, $competencia, $pagService);

        $sync = $pagService->alterarIsencaoJuros($cobrancaId, $isentar, $adminId, $motivoClean);
        $valorFmt = 'R$ ' . number_format((float)$sync['calculo']['valor_atualizado'], 2, ',', '.');

        return [
            'ok'          => true,
            'cobranca_id' => $cobrancaId,
            'calculo'     => $sync['calculo'],
            'mensagem'    => $isentar
                ? 'Juros e multa retirados para negociação! Valor atualizado para pagamento: ' . $valorFmt . '.'
                : 'Cálculo automático de juros restaurado! Valor atualizado: ' . $valorFmt . '.',
        ];
    }

    /**
     * Dá baixa manual em qualquer recebível da DevSolutio (ex.: pagamento recebido por outra plataforma).
     */
    public function darBaixaManual(string $entidade, int $entidadeId, array $dados): array
    {
        $plataforma = trim((string)($dados['plataforma'] ?? 'Outra Plataforma'));
        if ($plataforma === '') {
            $plataforma = 'Outra Plataforma';
        }
        $plataforma = mb_substr($plataforma, 0, 80);

        $dataPgto = trim((string)($dados['data_pagamento'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPgto)) {
            $dataPgto = date('Y-m-d');
        }
        $observacao = trim((string)($dados['observacao'] ?? ''));
        $observacao = $observacao !== '' ? $observacao : null;
        $baixadoPor = !empty($dados['baixado_por']) ? (int)$dados['baixado_por'] : null;
        $competencia = trim((string)($dados['competencia'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
            $competencia = date('Y-m');
        }

        if ($entidadeId <= 0) {
            throw new RuntimeException('Registro financeiro inválido para baixa.');
        }

        $pagService = new PagamentoService();

        if ($entidade === 'mp_pagamento') {
            $ok = $pagService->baixarManualmente($entidadeId, $plataforma, $dataPgto, $observacao, $baixadoPor);
            if (!$ok) {
                throw new RuntimeException('Cobrança não encontrada ou já estava baixada como paga.');
            }
            return ['ok' => true, 'mensagem' => 'Baixa manual registrada com sucesso (' . $plataforma . ').'];
        }

        if ($entidade === 'contabil') {
            $rowStmt = $this->db->prepare("SELECT * FROM financeiro_contabil WHERE id = :id AND status <> 'pago' LIMIT 1");
            $rowStmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $rowStmt->execute();
            $finRow = $rowStmt->fetch();
            if (!$finRow) {
                throw new RuntimeException('Lançamento não encontrado ou já estava quitado.');
            }

            $lateFee = new LateFeeService($this->db);
            $calc = $lateFee->calcular((float)$finRow['valor'], (string)$finRow['data_vencimento'], false, !empty($finRow['juros_isentos']), $dataPgto);

            $stmt = $this->db->prepare("
                UPDATE financeiro_contabil
                SET status = 'pago',
                    valor = :val,
                    valor_juros_cobrado = :vjc,
                    data_pagamento = :dp,
                    forma_recebimento = :forma,
                    observacao_baixa = :obs,
                    baixado_por = :bpor
                WHERE id = :id AND status <> 'pago'
            ");
            $stmt->bindValue(':val', number_format($calc['valor_atualizado'], 2, '.', ''));
            $stmt->bindValue(':vjc', number_format($calc['total_encargos'], 2, '.', ''));
            $stmt->bindValue(':dp', $dataPgto);
            $stmt->bindValue(':forma', $plataforma);
            $stmt->bindValue(':obs', $observacao, $observacao !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':bpor', $baixadoPor, $baixadoPor !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            return ['ok' => true, 'mensagem' => 'Receita #' . $entidadeId . ' baixada com sucesso (' . $plataforma . ').'];
        }

        // Para demais entidades (contrato, orcamento, venda, avulso, os, marketing):
        // garante registro consolidado em mp_pagamentos + financeiro_contabil e efetua baixa transacional atômica.
        $cobrancaId = $this->garantirCobrancaParaEntidade($entidade, $entidadeId, $competencia, $pagService);
        $ok = $pagService->baixarManualmente($cobrancaId, $plataforma, $dataPgto, $observacao, $baixadoPor);
        if (!$ok) {
            throw new RuntimeException('Este recebível já foi baixado anteriormente.');
        }

        return ['ok' => true, 'mensagem' => 'Baixa registrada com sucesso (' . $plataforma . ') e sincronizada com o caixa e o portal do cliente.'];
    }

    /**
     * Quando o cliente clica em "Pagar" em um recebível que ainda não tem registro em mp_pagamentos,
     * cria ou reaproveita o registro de cobrança validando estritamente a titularidade do cliente.
     */
    public function gerarOuObterCobrancaParaCliente(string $entidade, int $entidadeId, int $clienteId, ?string $competencia = null): int
    {
        $competencia = ($competencia && preg_match('/^\d{4}-\d{2}$/', $competencia)) ? $competencia : date('Y-m');
        $pagService = new PagamentoService();

        if ($entidade === 'mp_pagamento') {
            $stmt = $this->db->prepare('SELECT id FROM mp_pagamentos WHERE id = :id AND cliente_id = :cid LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
            $stmt->execute();
            $id = (int)$stmt->fetchColumn();
            if ($id <= 0) {
                throw new RuntimeException('Cobrança não encontrada para sua conta.');
            }
            return $id;
        }

        return $this->garantirCobrancaParaEntidade($entidade, $entidadeId, $competencia, $pagService, $clienteId);
    }

    /**
     * Retorna os detalhes completos de execução de qualquer cobrança/recebível (para o modal "Maiores detalhes" do cliente).
     */
    public function getDetalheCompleto(string $entidade, int $entidadeId, ?int $expectedClienteId = null): ?array
    {
        $lateFee = new LateFeeService($this->db);

        if ($entidade === 'mp_pagamento') {
            $stmt = $this->db->prepare("
                SELECT p.*, u.nome AS cliente_nome
                FROM mp_pagamentos p
                LEFT JOIN users u ON u.id = p.cliente_id
                WHERE p.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $cob = $stmt->fetch();
            if (!$cob) {
                return null;
            }
            if ($expectedClienteId !== null && (int)$cob['cliente_id'] !== $expectedClienteId) {
                return null;
            }

            $isPaid = ($cob['status'] ?? '') === 'pago';
            $valorOriginal = isset($cob['valor_original']) && $cob['valor_original'] !== null
                ? (float)$cob['valor_original']
                : (float)$cob['valor'];
            $calc = $lateFee->calcular($valorOriginal, (string)($cob['vencimento'] ?? ''), $isPaid, !empty($cob['juros_isentos']));
            $valorExibir = $isPaid ? (float)$cob['valor'] : (float)$calc['valor_atualizado'];

            $origemTipo = (string)($cob['origem_tipo'] ?? 'avulso');
            $origemId = !empty($cob['origem_id']) ? (int)$cob['origem_id'] : 0;
            $base = [
                'titulo'          => $this->buildTituloCurtoMp($origemTipo, $origemId, (int)$cob['id'], (string)($cob['competencia'] ?? '')),
                'origem_label'    => $this->mapOrigemMp($origemTipo, $origemId, (int)$cob['id'])[1],
                'referencia'      => (string)($cob['external_reference'] ?? ('#' . (int)$cob['id'])),
                'cliente_nome'    => (string)($cob['cliente_nome'] ?? ''),
                'valor_original'  => $valorOriginal,
                'valor'           => $valorExibir,
                'dias_atraso'     => $calc['dias_atraso'],
                'valor_multa'     => $isPaid ? (float)($cob['valor_multa'] ?? 0) : $calc['valor_multa'],
                'valor_juros'     => $isPaid ? (float)($cob['valor_juros'] ?? 0) : $calc['valor_juros'],
                'juros_isentos'   => !empty($cob['juros_isentos']),
                'vencimento'      => (string)($cob['vencimento'] ?? ''),
                'status'          => (string)($cob['status'] ?? 'pendente'),
                'status_label'    => $this->statusLabel((string)($cob['status'] ?? 'pendente')),
                'descricao'       => (string)($cob['descricao'] ?? ''),
                'itens'           => [],
                'campos_extras'   => [],
                'print_url'       => null,
                'pdf_url'         => null,
            ];

            if (!$isPaid && $calc['dias_atraso'] > 0) {
                if (!empty($cob['juros_isentos'])) {
                    $base['campos_extras']['Negociação'] = 'Juros e multa retirados pela DevSolutio';
                } elseif ($calc['total_encargos'] > 0) {
                    $base['campos_extras']['Valor Principal'] = 'R$ ' . number_format($valorOriginal, 2, ',', '.');
                    $base['campos_extras']['Multa Moratória (' . number_format($calc['multa_percentual'], 2, ',', '.') . '%)'] = 'R$ ' . number_format($calc['valor_multa'], 2, ',', '.');
                    $base['campos_extras']['Juros de Mora (' . $calc['dias_atraso'] . ' dia(s))'] = 'R$ ' . number_format($calc['valor_juros'], 2, ',', '.');
                }
            }

            if (!empty($cob['baixa_plataforma'])) {
                $base['campos_extras']['Forma de Recebimento'] = (string)$cob['baixa_plataforma'];
            }
            if (!empty($cob['pago_em'])) {
                $base['campos_extras']['Pago em'] = date('d/m/Y H:i', strtotime((string)$cob['pago_em']));
            }

            if ($origemId > 0) {
                $sub = $this->carregarDetalhesOrigem($origemTipo, $origemId);
                if ($sub) {
                    $base['descricao'] = $sub['descricao'] ?: $base['descricao'];
                    $base['itens'] = $sub['itens'];
                    $base['campos_extras'] = array_merge($sub['campos_extras'], $base['campos_extras']);
                    $base['print_url'] = $sub['print_url'];
                    $base['pdf_url'] = $sub['pdf_url'];
                }
            }
            return $base;
        }

        // Detalhe direto por entidade sem mp_pagamento prévio
        $mapTipo = [
            'contrato'  => 'contrato',
            'orcamento' => 'orcamento',
            'venda'     => 'venda',
            'avulso'    => 'avulso',
            'os'        => 'os',
            'marketing' => 'marketing_mensalidade',
        ];
        if (!isset($mapTipo[$entidade])) {
            return null;
        }

        $sub = $this->carregarDetalhesOrigem($mapTipo[$entidade], $entidadeId, $expectedClienteId);
        if (!$sub) {
            return null;
        }

        $isPaid = ($sub['status'] ?? '') === 'pago';
        $calc = $lateFee->calcular((float)$sub['valor'], (string)($sub['vencimento'] ?? ''), $isPaid, false);
        if (!$isPaid && $calc['total_encargos'] > 0) {
            $sub['valor_original'] = $calc['valor_original'];
            $sub['valor'] = $calc['valor_atualizado'];
            $sub['campos_extras']['Valor Principal'] = 'R$ ' . number_format($calc['valor_original'], 2, ',', '.');
            $sub['campos_extras']['Multa Moratória (' . number_format($calc['multa_percentual'], 2, ',', '.') . '%)'] = 'R$ ' . number_format($calc['valor_multa'], 2, ',', '.');
            $sub['campos_extras']['Juros de Mora (' . $calc['dias_atraso'] . ' dia(s))'] = 'R$ ' . number_format($calc['valor_juros'], 2, ',', '.');
        }
        return $sub;
    }

    private function carregarDetalhesOrigem(string $origemTipo, int $origemId, ?int $expectedClienteId = null): ?array
    {
        if ($origemTipo === 'orcamento') {
            $stmt = $this->db->prepare("
                SELECT b.*, u.nome AS cliente_nome
                FROM budgets b LEFT JOIN users u ON u.id = b.cliente_id
                WHERE b.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $stmt->execute();
            $b = $stmt->fetch();
            if (!$b || ($expectedClienteId !== null && (int)$b['cliente_id'] !== $expectedClienteId)) {
                return null;
            }
            $itStmt = $this->db->prepare('SELECT tipo, descricao, quantidade, valor_unitario, subtotal FROM budget_items WHERE budget_id = :id ORDER BY id ASC');
            $itStmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $itStmt->execute();
            return [
                'titulo'        => 'Orçamento #' . $origemId . ' — ' . (string)$b['titulo'],
                'origem_label'  => 'Orçamento',
                'referencia'    => 'ORC-' . $origemId,
                'cliente_nome'  => (string)($b['cliente_nome'] ?? ''),
                'valor'         => (float)$b['valor_total'],
                'vencimento'    => (string)($b['data_validade'] ?: date('Y-m-d', strtotime((string)$b['created_at']))),
                'status'        => !empty($b['pago']) ? 'pago' : 'pendente',
                'status_label'  => !empty($b['pago']) ? 'Pago' : 'Em Aberto',
                'descricao'     => trim((string)$b['titulo'] . "\n\n" . (string)$b['descricao']),
                'itens'         => $itStmt->fetchAll(),
                'campos_extras' => array_filter([
                    'Validade' => !empty($b['data_validade']) ? date('d/m/Y', strtotime((string)$b['data_validade'])) : null,
                ]),
                'print_url'     => '/client/imprimirOrcamento/' . $origemId,
                'pdf_url'       => '/client/pdfOrcamento/' . $origemId,
            ];
        }

        if ($origemTipo === 'venda') {
            $stmt = $this->db->prepare("
                SELECT v.*, u.nome AS cliente_nome
                FROM vendas v LEFT JOIN users u ON u.id = v.cliente_id
                WHERE v.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $stmt->execute();
            $v = $stmt->fetch();
            if (!$v || ($expectedClienteId !== null && (int)$v['cliente_id'] !== $expectedClienteId)) {
                return null;
            }
            $itStmt = $this->db->prepare('SELECT tipo, descricao, quantidade, valor_unitario, subtotal FROM venda_itens WHERE venda_id = :id ORDER BY id ASC');
            $itStmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $itStmt->execute();
            return [
                'titulo'        => 'Venda ' . (string)$v['codigo_venda'],
                'origem_label'  => 'Venda',
                'referencia'    => (string)$v['codigo_venda'],
                'cliente_nome'  => (string)($v['cliente_nome'] ?? ''),
                'valor'         => (float)$v['valor_total'],
                'vencimento'    => date('Y-m-d', strtotime((string)$v['created_at'])),
                'status'        => in_array($v['status'], ['paga', 'entregue'], true) ? 'pago' : 'pendente',
                'status_label'  => in_array($v['status'], ['paga', 'entregue'], true) ? 'Pago' : 'Em Aberto',
                'descricao'     => !empty($v['observacoes']) ? (string)$v['observacoes'] : 'Pedido de venda ' . (string)$v['codigo_venda'] . ' — confira os itens listados abaixo.',
                'itens'         => $itStmt->fetchAll(),
                'campos_extras' => array_filter([
                    'Subtotal' => 'R$ ' . number_format((float)$v['valor_subtotal'], 2, ',', '.'),
                    'Desconto' => (float)$v['valor_desconto'] > 0 ? 'R$ ' . number_format((float)$v['valor_desconto'], 2, ',', '.') : null,
                ]),
                'print_url'     => '/m/vendas/imprimir/' . $origemId,
                'pdf_url'       => '/m/vendas/pdf/' . $origemId,
            ];
        }

        if ($origemTipo === 'avulso' || $origemTipo === 'servico_avulso') {
            $stmt = $this->db->prepare("
                SELECT a.*, u.nome AS cliente_nome
                FROM avulso_services a LEFT JOIN users u ON u.id = a.cliente_id
                WHERE a.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $stmt->execute();
            $a = $stmt->fetch();
            if (!$a || ($expectedClienteId !== null && (int)$a['cliente_id'] !== $expectedClienteId)) {
                return null;
            }
            return [
                'titulo'        => 'Serviço Avulso #' . $origemId,
                'origem_label'  => 'Serviço Avulso',
                'referencia'    => 'AVU-' . $origemId,
                'cliente_nome'  => (string)($a['cliente_nome'] ?? ''),
                'valor'         => (float)$a['valor'],
                'vencimento'    => (string)$a['data_servico'],
                'status'        => $a['status'] === 'concluido' ? 'pago' : 'pendente',
                'status_label'  => $a['status'] === 'concluido' ? 'Pago' : 'Em Aberto',
                'descricao'     => (string)$a['descricao'],
                'itens'         => [],
                'campos_extras' => [
                    'Data do Serviço' => !empty($a['data_servico']) ? date('d/m/Y', strtotime((string)$a['data_servico'])) : '-',
                ],
                'print_url'     => '/client/imprimirAvulso/' . $origemId,
                'pdf_url'       => '/client/pdfAvulso/' . $origemId,
            ];
        }

        if ($origemTipo === 'contrato') {
            $stmt = $this->db->prepare("
                SELECT c.*, u.nome AS cliente_nome
                FROM contracts c LEFT JOIN users u ON u.id = c.cliente_id
                WHERE c.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $stmt->execute();
            $c = $stmt->fetch();
            if (!$c || ($expectedClienteId !== null && (int)$c['cliente_id'] !== $expectedClienteId)) {
                return null;
            }
            $dia = max(1, min(28, (int)($c['dia_vencimento'] ?? 10)));
            return [
                'titulo'        => 'Contrato #' . $origemId . ' — Mensalidade',
                'origem_label'  => 'Contrato',
                'referencia'    => 'CTR-' . $origemId,
                'cliente_nome'  => (string)($c['cliente_nome'] ?? ''),
                'valor'         => (float)$c['valor_mensal'],
                'vencimento'    => date('Y-m-') . str_pad((string)$dia, 2, '0', STR_PAD_LEFT),
                'status'        => 'pendente',
                'status_label'  => 'Em Aberto',
                'descricao'     => trim((string)($c['objeto_contrato'] ?: 'Prestação contínua de serviços conforme contrato') . (!empty($c['conteudo_sla']) ? "\n\nCláusulas / SLA:\n" . (string)$c['conteudo_sla'] : '')),
                'itens'         => [],
                'campos_extras' => [
                    'Vencimento Mensal' => 'Todo dia ' . $dia,
                    'Vigência'          => (!empty($c['data_inicio']) ? date('d/m/Y', strtotime((string)$c['data_inicio'])) : '-') . ' até ' . (!empty($c['data_validade']) ? date('d/m/Y', strtotime((string)$c['data_validade'])) : '-'),
                ],
                'print_url'     => '/client/imprimirContrato/' . $origemId,
                'pdf_url'       => '/client/pdfContrato/' . $origemId,
            ];
        }

        if ($origemTipo === 'os') {
            $stmt = $this->db->prepare("
                SELECT o.*, u.nome AS cliente_nome
                FROM os_ordens o LEFT JOIN users u ON u.id = o.cliente_id
                WHERE o.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $stmt->execute();
            $o = $stmt->fetch();
            if (!$o || ($expectedClienteId !== null && (int)$o['cliente_id'] !== $expectedClienteId)) {
                return null;
            }
            $itStmt = $this->db->prepare('SELECT tipo, descricao, quantidade, valor_unitario, subtotal FROM os_orcamento_itens WHERE os_id = :id ORDER BY id ASC');
            $itStmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $itStmt->execute();
            $partesDesc = array_filter([
                'Equipamento: ' . trim((string)$o['marca'] . ' ' . (string)$o['modelo']),
                !empty($o['defeito_relatado']) ? 'Defeito relatado: ' . $o['defeito_relatado'] : null,
                !empty($o['descricao_servico']) ? 'Serviço executado: ' . $o['descricao_servico'] : null,
                !empty($o['solucao_aplicada']) ? 'Solução aplicada: ' . $o['solucao_aplicada'] : null,
            ]);
            return [
                'titulo'        => 'Ordem de Serviço ' . (string)$o['codigo_os'],
                'origem_label'  => 'Ordem de Serviço',
                'referencia'    => (string)$o['codigo_os'],
                'cliente_nome'  => (string)($o['cliente_nome'] ?? ''),
                'valor'         => (float)$o['valor_total'],
                'vencimento'    => date('Y-m-d', strtotime((string)($o['finalizado_em'] ?: $o['created_at']))),
                'status'        => !empty($o['pago']) ? 'pago' : 'pendente',
                'status_label'  => !empty($o['pago']) ? 'Pago' : 'Em Aberto',
                'descricao'     => implode("\n\n", $partesDesc),
                'itens'         => $itStmt->fetchAll(),
                'campos_extras' => [
                    'Garantia' => (int)($o['garantia_dias'] ?? 90) . ' dias',
                ],
                'print_url'     => '/m/assistencia-tecnica/imprimir/' . $origemId,
                'pdf_url'       => '/m/assistencia-tecnica/pdf/' . $origemId,
            ];
        }

        if ($origemTipo === 'marketing_mensalidade') {
            $stmt = $this->db->prepare("
                SELECT m.*, u.nome AS cliente_nome
                FROM mkt_projetos m LEFT JOIN users u ON u.id = m.cliente_id
                WHERE m.id = :id LIMIT 1
            ");
            $stmt->bindValue(':id', $origemId, PDO::PARAM_INT);
            $stmt->execute();
            $m = $stmt->fetch();
            if (!$m || ($expectedClienteId !== null && (int)$m['cliente_id'] !== $expectedClienteId)) {
                return null;
            }
            $valor = (float)($m['valor_devsolutio'] ?? 0) > 0 ? (float)$m['valor_devsolutio'] : (float)$m['valor'];
            $partesDesc = array_filter([
                'Projeto: ' . (string)$m['titulo'],
                !empty($m['escopo']) ? "Escopo:\n" . $m['escopo'] : null,
                !empty($m['entregaveis']) ? "Entregáveis:\n" . $m['entregaveis'] : null,
            ]);
            return [
                'titulo'        => 'Marketing Digital — ' . (string)$m['titulo'],
                'origem_label'  => 'Marketing Digital',
                'referencia'    => 'MKT-' . $origemId,
                'cliente_nome'  => (string)($m['cliente_nome'] ?? ''),
                'valor'         => $valor,
                'vencimento'    => date('Y-m-') . str_pad((string)max(1, min(28, (int)($m['dia_vencimento'] ?? 10))), 2, '0', STR_PAD_LEFT),
                'status'        => 'pendente',
                'status_label'  => 'Em Aberto',
                'descricao'     => implode("\n\n", $partesDesc),
                'itens'         => [],
                'campos_extras' => [
                    'Cobrança' => ($m['tipo_cobranca'] ?? 'mensal') === 'mensal' ? 'Mensal' : 'Valor Único',
                ],
                'print_url'     => '/m/marketing/imprimir/' . $origemId,
                'pdf_url'       => '/m/marketing/pdf/' . $origemId,
            ];
        }

        return null;
    }

    private function garantirCobrancaParaEntidade(
        string $entidade,
        int $entidadeId,
        string $competencia,
        PagamentoService $pagService,
        ?int $expectedClienteId = null
    ): int {
        if ($entidade === 'contrato') {
            $stmt = $this->db->prepare('SELECT * FROM contracts WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $c = $stmt->fetch();
            if (!$c || ($expectedClienteId !== null && (int)$c['cliente_id'] !== $expectedClienteId)) {
                throw new RuntimeException('Contrato não encontrado.');
            }
            $res = $pagService->obterOuCriarCobrancaContratoMes($c, $competencia);
            return (int)$res['id'];
        }

        if ($entidade === 'orcamento') {
            $stmt = $this->db->prepare('SELECT * FROM budgets WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $b = $stmt->fetch();
            if (!$b || ($expectedClienteId !== null && (int)$b['cliente_id'] !== $expectedClienteId)) {
                throw new RuntimeException('Orçamento não encontrado.');
            }
            if (!empty($b['mp_pagamento_id'])) {
                return (int)$b['mp_pagamento_id'];
            }
            $existing = $this->findActiveMpByOrigem('orcamento', $entidadeId);
            if ($existing > 0) {
                return $existing;
            }
            $res = $pagService->criarCobranca([
                'cliente_id'  => (int)$b['cliente_id'],
                'origem_tipo' => 'orcamento',
                'origem_id'   => $entidadeId,
                'descricao'   => 'Orçamento #' . $entidadeId . ' — ' . (string)$b['titulo'],
                'valor'       => (float)$b['valor_total'],
                'vencimento'  => !empty($b['data_validade']) ? (string)$b['data_validade'] : date('Y-m-d', strtotime('+5 days')),
            ]);
            $up = $this->db->prepare('UPDATE budgets SET mp_pagamento_id = :mp WHERE id = :id');
            $up->bindValue(':mp', (int)$res['id'], PDO::PARAM_INT);
            $up->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $up->execute();
            return (int)$res['id'];
        }

        if ($entidade === 'venda') {
            $stmt = $this->db->prepare('SELECT * FROM vendas WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $v = $stmt->fetch();
            if (!$v || ($expectedClienteId !== null && (int)$v['cliente_id'] !== $expectedClienteId)) {
                throw new RuntimeException('Venda não encontrada.');
            }
            if (!empty($v['mp_pagamento_id'])) {
                return (int)$v['mp_pagamento_id'];
            }
            $existing = $this->findActiveMpByOrigem('venda', $entidadeId);
            if ($existing > 0) {
                return $existing;
            }
            $res = $pagService->criarCobranca([
                'cliente_id'  => (int)$v['cliente_id'],
                'origem_tipo' => 'venda',
                'origem_id'   => $entidadeId,
                'descricao'   => 'Venda ' . (string)$v['codigo_venda'],
                'valor'       => (float)$v['valor_total'],
                'vencimento'  => date('Y-m-d', strtotime('+3 days')),
            ]);
            $up = $this->db->prepare('UPDATE vendas SET mp_pagamento_id = :mp WHERE id = :id');
            $up->bindValue(':mp', (int)$res['id'], PDO::PARAM_INT);
            $up->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $up->execute();
            return (int)$res['id'];
        }

        if ($entidade === 'avulso') {
            $stmt = $this->db->prepare('SELECT * FROM avulso_services WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $a = $stmt->fetch();
            if (!$a || ($expectedClienteId !== null && (int)$a['cliente_id'] !== $expectedClienteId)) {
                throw new RuntimeException('Serviço avulso não encontrado.');
            }
            if (!empty($a['mp_pagamento_id'])) {
                return (int)$a['mp_pagamento_id'];
            }
            $existing = $this->findActiveMpByOrigem('avulso', $entidadeId);
            if ($existing > 0) {
                return $existing;
            }
            $res = $pagService->criarCobranca([
                'cliente_id'  => (int)$a['cliente_id'],
                'origem_tipo' => 'avulso',
                'origem_id'   => $entidadeId,
                'descricao'   => 'Serviço Avulso #' . $entidadeId . ' — ' . mb_substr((string)$a['descricao'], 0, 120),
                'valor'       => (float)$a['valor'],
                'vencimento'  => !empty($a['data_servico']) ? (string)$a['data_servico'] : date('Y-m-d'),
            ]);
            $up = $this->db->prepare('UPDATE avulso_services SET mp_pagamento_id = :mp WHERE id = :id');
            $up->bindValue(':mp', (int)$res['id'], PDO::PARAM_INT);
            $up->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $up->execute();
            return (int)$res['id'];
        }

        if ($entidade === 'os') {
            $stmt = $this->db->prepare('SELECT * FROM os_ordens WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $o = $stmt->fetch();
            if (!$o || ($expectedClienteId !== null && (int)$o['cliente_id'] !== $expectedClienteId)) {
                throw new RuntimeException('Ordem de Serviço não encontrada.');
            }
            $existing = $this->findActiveMpByOrigem('os', $entidadeId);
            if ($existing > 0) {
                return $existing;
            }
            $res = $pagService->criarCobranca([
                'cliente_id'  => (int)$o['cliente_id'],
                'origem_tipo' => 'os',
                'origem_id'   => $entidadeId,
                'descricao'   => 'Ordem de Serviço ' . (string)$o['codigo_os'] . ' — ' . trim((string)$o['marca'] . ' ' . (string)$o['modelo']),
                'valor'       => (float)$o['valor_total'],
                'vencimento'  => date('Y-m-d', strtotime('+3 days')),
            ]);
            return (int)$res['id'];
        }

        if ($entidade === 'marketing') {
            $stmt = $this->db->prepare('SELECT * FROM mkt_projetos WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $entidadeId, PDO::PARAM_INT);
            $stmt->execute();
            $m = $stmt->fetch();
            if (!$m || ($expectedClienteId !== null && (int)$m['cliente_id'] !== $expectedClienteId)) {
                throw new RuntimeException('Projeto de Marketing não encontrado.');
            }
            $isMensal = ($m['tipo_cobranca'] ?? 'mensal') === 'mensal';
            $chkSql = "SELECT id FROM mp_pagamentos WHERE origem_tipo = 'marketing_mensalidade' AND origem_id = :oid AND status <> 'cancelado'";
            if ($isMensal) {
                $chkSql .= ' AND competencia = :comp';
            }
            $chkSql .= ' ORDER BY id DESC LIMIT 1';
            $chk = $this->db->prepare($chkSql);
            $chk->bindValue(':oid', $entidadeId, PDO::PARAM_INT);
            if ($isMensal) {
                $chk->bindValue(':comp', $competencia);
            }
            $chk->execute();
            $existing = (int)$chk->fetchColumn();
            if ($existing > 0) {
                return $existing;
            }

            $valor = (float)($m['valor_devsolutio'] ?? 0) > 0 ? (float)$m['valor_devsolutio'] : (float)$m['valor'];
            $dia = max(1, min(28, (int)($m['dia_vencimento'] ?? 10)));
            $res = $pagService->criarCobranca([
                'cliente_id'  => (int)$m['cliente_id'],
                'origem_tipo' => 'marketing_mensalidade',
                'origem_id'   => $entidadeId,
                'competencia' => $isMensal ? $competencia : null,
                'descricao'   => 'Marketing Digital (DevSolutio): ' . (string)$m['titulo'] . ($isMensal ? ' (' . $competencia . ')' : ''),
                'valor'       => $valor,
                'vencimento'  => $competencia . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT),
            ]);
            return (int)$res['id'];
        }

        throw new RuntimeException('Tipo de origem financeiro não suportado: ' . $entidade);
    }

    private function findActiveMpByOrigem(string $origemTipo, int $origemId): int
    {
        $stmt = $this->db->prepare("
            SELECT id FROM mp_pagamentos
            WHERE origem_tipo = :ot AND origem_id = :oid AND status NOT IN ('cancelado', 'estornado')
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->bindValue(':ot', $origemTipo);
        $stmt->bindValue(':oid', $origemId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    private function mapOrigemMp(string $origemTipo, int $origemId, int $mpId): array
    {
        return match ($origemTipo) {
            'contrato'              => ['contrato', 'Contrato', $origemId > 0 ? '/admin/editarContrato/' . $origemId : '/m/pagamentos/pagar/' . $mpId],
            'orcamento'             => ['orcamento', 'Orçamento', $origemId > 0 ? '/admin/editarOrcamento/' . $origemId : '/m/pagamentos/pagar/' . $mpId],
            'venda'                 => ['venda', 'Venda', $origemId > 0 ? '/m/vendas/ver/' . $origemId : '/m/pagamentos/pagar/' . $mpId],
            'avulso', 'servico_avulso' => ['avulso', 'Serviço Avulso', $origemId > 0 ? '/admin/editarServicoAvulso/' . $origemId : '/m/pagamentos/pagar/' . $mpId],
            'os'                    => ['os', 'Ordem de Serviço', $origemId > 0 ? '/m/assistencia-tecnica/ver/' . $origemId : '/m/pagamentos/pagar/' . $mpId],
            'marketing_mensalidade' => ['marketing', 'Marketing Digital', $origemId > 0 ? '/m/marketing/ver/' . $origemId : '/m/pagamentos/pagar/' . $mpId],
            default                 => ['cobranca', 'Cobrança Avulsa', '/m/pagamentos/pagar/' . $mpId],
        };
    }

    private function buildTituloCurtoMp(string $origemTipo, int $origemId, int $mpId, string $comp): string
    {
        $compFmt = ($comp !== '' && preg_match('/^(\d{4})-(\d{2})$/', $comp, $m)) ? ($m[2] . '/' . $m[1]) : '';
        return match ($origemTipo) {
            'contrato'                 => 'Mensalidade Contrato' . ($origemId > 0 ? ' #' . $origemId : '') . ($compFmt !== '' ? ' · ' . $compFmt : ''),
            'orcamento'                => 'Orçamento' . ($origemId > 0 ? ' #' . $origemId : ' #' . $mpId),
            'venda'                    => 'Venda' . ($origemId > 0 ? ' #' . $origemId : ' #' . $mpId),
            'avulso', 'servico_avulso' => $origemId > 0 ? 'Serviço Avulso #' . $origemId : 'Cobrança #' . $mpId,
            'os'                       => 'Ordem de Serviço' . ($origemId > 0 ? ' #' . $origemId : ' #' . $mpId),
            'marketing_mensalidade'    => 'Marketing Digital' . ($origemId > 0 ? ' #' . $origemId : '') . ($compFmt !== '' ? ' · ' . $compFmt : ''),
            default                    => 'Cobrança #' . $mpId,
        };
    }

    private function statusLabel(string $st): string
    {
        return match ($st) {
            'pago'       => 'Pago / Baixado',
            'vencido'    => 'Vencido',
            'em_analise' => 'Em Análise',
            'rejeitado'  => 'Rejeitado',
            default      => 'Em Aberto',
        };
    }
}
