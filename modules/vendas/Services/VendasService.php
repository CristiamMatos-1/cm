<?php
declare(strict_types=1);

namespace Modules\Vendas\Services;

use app\Helpers\Security;
use app\Services\AdminMirrorNotifier;
use Config\Database;
use Config\Env;
use Modules\Pagamentos\Services\PagamentoService;
use Modules\Vendas\Repositories\CatalogoRepository;
use Modules\Vendas\Repositories\VendasRepository;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Orquestrador transacional do Módulo de Vendas (Produtos/Equipamentos/Licenças).
 * Integra com Catálogo Incrementável, Financeiro Contábil, Mercado Pago, WhatsApp/E-mail e Espelhamento Admin.
 */
final class VendasService
{
    public const STATUSES = [
        'orcamento' => 'Orçamento / Pendente',
        'aprovada'  => 'Aprovada (Aguardando Pgto)',
        'paga'      => 'Paga',
        'entregue'  => 'Entregue / Concluída',
        'cancelada' => 'Cancelada',
    ];

    private VendasRepository $repo;
    private CatalogoRepository $catalogoRepo;

    public function __construct(?VendasRepository $repo = null, ?CatalogoRepository $catalogoRepo = null)
    {
        $this->repo = $repo ?? new VendasRepository();
        $this->catalogoRepo = $catalogoRepo ?? new CatalogoRepository();
    }

    public function criarVenda(array $input, int $vendedorId): array
    {
        $clienteId = (int)($input['cliente_id'] ?? 0);
        if ($clienteId <= 0) {
            throw new RuntimeException('Selecione um cliente para a venda.');
        }

        $itensInput = $input['itens'] ?? [];
        if (!is_array($itensInput) || empty($itensInput)) {
            throw new RuntimeException('Adicione pelo menos um item (produto ou serviço) à venda.');
        }

        $pdo = Database::connection();
        $ufStmt = $pdo->prepare('SELECT estado FROM users WHERE id = :cid LIMIT 1');
        $ufStmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
        $ufStmt->execute();
        $clienteUf = strtoupper(trim((string)($ufStmt->fetchColumn() ?: 'MG')));
        $isInterestadual = $clienteUf !== '' && $clienteUf !== 'MG';

        $itensValidos = [];
        $subtotal = 0.0;
        foreach ($itensInput as $it) {
            $desc = trim((string)($it['descricao'] ?? ''));
            $qtd = max(0.01, (float)str_replace(',', '.', (string)($it['quantidade'] ?? 1)));
            $unit = max(0.0, (float)str_replace(',', '.', (string)($it['valor_unitario'] ?? 0)));
            if ($desc === '') {
                continue;
            }
            $catId = !empty($it['catalogo_item_id']) ? (int)$it['catalogo_item_id'] : null;
            $catRow = $catId ? $this->catalogoRepo->findById($catId) : null;
            $sub = round($qtd * $unit, 2);
            $subtotal += $sub;
            $cfop = null;
            if ($catRow && ($catRow['tipo'] ?? 'produto') === 'produto') {
                $cfop = $isInterestadual
                    ? (string)($catRow['cfop_interestadual'] ?: '6102')
                    : (string)($catRow['cfop_interno'] ?: '5102');
            }
            $itensValidos[] = [
                'catalogo_item_id'  => $catId,
                'tipo'              => ($it['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto',
                'descricao'         => $desc,
                'unidade'           => strtoupper(substr(trim((string)($it['unidade'] ?? 'UN')), 0, 20)) ?: 'UN',
                'ncm'               => $catRow ? ($catRow['ncm'] ?: null) : null,
                'cest'              => $catRow ? ($catRow['cest'] ?: null) : null,
                'cfop'              => $cfop,
                'csosn_cst'         => $catRow ? ($catRow['csosn_cst'] ?: '102') : null,
                'origem_mercadoria' => $catRow ? (int)($catRow['origem_mercadoria'] ?? 0) : 0,
                'ean_gtin'          => $catRow ? ($catRow['ean_gtin'] ?: 'SEM GTIN') : null,
                'quantidade'        => $qtd,
                'valor_unitario'    => $unit,
                'custo_unitario'    => $catRow ? (float)($catRow['preco_custo'] ?? 0) : 0.0,
                'subtotal'          => $sub,
            ];
        }

        if (empty($itensValidos) || $subtotal <= 0) {
            throw new RuntimeException('Informe itens válidos com valor maior que zero.');
        }

        $desconto = max(0.0, (float)str_replace(',', '.', (string)($input['valor_desconto'] ?? 0)));
        $total = max(0.01, round($subtotal - $desconto, 2));
        $codigo = 'VND-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $obs = trim((string)($input['observacoes'] ?? ''));
        $forma = trim((string)($input['forma_pagamento'] ?? ''));

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO vendas (codigo_venda, cliente_id, vendedor_id, status, valor_subtotal, valor_desconto, valor_total, forma_pagamento, observacoes)
                VALUES (:codigo, :cliente_id, :vendedor_id, 'orcamento', :subtotal, :desconto, :total, :forma, :obs)
            ");
            $stmt->bindValue(':codigo', $codigo);
            $stmt->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
            $stmt->bindValue(':vendedor_id', $vendedorId > 0 ? $vendedorId : null, $vendedorId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':subtotal', number_format($subtotal, 2, '.', ''));
            $stmt->bindValue(':desconto', number_format($desconto, 2, '.', ''));
            $stmt->bindValue(':total', number_format($total, 2, '.', ''));
            $stmt->bindValue(':forma', $forma !== '' ? $forma : null);
            $stmt->bindValue(':obs', $obs !== '' ? $obs : null);
            $stmt->execute();
            $vendaId = (int)$pdo->lastInsertId();

            $itStmt = $pdo->prepare("
                INSERT INTO venda_itens (
                    venda_id, catalogo_item_id, tipo, descricao, unidade,
                    ncm, cest, cfop, csosn_cst, origem_mercadoria, ean_gtin,
                    quantidade, valor_unitario, custo_unitario, subtotal
                ) VALUES (
                    :vid, :cid, :tipo, :desc, :un,
                    :ncm, :cest, :cfop, :csosn_cst, :origem, :ean,
                    :qtd, :unit, :custo, :sub
                )
            ");
            foreach ($itensValidos as $it) {
                $itStmt->bindValue(':vid', $vendaId, PDO::PARAM_INT);
                $itStmt->bindValue(':cid', $it['catalogo_item_id'], $it['catalogo_item_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $itStmt->bindValue(':tipo', $it['tipo']);
                $itStmt->bindValue(':desc', $it['descricao']);
                $itStmt->bindValue(':un', $it['unidade']);
                $itStmt->bindValue(':ncm', $it['ncm']);
                $itStmt->bindValue(':cest', $it['cest']);
                $itStmt->bindValue(':cfop', $it['cfop']);
                $itStmt->bindValue(':csosn_cst', $it['csosn_cst']);
                $itStmt->bindValue(':origem', $it['origem_mercadoria'], PDO::PARAM_INT);
                $itStmt->bindValue(':ean', $it['ean_gtin']);
                $itStmt->bindValue(':qtd', number_format($it['quantidade'], 2, '.', ''));
                $itStmt->bindValue(':unit', number_format($it['valor_unitario'], 2, '.', ''));
                $itStmt->bindValue(':custo', number_format($it['custo_unitario'], 2, '.', ''));
                $itStmt->bindValue(':sub', number_format($it['subtotal'], 2, '.', ''));
                $itStmt->execute();

                if ($it['catalogo_item_id'] !== null) {
                    $this->catalogoRepo->decrementStock($it['catalogo_item_id'], $it['quantidade']);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $venda = $this->repo->findById($vendaId);
        if ($venda) {
            $link = Env::appUrl('m/vendas/ver/' . $vendaId);
            $valorFmt = 'R$ ' . number_format($total, 2, ',', '.');

            AdminMirrorNotifier::notifyAdmin(
                'Nova Venda Registrada — ' . $codigo,
                [
                    'Código'      => $codigo,
                    'Cliente'     => $venda['cliente_nome'] . ' (' . $venda['cliente_documento'] . ')',
                    'Valor Total' => $valorFmt,
                    'Itens'       => (string)count($itensValidos) . ' item(ns)',
                    'Observações' => $obs ?: '-',
                ],
                $link,
                'Abrir Venda'
            );

            $htmlCliente = "<p>Registramos seu pedido de venda <strong>" . Security::esc($codigo) . "</strong> no valor total de <strong>{$valorFmt}</strong>.</p>"
                . "<p>Você pode revisar os itens, baixar o pedido/recibo em PDF timbrado e realizar a aprovação e pagamento online diretamente no portal:</p>"
                . "<p style='margin:18px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 22px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Visualizar Pedido e Pagar</a></p>";
            $txtCliente = "Olá {$venda['cliente_nome']}! Seu pedido DevSolutio {$codigo} ({$valorFmt}) está pronto. Acesse para aprovar ou pagar: {$link}";

            AdminMirrorNotifier::notifyClient(
                (string)$venda['cliente_nome'],
                (string)($venda['cliente_email'] ?? ''),
                (string)($venda['cliente_telefone'] ?? ''),
                'DevSolutio — Pedido de Venda ' . $codigo,
                $htmlCliente,
                $txtCliente
            );
        }

        return ['id' => $vendaId, 'codigo_venda' => $codigo];
    }

    /**
     * Aprova uma venda com opção de pagar agora via Mercado Pago (Pix/Cartão/Boleto) ou "Pagar Depois".
     */
    public function aprovarVenda(int $vendaId, string $formaPagamento, bool $pagarDepois): array
    {
        $venda = $this->repo->findById($vendaId);
        if (!$venda) {
            throw new RuntimeException('Venda não encontrada.');
        }
        if ($venda['status'] === 'cancelada') {
            throw new RuntimeException('Venda cancelada não pode ser aprovada.');
        }

        $mpPagamentoId = !empty($venda['mp_pagamento_id']) ? (int)$venda['mp_pagamento_id'] : null;
        if ($mpPagamentoId === null && (float)$venda['valor_total'] > 0) {
            $pagService = new PagamentoService();
            $cob = $pagService->criarCobranca([
                'cliente_id'  => (int)$venda['cliente_id'],
                'origem_tipo' => 'venda',
                'origem_id'   => $vendaId,
                'descricao'   => 'Venda ' . $venda['codigo_venda'],
                'valor'       => (float)$venda['valor_total'],
                'vencimento'  => date('Y-m-d', strtotime('+3 days')),
            ]);
            $mpPagamentoId = (int)$cob['id'];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            UPDATE vendas SET
                status = IF(status = 'paga' OR status = 'entregue', status, 'aprovada'),
                forma_pagamento = :forma,
                pagar_depois = :pd,
                mp_pagamento_id = COALESCE(:mpid, mp_pagamento_id),
                aprovado_em = COALESCE(aprovado_em, NOW())
            WHERE id = :id
        ");
        $stmt->bindValue(':forma', $formaPagamento !== '' ? $formaPagamento : ($pagarDepois ? 'pagar_depois' : 'mercadopago'));
        $stmt->bindValue(':pd', $pagarDepois ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':mpid', $mpPagamentoId, $mpPagamentoId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':id', $vendaId, PDO::PARAM_INT);
        $stmt->execute();

        AdminMirrorNotifier::notifyAdmin(
            'Venda Aprovada pelo Cliente — ' . $venda['codigo_venda'],
            [
                'Código'    => $venda['codigo_venda'],
                'Cliente'   => $venda['cliente_nome'],
                'Valor'     => 'R$ ' . number_format((float)$venda['valor_total'], 2, ',', '.'),
                'Modalidade'=> $pagarDepois ? 'Pagar Depois (pendência mantida em aberto)' : ('Pagar Agora (' . strtoupper($formaPagamento ?: 'Mercado Pago') . ')'),
            ],
            Env::appUrl('m/vendas/ver/' . $vendaId),
            'Abrir Venda'
        );

        return [
            'venda_id'        => $vendaId,
            'mp_pagamento_id' => $mpPagamentoId,
            'pagar_depois'    => $pagarDepois,
        ];
    }

    public function atualizarStatus(int $vendaId, string $status): void
    {
        if (!array_key_exists($status, self::STATUSES)) {
            throw new RuntimeException('Status inválido.');
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare("UPDATE vendas SET status = :st, pago_em = IF(:st2 = 'paga' AND pago_em IS NULL, NOW(), pago_em) WHERE id = :id");
        $stmt->bindValue(':st', $status);
        $stmt->bindValue(':st2', $status);
        $stmt->bindValue(':id', $vendaId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function atualizarVenda(int $vendaId, array $input): void
    {
        $venda = $this->repo->findById($vendaId);
        if (!$venda) {
            throw new RuntimeException('Venda não encontrada.');
        }
        if (in_array($venda['status'], ['paga', 'entregue'], true)) {
            throw new RuntimeException('Vendas já pagas ou entregues não podem ser editadas.');
        }

        $clienteId = (int)($input['cliente_id'] ?? $venda['cliente_id']);
        $pdo = Database::connection();
        $ufStmt = $pdo->prepare('SELECT estado FROM users WHERE id = :cid LIMIT 1');
        $ufStmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
        $ufStmt->execute();
        $clienteUf = strtoupper(trim((string)($ufStmt->fetchColumn() ?: 'MG')));
        $isInterestadual = $clienteUf !== '' && $clienteUf !== 'MG';

        $itensInput = $input['itens'] ?? [];
        $itensValidos = [];
        $subtotal = 0.0;
        foreach ((array)$itensInput as $it) {
            $desc = trim((string)($it['descricao'] ?? ''));
            $qtd = max(0.01, (float)str_replace(',', '.', (string)($it['quantidade'] ?? 1)));
            $unit = max(0.0, (float)str_replace(',', '.', (string)($it['valor_unitario'] ?? 0)));
            if ($desc === '') {
                continue;
            }
            $catId = !empty($it['catalogo_item_id']) ? (int)$it['catalogo_item_id'] : null;
            $catRow = $catId ? $this->catalogoRepo->findById($catId) : null;
            $sub = round($qtd * $unit, 2);
            $subtotal += $sub;
            $cfop = null;
            if ($catRow && ($catRow['tipo'] ?? 'produto') === 'produto') {
                $cfop = $isInterestadual
                    ? (string)($catRow['cfop_interestadual'] ?: '6102')
                    : (string)($catRow['cfop_interno'] ?: '5102');
            }
            $itensValidos[] = [
                'catalogo_item_id'  => $catId,
                'tipo'              => ($it['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto',
                'descricao'         => $desc,
                'unidade'           => strtoupper(substr(trim((string)($it['unidade'] ?? 'UN')), 0, 20)) ?: 'UN',
                'ncm'               => $catRow ? ($catRow['ncm'] ?: null) : null,
                'cest'              => $catRow ? ($catRow['cest'] ?: null) : null,
                'cfop'              => $cfop,
                'csosn_cst'         => $catRow ? ($catRow['csosn_cst'] ?: '102') : null,
                'origem_mercadoria' => $catRow ? (int)($catRow['origem_mercadoria'] ?? 0) : 0,
                'ean_gtin'          => $catRow ? ($catRow['ean_gtin'] ?: 'SEM GTIN') : null,
                'quantidade'        => $qtd,
                'valor_unitario'    => $unit,
                'custo_unitario'    => $catRow ? (float)($catRow['preco_custo'] ?? 0) : 0.0,
                'subtotal'          => $sub,
            ];
        }
        if (empty($itensValidos) || $subtotal <= 0) {
            throw new RuntimeException('Informe pelo menos um item válido com valor maior que zero.');
        }

        $desconto = max(0.0, (float)str_replace(',', '.', (string)($input['valor_desconto'] ?? 0)));
        $total = max(0.01, round($subtotal - $desconto, 2));
        $obs = trim((string)($input['observacoes'] ?? ''));
        $forma = trim((string)($input['forma_pagamento'] ?? ''));

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                UPDATE vendas SET
                    cliente_id = :cliente_id,
                    valor_subtotal = :subtotal,
                    valor_desconto = :desconto,
                    valor_total = :total,
                    forma_pagamento = :forma,
                    observacoes = :obs
                WHERE id = :id
            ");
            $stmt->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
            $stmt->bindValue(':subtotal', number_format($subtotal, 2, '.', ''));
            $stmt->bindValue(':desconto', number_format($desconto, 2, '.', ''));
            $stmt->bindValue(':total', number_format($total, 2, '.', ''));
            $stmt->bindValue(':forma', $forma !== '' ? $forma : null);
            $stmt->bindValue(':obs', $obs !== '' ? $obs : null);
            $stmt->bindValue(':id', $vendaId, PDO::PARAM_INT);
            $stmt->execute();

            $del = $pdo->prepare('DELETE FROM venda_itens WHERE venda_id = :vid');
            $del->bindValue(':vid', $vendaId, PDO::PARAM_INT);
            $del->execute();

            $itStmt = $pdo->prepare("
                INSERT INTO venda_itens (
                    venda_id, catalogo_item_id, tipo, descricao, unidade,
                    ncm, cest, cfop, csosn_cst, origem_mercadoria, ean_gtin,
                    quantidade, valor_unitario, custo_unitario, subtotal
                ) VALUES (
                    :vid, :cid, :tipo, :desc, :un,
                    :ncm, :cest, :cfop, :csosn_cst, :origem, :ean,
                    :qtd, :unit, :custo, :sub
                )
            ");
            foreach ($itensValidos as $it) {
                $itStmt->bindValue(':vid', $vendaId, PDO::PARAM_INT);
                $itStmt->bindValue(':cid', $it['catalogo_item_id'], $it['catalogo_item_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $itStmt->bindValue(':tipo', $it['tipo']);
                $itStmt->bindValue(':desc', $it['descricao']);
                $itStmt->bindValue(':un', $it['unidade']);
                $itStmt->bindValue(':ncm', $it['ncm']);
                $itStmt->bindValue(':cest', $it['cest']);
                $itStmt->bindValue(':cfop', $it['cfop']);
                $itStmt->bindValue(':csosn_cst', $it['csosn_cst']);
                $itStmt->bindValue(':origem', $it['origem_mercadoria'], PDO::PARAM_INT);
                $itStmt->bindValue(':ean', $it['ean_gtin']);
                $itStmt->bindValue(':qtd', number_format($it['quantidade'], 2, '.', ''));
                $itStmt->bindValue(':unit', number_format($it['valor_unitario'], 2, '.', ''));
                $itStmt->bindValue(':custo', number_format($it['custo_unitario'], 2, '.', ''));
                $itStmt->bindValue(':sub', number_format($it['subtotal'], 2, '.', ''));
                $itStmt->execute();
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
