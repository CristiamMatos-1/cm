<?php
declare(strict_types=1);

namespace Modules\Vendas\Controllers;

use app\Helpers\DocumentValidator;
use app\Helpers\Security;
use app\Helpers\UI;
use app\Services\DocumentPrintService;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Modules\Vendas\Repositories\CatalogoRepository;
use Modules\Vendas\Repositories\VendasRepository;
use Modules\Vendas\Services\VendasService;
use Throwable;

/**
 * Controller do Módulo de Vendas e Catálogo Incrementável (/m/vendas/*).
 */
final class VendasController extends ModuleController
{
    private VendasRepository $repo;
    private CatalogoRepository $catalogoRepo;
    private VendasService $service;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        $this->repo = new VendasRepository();
        $this->catalogoRepo = new CatalogoRepository();
        $this->service = new VendasService($this->repo, $this->catalogoRepo);
    }

    public function index(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $isCliente = AuthMiddleware::isCliente();
        $vendas = $isCliente
            ? $this->repo->listByCliente((int)AuthMiddleware::ownerClientId())
            : $this->repo->listAll($_GET['status'] ?? null);

        $this->renderModuleView('index', [
            'title'     => $isCliente ? 'Minhas Compras / Vendas' : 'Vendas & Catálogo',
            'vendas'    => $vendas,
            'isCliente' => $isCliente,
            'isAdmin'   => AuthMiddleware::isAdmin(),
            'statuses'  => VendasService::STATUSES,
        ]);
    }

    public function nova(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->renderModuleView('nova', [
            'title'       => 'Nova Venda',
            'clientes'    => $this->repo->listClientesAtivos(),
            'catalogo'    => $this->catalogoRepo->listAll(null, true),
            'prefillCli'  => (int)($_GET['cliente_id'] ?? 0),
        ]);
    }

    public function criar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        try {
            $itens = [];
            $descs = (array)($_POST['item_descricao'] ?? []);
            $tipos = (array)($_POST['item_tipo'] ?? []);
            $cids = (array)($_POST['item_catalogo_id'] ?? []);
            $uns = (array)($_POST['item_unidade'] ?? []);
            $qtds = (array)($_POST['item_quantidade'] ?? []);
            $vals = (array)($_POST['item_valor'] ?? []);

            foreach ($descs as $i => $desc) {
                $itens[] = [
                    'catalogo_item_id' => $cids[$i] ?? null,
                    'tipo'             => $tipos[$i] ?? 'produto',
                    'descricao'        => $desc,
                    'unidade'          => $uns[$i] ?? 'UN',
                    'quantidade'       => $qtds[$i] ?? 1,
                    'valor_unitario'   => $vals[$i] ?? 0,
                ];
            }

            $res = $this->service->criarVenda([
                'cliente_id'      => (int)($_POST['cliente_id'] ?? 0),
                'valor_desconto'  => $_POST['valor_desconto'] ?? 0,
                'forma_pagamento' => Security::sanitizeInput($_POST['forma_pagamento'] ?? ''),
                'observacoes'     => Security::sanitizeInput($_POST['observacoes'] ?? ''),
                'itens'           => $itens,
            ], (int)AuthMiddleware::userId());

            $this->flash('success', 'Venda ' . $res['codigo_venda'] . ' registrada e enviada ao cliente com sucesso!');
            $this->redirect('/m/vendas/ver/' . (int)$res['id']);
        } catch (Throwable $e) {
            $this->flash('error', 'Erro ao registrar venda: ' . $e->getMessage());
            $this->redirect('/m/vendas/nova');
        }
    }

    public function ver(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $venda = $this->repo->findById((int)$id);
        if (!$venda) {
            $this->flash('error', 'Venda não encontrada.');
            $this->redirect('/m/vendas');
        }
        AuthMiddleware::assertClientOwnership((int)$venda['cliente_id']);

        $itens = $this->repo->getItens((int)$venda['id']);
        $link = Env::appUrl('m/vendas/ver/' . (int)$venda['id']);
        $valorFmt = UI::money($venda['valor_total']);
        $waText = "Olá {$venda['cliente_nome']}! Segue seu pedido/venda DevSolutio {$venda['codigo_venda']} no valor de {$valorFmt}. Acesse para aprovar, imprimir ou pagar online: {$link}";

        $this->renderModuleView('ver', [
            'title'     => 'Venda ' . $venda['codigo_venda'],
            'venda'     => $venda,
            'itens'     => $itens,
            'isAdmin'   => AuthMiddleware::isAdmin(),
            'isCliente' => AuthMiddleware::isCliente(),
            'statuses'  => VendasService::STATUSES,
            'waLink'    => DocumentValidator::buildWhatsAppLink($venda['cliente_telefone'] ?? '', $waText),
        ]);
    }

    public function aprovar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $this->requirePost();

        $venda = $this->repo->findById((int)$id);
        if (!$venda) {
            $this->flash('error', 'Venda não encontrada.');
            $this->redirect('/m/vendas');
        }
        AuthMiddleware::assertClientOwnership((int)$venda['cliente_id']);

        $forma = Security::sanitizeInput($_POST['forma_pagamento'] ?? 'pix');
        $pagarDepois = $forma === 'pagar_depois' || !empty($_POST['pagar_depois']);

        try {
            $res = $this->service->aprovarVenda((int)$venda['id'], $forma, $pagarDepois);
            if ($pagarDepois) {
                $this->flash('success', 'Pedido aprovado com sucesso! A pendência financeira ficou registrada para pagamento posterior.');
                $this->redirect('/m/vendas/ver/' . (int)$venda['id']);
            }
            if (!empty($res['mp_pagamento_id'])) {
                $this->flash('success', 'Pedido aprovado! Finalize o pagamento no Checkout Transparente abaixo.');
                $this->redirect('/m/pagamentos/pagar/' . (int)$res['mp_pagamento_id']);
            }
        } catch (Throwable $e) {
            $this->flash('error', 'Erro ao aprovar venda: ' . $e->getMessage());
        }
        $this->redirect('/m/vendas/ver/' . (int)$venda['id']);
    }

    public function alterarStatus(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();
        try {
            $this->service->atualizarStatus((int)$id, (string)($_POST['status'] ?? 'orcamento'));
            $this->flash('success', 'Status da venda atualizado.');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/m/vendas/ver/' . (int)$id);
    }

    public function editar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $venda = $this->repo->findById((int)$id);
        if (!$venda) {
            $this->flash('error', 'Venda não encontrada.');
            $this->redirect('/m/vendas');
        }
        if (in_array($venda['status'], ['paga', 'entregue'], true)) {
            $this->flash('warning', 'Vendas já pagas ou entregues não podem ser editadas.');
            $this->redirect('/m/vendas/ver/' . (int)$id);
        }
        $this->renderModuleView('nova', [
            'title'      => 'Editar Venda ' . $venda['codigo_venda'],
            'clientes'   => $this->repo->listClientesAtivos(),
            'catalogo'   => $this->catalogoRepo->listAll(null, true),
            'prefillCli' => (int)$venda['cliente_id'],
            'venda'      => $venda,
            'vendaItens' => $this->repo->getItens((int)$venda['id']),
        ]);
    }

    public function atualizar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        try {
            $itens = [];
            $descs = (array)($_POST['item_descricao'] ?? []);
            $tipos = (array)($_POST['item_tipo'] ?? []);
            $cids = (array)($_POST['item_catalogo_id'] ?? []);
            $uns = (array)($_POST['item_unidade'] ?? []);
            $qtds = (array)($_POST['item_quantidade'] ?? []);
            $vals = (array)($_POST['item_valor'] ?? []);

            foreach ($descs as $i => $desc) {
                $itens[] = [
                    'catalogo_item_id' => $cids[$i] ?? null,
                    'tipo'             => $tipos[$i] ?? 'produto',
                    'descricao'        => $desc,
                    'unidade'          => $uns[$i] ?? 'UN',
                    'quantidade'       => $qtds[$i] ?? 1,
                    'valor_unitario'   => $vals[$i] ?? 0,
                ];
            }

            $this->service->atualizarVenda((int)$id, [
                'cliente_id'      => (int)($_POST['cliente_id'] ?? 0),
                'valor_desconto'  => $_POST['valor_desconto'] ?? 0,
                'forma_pagamento' => Security::sanitizeInput($_POST['forma_pagamento'] ?? ''),
                'observacoes'     => Security::sanitizeInput($_POST['observacoes'] ?? ''),
                'itens'           => $itens,
            ]);

            $this->flash('success', 'Venda atualizada com sucesso!');
            $this->redirect('/m/vendas/ver/' . (int)$id);
        } catch (Throwable $e) {
            $this->flash('error', 'Erro ao atualizar venda: ' . $e->getMessage());
            $this->redirect('/m/vendas/editar/' . (int)$id);
        }
    }

    public function excluir(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();
        $venda = $this->repo->findById((int)$id);
        if (!$venda) {
            $this->flash('error', 'Venda não encontrada.');
            $this->redirect('/m/vendas');
        }
        if (in_array($venda['status'], ['paga', 'entregue'], true)) {
            $this->flash('error', 'Vendas já pagas ou entregues não podem ser excluídas.');
            $this->redirect('/m/vendas');
        }
        if ($this->repo->delete((int)$id)) {
            $this->flash('success', 'Venda ' . $venda['codigo_venda'] . ' excluída com sucesso.');
        } else {
            $this->flash('error', 'Não foi possível excluir a venda.');
        }
        $this->redirect('/m/vendas');
    }

    // =========================================================================
    // IMPRESSÃO A4 & PDF TIMBRADO OFICIAL DEVSOLUTIO
    // =========================================================================

    public function imprimir(string $id): void
    {
        $this->renderPrintDocument((int)$id, false);
    }

    public function pdf(string $id): void
    {
        $this->renderPrintDocument((int)$id, true);
    }

    private function renderPrintDocument(int $id, bool $asPdf): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $venda = $this->repo->findById($id);
        if (!$venda) {
            http_response_code(404);
            exit('Venda não encontrada.');
        }
        AuthMiddleware::assertClientOwnership((int)$venda['cliente_id']);
        $itens = $this->repo->getItens($id);

        $rows = '';
        foreach ($itens as $it) {
            $rows .= '<tr>'
                . '<td>' . ($it['tipo'] === 'servico' ? 'Serviço' : 'Produto') . '</td>'
                . '<td>' . Security::esc($it['descricao']) . '</td>'
                . '<td class="center">' . rtrim(rtrim(number_format((float)$it['quantidade'], 2, ',', '.'), '0'), ',') . ' ' . Security::esc($it['unidade']) . '</td>'
                . '<td class="num">' . UI::money($it['valor_unitario']) . '</td>'
                . '<td class="num">' . UI::money($it['subtotal']) . '</td>'
                . '</tr>';
        }

        $isRecibo = in_array($venda['status'], ['paga', 'entregue'], true);
        $docTitle = ($isRecibo ? 'RECIBO / PEDIDO DE VENDA — ' : 'PEDIDO DE VENDA / PROPOSTA — ') . $venda['codigo_venda'];
        $docSub = 'Emissão: ' . UI::date($venda['created_at'], true) . ' · Status: ' . (VendasService::STATUSES[$venda['status']] ?? $venda['status']);

        $body = "
            <div class='section-title'>1. Dados do Cliente</div>
            <table class='doc-table'>
                <tr>
                    <td><strong>Cliente / Razão Social:</strong> " . Security::esc($venda['cliente_nome']) . "</td>
                    <td><strong>CPF / CNPJ:</strong> " . Security::esc($venda['cliente_documento']) . "</td>
                </tr>
                <tr>
                    <td><strong>E-mail:</strong> " . Security::esc($venda['cliente_email'] ?? '-') . "</td>
                    <td><strong>Telefone / WhatsApp:</strong> " . Security::esc($venda['cliente_telefone'] ?? '-') . "</td>
                </tr>
            </table>

            <div class='section-title'>2. Itens da Venda</div>
            <table class='doc-table'>
                <thead><tr><th>Tipo</th><th>Descrição</th><th class='center'>Qtd</th><th class='num'>Unitário</th><th class='num'>Subtotal</th></tr></thead>
                <tbody>{$rows}</tbody>
            </table>

            <div class='totals'>
                Subtotal: " . UI::money($venda['valor_subtotal']) . " &middot;
                Desconto: " . UI::money($venda['valor_desconto']) . " &middot;
                TOTAL: " . UI::money($venda['valor_total']) . "
            </div>

            " . (!empty($venda['observacoes']) ? "<div class='section-title'>3. Observações e Condições</div><div class='box'>" . nl2br(Security::esc($venda['observacoes'])) . "</div>" : "") . "

            <p>Declaramos para os devidos fins que os produtos/serviços discriminados neste documento correspondem ao pedido formalizado entre a DevSolutio e o cliente identificado acima.</p>

            <table class='signatures'>
                <tr>
                    <td><div class='sig-line'></div><small>DevSolutio Soluções em Tecnologia</small></td>
                    <td><div class='sig-line'></div><small>" . Security::esc($venda['cliente_nome']) . "</small></td>
                </tr>
            </table>
        ";

        if ($asPdf) {
            DocumentPrintService::streamPdf('Venda_' . $venda['codigo_venda'] . '.pdf', $docTitle, $docSub, $body);
        }
        echo DocumentPrintService::renderDocumentHtml(
            $docTitle,
            $docSub,
            $body,
            BASE_URL . '/m/vendas/pdf/' . $id,
            false,
            BASE_URL . '/m/vendas/ver/' . $id
        );
        exit;
    }

    // =========================================================================
    // CATÁLOGO INCREMENTÁVEL (PRODUTOS & SERVIÇOS) + ENDPOINT INLINE AJAX
    // =========================================================================

    public function catalogo(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $tipo = $_GET['tipo'] ?? null;
        $editItem = null;
        if (!empty($_GET['editar'])) {
            $editItem = $this->catalogoRepo->findById((int)$_GET['editar']);
        }
        $this->renderModuleView('catalogo', [
            'title'    => 'Catálogo Incrementável (Produtos e Serviços)',
            'itens'    => $this->catalogoRepo->listAll($tipo, false),
            'tipo'     => $tipo,
            'editItem' => $editItem,
            'isAdmin'  => AuthMiddleware::isAdmin(),
        ]);
    }

    public function salvarItemCatalogo(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'tipo'              => ($_POST['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto',
            'codigo_sku'        => Security::sanitizeInput($_POST['codigo_sku'] ?? ''),
            'nome'              => Security::sanitizeInput($_POST['nome'] ?? ''),
            'categoria'         => Security::sanitizeInput($_POST['categoria'] ?? 'Geral'),
            'descricao_tecnica' => Security::sanitizeInput($_POST['descricao_tecnica'] ?? ''),
            'preco_padrao'      => Security::parseMoney($_POST['preco_padrao'] ?? '0'),
            'unidade'           => Security::sanitizeInput($_POST['unidade'] ?? 'UN'),
            'controla_estoque'  => !empty($_POST['controla_estoque']) ? 1 : 0,
            'estoque_atual'     => (int)($_POST['estoque_atual'] ?? 0),
        ];

        if ($data['nome'] === '') {
            $this->flash('error', 'Informe o nome do produto ou serviço.');
            $this->redirect('/m/vendas/catalogo');
        }

        if ($id > 0) {
            $existing = $this->catalogoRepo->findById($id);
            $data['ativo'] = $existing ? (int)$existing['ativo'] : 1;
            $this->catalogoRepo->update($id, $data);
            $this->flash('success', 'Item atualizado no catálogo.');
        } else {
            $this->catalogoRepo->create($data);
            $this->flash('success', 'Novo item adicionado ao catálogo incrementável!');
        }
        $this->redirect('/m/vendas/catalogo');
    }

    public function toggleItemCatalogo(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();
        $this->catalogoRepo->toggleActive((int)$id);
        $this->flash('success', 'Status do item alterado.');
        $this->redirect('/m/vendas/catalogo');
    }

    public function excluirItemCatalogo(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();
        if ($this->catalogoRepo->delete((int)$id)) {
            $this->flash('success', 'Item removido do catálogo.');
        } else {
            $this->flash('error', 'Item não encontrado.');
        }
        $this->redirect('/m/vendas/catalogo');
    }

    /**
     * Endpoint JSON AJAX para incrementar o catálogo NA HORA ao montar Venda, Orçamento ou OS!
     */
    public function catalogoRapido(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $tipo = $_GET['tipo'] ?? null;
            $this->json(['success' => true, 'itens' => $this->catalogoRepo->listAll($tipo, true)]);
        }

        $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        if (!Security::validateCsrfToken($csrf)) {
            $this->json(['success' => false, 'message' => 'Token CSRF inválido.'], 403);
        }

        $nome = Security::sanitizeInput($_POST['nome'] ?? '');
        if ($nome === '') {
            $this->json(['success' => false, 'message' => 'Nome do item é obrigatório.'], 422);
        }

        $id = $this->catalogoRepo->create([
            'tipo'              => ($_POST['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto',
            'codigo_sku'        => Security::sanitizeInput($_POST['codigo_sku'] ?? ''),
            'nome'              => $nome,
            'categoria'         => Security::sanitizeInput($_POST['categoria'] ?? 'Geral'),
            'descricao_tecnica' => Security::sanitizeInput($_POST['descricao_tecnica'] ?? ''),
            'preco_padrao'      => (float)str_replace(',', '.', (string)($_POST['preco_padrao'] ?? 0)),
            'unidade'           => Security::sanitizeInput($_POST['unidade'] ?? 'UN'),
            'controla_estoque'  => !empty($_POST['controla_estoque']) ? 1 : 0,
            'estoque_atual'     => (int)($_POST['estoque_atual'] ?? 0),
        ]);

        $item = $this->catalogoRepo->findById($id);
        $this->json(['success' => true, 'message' => 'Item salvo no catálogo!', 'item' => $item]);
    }
}
