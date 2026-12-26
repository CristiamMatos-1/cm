<?php
declare(strict_types=1);

namespace Modules\Vendas\Controllers;

use app\Helpers\DocumentValidator;
use app\Helpers\Security;
use app\Helpers\UI;
use app\Services\AuditLogService;
use app\Services\DocumentPrintService;
use app\Services\MercadoLivrePriceService;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Config\SchemaMigrator;
use Modules\Vendas\Repositories\CatalogoRepository;
use Modules\Vendas\Repositories\VendasRepository;
use Modules\Vendas\Services\HardwareCatalogService;
use Modules\Vendas\Services\VendasService;
use Throwable;

/**
 * Controller do Módulo de Vendas e Catálogo Unificado de Hardware (Desktop & Notebook) + NF-e (/m/vendas/*).
 */
final class VendasController extends ModuleController
{
    private VendasRepository $repo;
    private CatalogoRepository $catalogoRepo;
    private VendasService $service;
    private HardwareCatalogService $hardwareService;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        SchemaMigrator::ensureIfNeeded();
        $this->repo = new VendasRepository();
        $this->catalogoRepo = new CatalogoRepository();
        $this->service = new VendasService($this->repo, $this->catalogoRepo);
        $this->hardwareService = new HardwareCatalogService();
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

    private function sanitizeCatalogoForJs(array $itens, bool $isAdmin): array
    {
        if ($isAdmin) {
            return $itens;
        }
        return array_map(static function (array $it): array {
            unset($it['preco_custo']);
            return $it;
        }, $itens);
    }

    public function nova(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $isAdmin = AuthMiddleware::isAdmin();
        $this->renderModuleView('nova', [
            'title'              => 'Nova Venda',
            'clientes'           => $this->repo->listClientesAtivos(),
            'catalogo'           => $this->sanitizeCatalogoForJs($this->catalogoRepo->listAll(null, true), $isAdmin),
            'prefillCli'         => (int)($_GET['cliente_id'] ?? 0),
            'isAdmin'            => $isAdmin,
            'plataformas'        => HardwareCatalogService::PLATAFORMAS,
            'categoriasHardware' => HardwareCatalogService::CATEGORIAS_HARDWARE,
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
            'isStaff'   => !AuthMiddleware::isCliente(),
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
        $isAdmin = AuthMiddleware::isAdmin();
        $this->renderModuleView('nova', [
            'title'              => 'Editar Venda ' . $venda['codigo_venda'],
            'clientes'           => $this->repo->listClientesAtivos(),
            'catalogo'           => $this->sanitizeCatalogoForJs($this->catalogoRepo->listAll(null, true), $isAdmin),
            'prefillCli'         => (int)$venda['cliente_id'],
            'venda'              => $venda,
            'vendaItens'         => $this->repo->getItens((int)$venda['id']),
            'isAdmin'            => $isAdmin,
            'plataformas'        => HardwareCatalogService::PLATAFORMAS,
            'categoriasHardware' => HardwareCatalogService::CATEGORIAS_HARDWARE,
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
            $fiscalInfo = [];
            if (!empty($it['ncm'])) {
                $fiscalInfo[] = 'NCM: ' . Security::esc((string)$it['ncm']);
            }
            if (!empty($it['cfop'])) {
                $fiscalInfo[] = 'CFOP: ' . Security::esc((string)$it['cfop']);
            }
            if (!empty($it['csosn_cst'])) {
                $fiscalInfo[] = 'CSOSN: ' . Security::esc((string)$it['csosn_cst']);
            }
            $fiscalLine = !empty($fiscalInfo)
                ? '<br><small style="color:#475569;">' . implode(' · ', $fiscalInfo) . '</small>'
                : '';

            $rows .= '<tr>'
                . '<td>' . ($it['tipo'] === 'servico' ? 'Serviço' : 'Produto') . '</td>'
                . '<td>' . Security::esc($it['descricao']) . $fiscalLine . '</td>'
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

            <div class='section-title'>2. Itens da Venda (com Classificação Fiscal NF-e)</div>
            <table class='doc-table'>
                <thead><tr><th>Tipo</th><th>Descrição / Dados Fiscais</th><th class='center'>Qtd</th><th class='num'>Unitário</th><th class='num'>Subtotal</th></tr></thead>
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
    // CATÁLOGO UNIFICADO DE HARDWARE (DESKTOP & NOTEBOOK) + NF-e + BUSCA MERCADO
    // =========================================================================

    public function catalogo(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $tipo = Security::sanitizeInput((string)($_GET['tipo'] ?? ''));
        $plataforma = Security::sanitizeInput((string)($_GET['plataforma'] ?? ''));
        $busca = Security::sanitizeInput((string)($_GET['q'] ?? ''));
        $editItem = null;
        if (!empty($_GET['editar'])) {
            $editItem = $this->catalogoRepo->findById((int)$_GET['editar']);
        }
        $this->renderModuleView('catalogo', [
            'title'              => 'Catálogo de Hardware (Desktop & Notebook), Produtos e NF-e',
            'itens'              => $this->catalogoRepo->listAll($tipo !== '' ? $tipo : null, false, $plataforma !== '' ? $plataforma : null, $busca),
            'filtroTipo'         => $tipo,
            'filtroPlataforma'   => strtoupper($plataforma),
            'busca'              => $busca,
            'editItem'           => $editItem,
            'isAdmin'            => AuthMiddleware::isAdmin(),
            'plataformas'        => HardwareCatalogService::PLATAFORMAS,
            'origens'            => HardwareCatalogService::ORIGENS_MERCADORIA,
            'csosnOptions'       => HardwareCatalogService::CSOSN_OPTIONS,
            'categoriasHardware' => HardwareCatalogService::CATEGORIAS_HARDWARE,
        ]);
    }

    /**
     * Endpoint GET JSON para busca automática de valores praticados no mercado + ficha fiscal NF-e.
     * ATENÇÃO: Custo estimado e Lucro Líquido só são enviados para Administradores!
     */
    public function buscarPrecoHardware(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
        $termo = Security::sanitizeInput((string)($src['nome'] ?? ($src['q'] ?? '')));
        $plataforma = Security::sanitizeInput((string)($src['plataforma'] ?? ''));
        $isAdmin = AuthMiddleware::isAdmin();

        $custoInformado = ($isAdmin && isset($src['preco_custo']) && trim((string)$src['preco_custo']) !== '')
            ? Security::parseMoney((string)$src['preco_custo'])
            : null;

        if ($termo === '') {
            $this->json(['ok' => false, 'message' => 'Informe o nome/modelo do hardware para pesquisar o preço de mercado.'], 422);
        }

        $res = $this->hardwareService->buscarMercadoHardware($termo, $plataforma, $custoInformado, true);
        if (!$isAdmin) {
            unset($res['preco_custo_estimado'], $res['lucro_liquido'], $res['margem_lucro_pct']);
        }

        $this->json(['ok' => true, 'is_admin' => $isAdmin, 'pesquisa' => $res]);
    }

    /**
     * Endpoint GET JSON para pesquisa e referência de preços no Mercado Livre Brasil (MLB).
     * Utilizado nos módulos de Vendas & Catálogo, Orçamentos e Serviços Avulsos.
     */
    public function pesquisarMercadoLivre(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_ENGENHEIRO]);
        $src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
        $termo = Security::sanitizeInput((string)($src['q'] ?? ($src['termo'] ?? ($src['nome'] ?? ''))));
        $plataforma = Security::sanitizeInput((string)($src['plataforma'] ?? ''));

        if ($termo === '') {
            $this->json(['ok' => false, 'message' => 'Informe o produto, peça ou equipamento para pesquisar no Mercado Livre.'], 422);
        }

        $mlService = new MercadoLivrePriceService();
        $res = $mlService->pesquisar($termo, $plataforma);

        $this->json([
            'ok'       => true,
            'is_admin' => AuthMiddleware::isAdmin(),
            'pesquisa' => $res,
        ]);
    }

    private function extractCatalogoPostData(bool $isAdmin, ?array $existing = null): array
    {
        $nome = Security::sanitizeInput($_POST['nome'] ?? '');
        $tipo = ($_POST['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto';
        $plataforma = strtoupper(Security::sanitizeInput($_POST['plataforma'] ?? ($tipo === 'servico' ? 'GERAL' : 'AMBOS')));
        if (!in_array($plataforma, ['DESKTOP', 'NOTEBOOK', 'AMBOS', 'GERAL'], true)) {
            $plataforma = 'GERAL';
        }

        // Preço de custo protegido: apenas Admin edita livremente
        if ($isAdmin) {
            $precoCusto = max(0.0, Security::parseMoney((string)($_POST['preco_custo'] ?? '0')));
        } elseif ($existing) {
            $precoCusto = (float)($existing['preco_custo'] ?? 0);
        } else {
            $auto = $this->hardwareService->buscarMercadoHardware($nome, $plataforma, null, false);
            $precoCusto = (float)($auto['preco_custo_estimado'] ?? 0);
        }

        // Auto-preenche NCM/CFOP se produto for salvo sem NCM informado
        $ncm = Security::sanitizeInput($_POST['ncm'] ?? '');
        $cest = Security::sanitizeInput($_POST['cest'] ?? '');
        $cfopInt = Security::sanitizeInput($_POST['cfop_interno'] ?? '5102');
        $cfopExt = Security::sanitizeInput($_POST['cfop_interestadual'] ?? '6102');
        if ($tipo === 'produto' && $ncm === '' && $nome !== '') {
            $autoFiscal = $this->hardwareService->buscarMercadoHardware($nome, $plataforma, null, false);
            $ncm = (string)$autoFiscal['ncm'];
            if ($cest === '') {
                $cest = (string)$autoFiscal['cest'];
            }
        }

        $mlMinRaw = trim((string)($_POST['ml_preco_min'] ?? ''));
        $mlMedRaw = trim((string)($_POST['ml_preco_medio'] ?? ''));
        $mlMaxRaw = trim((string)($_POST['ml_preco_max'] ?? ''));
        $mlUrl = trim((string)($_POST['ml_url_referencia'] ?? ($existing['ml_url_referencia'] ?? '')));
        $mlDt = trim((string)($_POST['ml_consultado_em'] ?? ($existing['ml_consultado_em'] ?? '')));

        return [
            'tipo'                   => $tipo,
            'plataforma'             => $plataforma,
            'codigo_sku'             => Security::sanitizeInput($_POST['codigo_sku'] ?? ''),
            'ean_gtin'               => Security::sanitizeInput($_POST['ean_gtin'] ?? 'SEM GTIN') ?: 'SEM GTIN',
            'ncm'                    => $ncm,
            'cest'                   => $cest,
            'cfop_interno'           => $cfopInt ?: '5102',
            'cfop_interestadual'     => $cfopExt ?: '6102',
            'origem_mercadoria'      => (int)($_POST['origem_mercadoria'] ?? 0),
            'csosn_cst'              => Security::sanitizeInput($_POST['csosn_cst'] ?? '102') ?: '102',
            'aliquota_icms'          => Security::parseMoney((string)($_POST['aliquota_icms'] ?? '18.00')),
            'aliquota_pis'           => Security::parseMoney((string)($_POST['aliquota_pis'] ?? '0.65')),
            'aliquota_cofins'        => Security::parseMoney((string)($_POST['aliquota_cofins'] ?? '3.00')),
            'aliquota_ipi'           => Security::parseMoney((string)($_POST['aliquota_ipi'] ?? '0.00')),
            'aliquota_tributo_aprox' => Security::parseMoney((string)($_POST['aliquota_tributo_aprox'] ?? '4.00')),
            'nome'                   => $nome,
            'marca'                  => Security::sanitizeInput($_POST['marca'] ?? ''),
            'modelo'                 => Security::sanitizeInput($_POST['modelo'] ?? ''),
            'categoria'              => Security::sanitizeInput($_POST['categoria'] ?? 'Geral'),
            'descricao_tecnica'      => Security::sanitizeInput($_POST['descricao_tecnica'] ?? ''),
            'preco_padrao'           => Security::parseMoney((string)($_POST['preco_padrao'] ?? '0')),
            'preco_custo'            => $precoCusto,
            'unidade'                => Security::sanitizeInput($_POST['unidade'] ?? 'UN'),
            'controla_estoque'       => !empty($_POST['controla_estoque']) ? 1 : 0,
            'estoque_atual'          => (int)($_POST['estoque_atual'] ?? 0),
            'garantia_meses'         => (int)($_POST['garantia_meses'] ?? 12),
            'fornecedor_ref'         => Security::sanitizeInput($_POST['fornecedor_ref'] ?? ''),
            'ml_preco_min'           => $mlMinRaw !== '' ? Security::parseMoney($mlMinRaw) : ($existing['ml_preco_min'] ?? null),
            'ml_preco_medio'         => $mlMedRaw !== '' ? Security::parseMoney($mlMedRaw) : ($existing['ml_preco_medio'] ?? null),
            'ml_preco_max'           => $mlMaxRaw !== '' ? Security::parseMoney($mlMaxRaw) : ($existing['ml_preco_max'] ?? null),
            'ml_url_referencia'      => $mlUrl !== '' ? $mlUrl : null,
            'ml_consultado_em'       => $mlDt !== '' ? $mlDt : null,
            'margem_lucro_padrao'    => isset($_POST['margem_lucro_padrao']) && $_POST['margem_lucro_padrao'] !== ''
                ? Security::parseMoney((string)$_POST['margem_lucro_padrao'])
                : (float)($existing['margem_lucro_padrao'] ?? 30.00),
        ];
    }

    public function salvarItemCatalogo(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $id = (int)($_POST['id'] ?? 0);
        $isAdmin = AuthMiddleware::isAdmin();
        $existing = $id > 0 ? $this->catalogoRepo->findById($id) : null;
        $data = $this->extractCatalogoPostData($isAdmin, $existing);

        if ($data['nome'] === '') {
            $this->flash('error', 'Informe o nome do hardware, produto ou serviço.');
            $this->redirect('/m/vendas/catalogo');
        }

        if ($id > 0) {
            $data['ativo'] = $existing ? (int)$existing['ativo'] : 1;
            $this->catalogoRepo->update($id, $data);
            AuditLogService::registrar('vendas_catalogo', 'atualizar_item', 'catalogo_itens', $id, 'Atualizado item do catálogo: ' . $data['nome'], ['preco_padrao' => $data['preco_padrao'], 'ncm' => $data['ncm']]);
            $this->flash('success', 'Item atualizado no catálogo com ficha fiscal NF-e!');
        } else {
            $newId = $this->catalogoRepo->create($data);
            AuditLogService::registrar('vendas_catalogo', 'criar_item', 'catalogo_itens', $newId, 'Novo item no catálogo: ' . $data['nome'], ['preco_padrao' => $data['preco_padrao'], 'ncm' => $data['ncm']]);
            $this->flash('success', 'Novo item cadastrado no catálogo unificado (disponível em Vendas e OS)!');
        }
        $this->redirect('/m/vendas/catalogo');
    }

    public function toggleItemCatalogo(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();
        $this->catalogoRepo->toggleActive((int)$id);
        AuditLogService::registrar('vendas_catalogo', 'alternar_status', 'catalogo_itens', (int)$id, 'Status ativo/inativo alterado no catálogo #' . (int)$id);
        $this->flash('success', 'Status do item alterado.');
        $this->redirect('/m/vendas/catalogo');
    }

    public function excluirItemCatalogo(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();
        if ($this->catalogoRepo->delete((int)$id)) {
            AuditLogService::registrar('vendas_catalogo', 'excluir_item', 'catalogo_itens', (int)$id, 'Item removido do catálogo #' . (int)$id);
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
        $isAdmin = AuthMiddleware::isAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $tipo = $_GET['tipo'] ?? null;
            $plat = $_GET['plataforma'] ?? null;
            $this->json([
                'success' => true,
                'itens'   => $this->sanitizeCatalogoForJs($this->catalogoRepo->listAll($tipo, true, $plat), $isAdmin),
            ]);
        }

        $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        if (!Security::validateCsrfToken($csrf)) {
            $this->json(['success' => false, 'message' => 'Token CSRF inválido.'], 403);
        }

        $data = $this->extractCatalogoPostData($isAdmin, null);
        if ($data['nome'] === '') {
            $this->json(['success' => false, 'message' => 'Nome do item é obrigatório.'], 422);
        }

        $id = $this->catalogoRepo->create($data);
        $item = $this->catalogoRepo->findById($id);
        if ($item && !$isAdmin) {
            unset($item['preco_custo']);
        }
        $this->json(['success' => true, 'message' => 'Item salvo no catálogo unificado!', 'item' => $item]);
    }
}
