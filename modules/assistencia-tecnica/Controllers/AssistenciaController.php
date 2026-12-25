<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Controllers;

use app\Helpers\MailHelper;
use app\Helpers\Security;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Config\SchemaMigrator;
use Config\StorageGuard;
use Modules\AssistenciaTecnica\Repositories\OrdemServicoRepository;
use Modules\AssistenciaTecnica\Services\LaborPricingService;
use Modules\AssistenciaTecnica\Services\OrdemServicoService;
use Modules\AssistenciaTecnica\Services\RelatorioPdfService;

class AssistenciaController extends ModuleController
{
    private OrdemServicoRepository $repo;
    private OrdemServicoService $service;
    private RelatorioPdfService $pdfService;
    private LaborPricingService $pricingService;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        SchemaMigrator::ensureIfNeeded();
        $this->repo = new OrdemServicoRepository();
        $this->service = new OrdemServicoService($this->repo);
        $this->pdfService = new RelatorioPdfService();
        $this->pricingService = new LaborPricingService();
    }

    public function index(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);

        $statusFilter = Security::sanitizeInput($_GET['status'] ?? '');
        if ($statusFilter !== '' && !isset(OrdemServicoService::STATUSES[$statusFilter])) {
            $statusFilter = '';
        }

        $isStaff = !AuthMiddleware::isCliente();
        $ordens = $isStaff
            ? $this->repo->listAll($statusFilter ?: null)
            : $this->repo->listByClient((int)AuthMiddleware::ownerClientId());

        $this->renderModuleView('index', [
            'title'        => 'Assistência Técnica (Ordens de Serviço)',
            'ordens'       => $ordens,
            'isStaff'      => $isStaff,
            'isAdmin'      => AuthMiddleware::isAdmin(),
            'statusLabels' => OrdemServicoService::STATUSES,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * Catálogo de Mão de Obra Especializada (Nova Lima - MG) — edição de preços e cadastro com sugestão de mercado.
     * ATENÇÃO: Custo operacional e Lucro Líquido final só são exibidos quando $isAdmin === true!
     */
    public function servicos(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);

        $busca = Security::sanitizeInput($_GET['q'] ?? '');
        $editId = (int)($_GET['editar'] ?? 0);
        $editing = $editId > 0 ? $this->repo->findLaborCatalogById($editId) : null;

        $this->renderModuleView('servicos', [
            'title'         => 'Tabela de Mão de Obra Especializada — Nova Lima / MG',
            'servicos'      => $this->repo->listLaborCatalog(false, $busca),
            'busca'         => $busca,
            'editing'       => $editing,
            'isAdmin'       => AuthMiddleware::isAdmin(),
            'categorias'    => LaborPricingService::CATEGORIAS,
            'codigosLc116'  => LaborPricingService::CODIGOS_LC116,
            'issPadrao'     => LaborPricingService::ISS_NOVA_LIMA_PADRAO,
            'federalPadrao' => LaborPricingService::FEDERAL_SERVICO_PADRAO,
        ]);
    }

    public function salvarServico(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $isAdmin = AuthMiddleware::isAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $nome = Security::sanitizeInput($_POST['nome'] ?? '');
        $categoria = Security::sanitizeInput($_POST['categoria'] ?? 'Manutenção Geral');
        $descricao = Security::sanitizeInput($_POST['descricao_tecnica'] ?? '');
        $valorPadrao = max(0.0, Security::parseMoney($_POST['valor_padrao'] ?? '0'));
        $aliqIss = max(0.0, min(5.0, Security::parseMoney($_POST['aliquota_iss'] ?? (string)LaborPricingService::ISS_NOVA_LIMA_PADRAO)));
        $aliqFed = max(0.0, min(35.0, Security::parseMoney($_POST['aliquota_federal'] ?? (string)LaborPricingService::FEDERAL_SERVICO_PADRAO)));
        $codigoLc = Security::sanitizeInput($_POST['codigo_servico_lc116'] ?? '14.01');
        if (!isset(LaborPricingService::CODIGOS_LC116[$codigoLc])) {
            $codigoLc = '14.01';
        }

        if ($nome === '' || $valorPadrao <= 0) {
            $this->flash('error', 'Informe o nome do serviço de mão de obra e um preço válido maior que zero.');
            $this->redirect('/m/assistencia-tecnica/servicos' . ($id > 0 ? '?editar=' . $id : ''));
        }

        if ($isAdmin) {
            $custo = max(0.0, Security::parseMoney($_POST['custo_operacional'] ?? '0'));
        } else {
            // Técnico não altera custo operacional interno: preserva valor existente ou usa estimativa de mercado
            $existente = $id > 0 ? $this->repo->findLaborCatalogById($id) : null;
            if ($existente) {
                $custo = (float)$existente['custo_operacional'];
            } else {
                $sug = $this->pricingService->sugerirPrecoServico($nome, $descricao, $categoria, $aliqIss, $aliqFed);
                $custo = (float)$sug['custo_sugerido'];
            }
        }

        $ativo = $id > 0 ? (!empty($_POST['ativo']) ? 1 : 0) : 1;

        $this->repo->saveLaborCatalogItem([
            'nome'                 => $nome,
            'categoria'            => $categoria,
            'descricao_tecnica'    => $descricao,
            'valor_padrao'         => $valorPadrao,
            'custo_operacional'    => $custo,
            'aliquota_iss'         => $aliqIss,
            'aliquota_federal'     => $aliqFed,
            'codigo_servico_lc116' => $codigoLc,
            'ativo'                => $ativo,
        ], $id > 0 ? $id : null);

        $this->flash('success', $id > 0 ? 'Serviço de mão de obra atualizado com sucesso!' : 'Novo serviço de mão de obra cadastrado com sucesso!');
        $this->redirect('/m/assistencia-tecnica/servicos');
    }

    public function toggleServico(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $this->repo->toggleLaborCatalogItem((int)$id);
        $this->flash('success', 'Status do serviço atualizado no catálogo.');
        $this->redirect('/m/assistencia-tecnica/servicos');
    }

    /**
     * Analisa um serviço digitado e retorna sugestão de preço de mercado (Nova Lima / BH - MG)
     * e incidência de impostos. Lucro líquido e custo só são enviados para Administradores!
     */
    public function sugerirPrecoServico(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);

        $src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
        $nome = Security::sanitizeInput((string)($src['nome'] ?? ''));
        $descricao = Security::sanitizeInput((string)($src['descricao'] ?? ''));
        $categoria = Security::sanitizeInput((string)($src['categoria'] ?? ''));

        $iss = isset($src['aliquota_iss']) && trim((string)$src['aliquota_iss']) !== ''
            ? Security::parseMoney((string)$src['aliquota_iss'])
            : null;
        $fed = isset($src['aliquota_federal']) && trim((string)$src['aliquota_federal']) !== ''
            ? Security::parseMoney((string)$src['aliquota_federal'])
            : null;
        $isAdmin = AuthMiddleware::isAdmin();
        $custo = ($isAdmin && isset($src['custo_operacional']) && trim((string)$src['custo_operacional']) !== '')
            ? Security::parseMoney((string)$src['custo_operacional'])
            : null;

        $resultado = $this->pricingService->sugerirPrecoServico($nome, $descricao, $categoria, $iss, $fed, $custo);

        if (!$isAdmin) {
            unset($resultado['custo_sugerido'], $resultado['lucro_liquido'], $resultado['margem_lucro_pct']);
        }

        $this->json(['ok' => true, 'is_admin' => $isAdmin, 'sugestao' => $resultado]);
    }

    public function ativosCliente(string $clienteId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->json(['ok' => true, 'ativos' => $this->repo->getAssetsByClient((int)$clienteId)]);
    }

    public function nova(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $catalogoRepo = new \Modules\Vendas\Repositories\CatalogoRepository();

        $this->renderModuleView('nova', [
            'title'             => 'Abrir Ordem de Serviço — Computador / Notebook',
            'clientes'          => $this->repo->getClients(),
            'tecnicos'          => $this->repo->getTechnicians(),
            'checklistItems'    => OrdemServicoService::CHECKLIST_ITEMS,
            'selectedClienteId' => (int)($_GET['cliente_id'] ?? 0),
            'laborCatalog'      => $this->repo->listLaborCatalog(true),
            'hardwareCatalog'   => $catalogoRepo->listHardwareForOs(),
            'isAdmin'           => AuthMiddleware::isAdmin(),
            'codigosLc116'      => LaborPricingService::CODIGOS_LC116,
            'issPadrao'         => LaborPricingService::ISS_NOVA_LIMA_PADRAO,
            'federalPadrao'     => LaborPricingService::FEDERAL_SERVICO_PADRAO,
            'tributoPecaPadrao' => LaborPricingService::TRIBUTO_PECA_PADRAO,
        ]);
    }

    public function salvar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $isAdmin = AuthMiddleware::isAdmin();

        $checklist = [];
        $postedChecklist = $_POST['checklist'] ?? [];
        foreach (OrdemServicoService::CHECKLIST_ITEMS as $key => $label) {
            $checklist[$key] = is_array($postedChecklist) && in_array($key, $postedChecklist, true);
        }

        // Itens separados de Mão de Obra
        $laborItems = [];
        $moDescs = $_POST['mao_obra_descricao'] ?? [];
        $moCatIds = $_POST['mao_obra_catalogo_id'] ?? [];
        $moQtds = $_POST['mao_obra_quantidade'] ?? [];
        $moValores = $_POST['mao_obra_valor'] ?? [];
        $moCustos = $_POST['mao_obra_custo'] ?? [];
        $moIss = $_POST['mao_obra_iss'] ?? [];
        $moFed = $_POST['mao_obra_federal'] ?? [];
        $moLc = $_POST['mao_obra_lc116'] ?? [];

        if (is_array($moDescs)) {
            foreach ($moDescs as $idx => $desc) {
                $cleanDesc = Security::sanitizeInput((string)$desc);
                $catId = !empty($moCatIds[$idx]) ? (int)$moCatIds[$idx] : null;
                $qtd = max(1, (int)($moQtds[$idx] ?? 1));
                $val = max(0.0, Security::parseMoney((string)($moValores[$idx] ?? '0')));
                if ($cleanDesc === '' && !$catId) {
                    continue;
                }
                if ($val <= 0 && $catId) {
                    $catRow = $this->repo->findLaborCatalogById($catId);
                    if ($catRow) {
                        $val = (float)$catRow['valor_padrao'];
                    }
                }
                if ($val <= 0) {
                    continue;
                }
                $custo = null;
                if ($isAdmin && isset($moCustos[$idx]) && trim((string)$moCustos[$idx]) !== '') {
                    $custo = max(0.0, Security::parseMoney((string)$moCustos[$idx]));
                }
                $laborItems[] = [
                    'servico_catalogo_id'  => $catId,
                    'descricao'            => $cleanDesc,
                    'quantidade'           => $qtd,
                    'valor_unitario'       => $val,
                    'custo_unitario'       => $custo,
                    'aliquota_iss'         => isset($moIss[$idx]) && trim((string)$moIss[$idx]) !== '' ? Security::parseMoney((string)$moIss[$idx]) : LaborPricingService::ISS_NOVA_LIMA_PADRAO,
                    'aliquota_federal'     => isset($moFed[$idx]) && trim((string)$moFed[$idx]) !== '' ? Security::parseMoney((string)$moFed[$idx]) : LaborPricingService::FEDERAL_SERVICO_PADRAO,
                    'codigo_servico_lc116' => Security::sanitizeInput((string)($moLc[$idx] ?? '14.01')) ?: '14.01',
                ];
            }
        }

        $usouPecas = !empty($_POST['usou_pecas']);
        $hardwareItems = [];
        $pecaCatIds = $_POST['peca_catalogo_id'] ?? [];
        $pecaDescs = $_POST['peca_descricao'] ?? [];
        $pecaQtds = $_POST['peca_quantidade'] ?? [];
        $pecaValores = $_POST['peca_valor'] ?? [];
        $pecaCustos = $_POST['peca_custo'] ?? [];

        if ($usouPecas && is_array($pecaDescs)) {
            foreach ($pecaDescs as $idx => $desc) {
                $cleanDesc = Security::sanitizeInput((string)$desc);
                $hwCatId = !empty($pecaCatIds[$idx]) ? (int)$pecaCatIds[$idx] : null;
                $qtd = max(1, (int)($pecaQtds[$idx] ?? 1));
                $val = max(0.0, Security::parseMoney((string)($pecaValores[$idx] ?? '0')));
                $custoPeca = ($isAdmin && isset($pecaCustos[$idx]) && trim((string)$pecaCustos[$idx]) !== '')
                    ? max(0.0, Security::parseMoney((string)$pecaCustos[$idx]))
                    : null;
                if ($cleanDesc !== '' || $hwCatId) {
                    $hardwareItems[] = [
                        'catalogo_item_id' => $hwCatId,
                        'descricao'        => $cleanDesc,
                        'quantidade'       => $qtd,
                        'valor_unitario'   => $val,
                        'custo_unitario'   => $custoPeca,
                    ];
                }
            }
        }

        $dados = [
            'cliente_id'          => (int)($_POST['cliente_id'] ?? 0),
            'tecnico_id'          => !empty($_POST['tecnico_id']) ? (int)$_POST['tecnico_id'] : AuthMiddleware::userId(),
            'asset_id'            => !empty($_POST['asset_id']) ? (int)$_POST['asset_id'] : null,
            'tipo_equipamento'    => in_array($_POST['tipo_equipamento'] ?? '', ['notebook', 'desktop'], true) ? $_POST['tipo_equipamento'] : 'notebook',
            'marca'               => Security::sanitizeInput($_POST['marca'] ?? ''),
            'modelo'              => Security::sanitizeInput($_POST['modelo'] ?? ''),
            'numero_serie'        => Security::sanitizeInput($_POST['numero_serie'] ?? ''),
            'acessorios_deixados' => Security::sanitizeInput($_POST['acessorios_deixados'] ?? ''),
            'descricao_servico'   => Security::sanitizeInput($_POST['descricao_servico'] ?? ''),
            'defeito_relatado'    => Security::sanitizeInput($_POST['defeito_relatado'] ?? ''),
            'laudo_inicial'       => Security::sanitizeInput($_POST['laudo_inicial'] ?? ''),
            'solucao_aplicada'    => Security::sanitizeInput($_POST['solucao_aplicada'] ?? ''),
            'usou_pecas'          => $usouPecas ? 1 : 0,
            'pecas_trocadas'      => Security::sanitizeInput($_POST['pecas_trocadas'] ?? ''),
            'valor_mao_obra'      => max(0.0, Security::parseMoney($_POST['valor_mao_obra'] ?? '0')),
            'checklist_entrada'   => json_encode($checklist, JSON_UNESCAPED_UNICODE),
        ];

        if ($dados['cliente_id'] <= 0 || $dados['marca'] === '' || $dados['modelo'] === '' || $dados['defeito_relatado'] === '') {
            $this->flash('error', 'Preencha cliente, marca, modelo e defeito apresentado pelo cliente.');
            $this->redirect('/m/assistencia-tecnica/nova');
        }

        $res = $this->service->openOrder($dados, $_FILES['fotos'] ?? [], (int)AuthMiddleware::userId(), $hardwareItems, $laborItems);
        $osNova = $this->repo->findById((int)$res['id']);
        if ($osNova) {
            $linkOs = Env::appUrl('m/assistencia-tecnica/aprovar/' . rawurlencode((string)$osNova['token_aprovacao']));
            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Nova Ordem de Serviço — ' . $osNova['codigo_os'],
                [
                    'Código OS'   => $osNova['codigo_os'],
                    'Cliente'     => $osNova['cliente_nome'] ?? '-',
                    'Equipamento' => $osNova['marca'] . ' ' . $osNova['modelo'],
                    'Defeito'     => $osNova['defeito_relatado'],
                    'Total'       => 'R$ ' . number_format((float)$osNova['valor_total'], 2, ',', '.'),
                ],
                Env::appUrl('m/assistencia-tecnica/ver/' . (int)$osNova['id']),
                'Abrir OS'
            );
            \app\Services\AdminMirrorNotifier::notifyClient(
                (string)($osNova['cliente_nome'] ?? 'Cliente'),
                (string)($osNova['cliente_email'] ?? ''),
                (string)($osNova['cliente_telefone'] ?? ''),
                'Ordem de Serviço Aberta — ' . $osNova['codigo_os'] . ' | DevSolutio',
                '<p>Sua Ordem de Serviço <strong>' . Security::esc($osNova['codigo_os']) . '</strong> (' . Security::esc($osNova['marca'] . ' ' . $osNova['modelo']) . ') foi aberta.</p>'
                    . '<p><strong>Defeito relatado:</strong> ' . Security::esc($osNova['defeito_relatado']) . '</p>'
                    . '<p><a href="' . Security::esc($linkOs) . '" style="display:inline-block;padding:10px 18px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Acompanhar / Aprovar OS</a></p>',
                "Olá " . ($osNova['cliente_nome'] ?? '') . "! Sua OS *" . $osNova['codigo_os'] . "* (" . $osNova['marca'] . " " . $osNova['modelo'] . ") foi registrada na DevSolutio. Acompanhe/aprove pelo link: " . $linkOs
            );
        }

        if (!empty($res['upload_errors'])) {
            $this->flash('warning', 'OS aberta, mas alguns arquivos foram recusados: ' . implode(' ', $res['upload_errors']));
        } else {
            $this->flash('success', 'Ordem de Serviço aberta com sucesso!');
        }
        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$res['id']);
    }

    public function ver(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $os = $this->repo->findById((int)$id);
        if (!$os) {
            $this->flash('error', 'Ordem de Serviço não encontrada.');
            $this->redirect('/m/assistencia-tecnica');
        }
        AuthMiddleware::assertClientOwnership((int)$os['cliente_id']);

        $itens = $this->repo->getBudgetItems((int)$os['id']);
        $isStaff = !AuthMiddleware::isCliente();
        $isAdmin = AuthMiddleware::isAdmin();
        $resumoFinanceiro = $this->pricingService->calcularResumoFinanceiroOs($itens);

        // Blindagem RBAC: nunca passa chaves de custo/lucro para a view quando não for Administrador
        if (!$isAdmin) {
            unset(
                $resumoFinanceiro['custo_mao_obra'],
                $resumoFinanceiro['custo_pecas'],
                $resumoFinanceiro['custo_total'],
                $resumoFinanceiro['lucro_liquido'],
                $resumoFinanceiro['margem_lucro_pct']
            );
        }

        $hardwareCatalog = $isStaff
            ? (new \Modules\Vendas\Repositories\CatalogoRepository())->listHardwareForOs((string)($os['tipo_equipamento'] ?? 'notebook'))
            : [];

        $this->renderModuleView('ver', [
            'title'            => 'OS ' . $os['codigo_os'],
            'os'               => $os,
            'checklist'        => json_decode((string)($os['checklist_entrada'] ?? '{}'), true) ?: [],
            'checklistItems'   => OrdemServicoService::CHECKLIST_ITEMS,
            'itens'            => $itens,
            'resumoFinanceiro' => $resumoFinanceiro,
            'laborCatalog'     => $isStaff ? $this->repo->listLaborCatalog(true) : [],
            'hardwareCatalog'  => $hardwareCatalog,
            'codigosLc116'     => LaborPricingService::CODIGOS_LC116,
            'issPadrao'        => LaborPricingService::ISS_NOVA_LIMA_PADRAO,
            'federalPadrao'    => LaborPricingService::FEDERAL_SERVICO_PADRAO,
            'fotos'            => $this->repo->getPhotos((int)$os['id']),
            'logs'             => $this->repo->getApprovalLogs((int)$os['id']),
            'tecnicos'         => $isStaff ? $this->repo->getTechnicians() : [],
            'statusLabels'     => OrdemServicoService::STATUSES,
            'isStaff'          => $isStaff,
            'isAdmin'          => $isAdmin,
            'approvalLink'     => Env::appUrl('m/assistencia-tecnica/aprovar/' . rawurlencode($os['token_aprovacao'])),
        ]);
    }

    public function atualizarBancada(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $os = $this->repo->findById((int)$id);
        if (!$os) {
            $this->flash('error', 'OS não encontrada.');
            $this->redirect('/m/assistencia-tecnica');
        }

        $status = (string)($_POST['status'] ?? $os['status']);
        if (!isset(OrdemServicoService::STATUSES[$status])) {
            $status = $os['status'];
        }

        $orcStatus = (string)($_POST['orcamento_status'] ?? $os['orcamento_status']);
        if (!in_array($orcStatus, ['rascunho', 'aguardando_aprovacao', 'aprovado', 'recusado'], true)) {
            $orcStatus = $os['orcamento_status'];
        }
        if ($status === 'aguardando_aprovacao' && $orcStatus === 'rascunho') {
            $orcStatus = 'aguardando_aprovacao';
        }

        $directLaborPrice = isset($_POST['valor_mao_obra']) && trim((string)$_POST['valor_mao_obra']) !== ''
            ? max(0.0, Security::parseMoney($_POST['valor_mao_obra']))
            : null;

        $this->service->updateBench((int)$id, [
            'tecnico_id'        => !empty($_POST['tecnico_id']) ? (int)$_POST['tecnico_id'] : $os['tecnico_id'],
            'status'            => $status,
            'descricao_servico' => Security::sanitizeInput($_POST['descricao_servico'] ?? ($os['descricao_servico'] ?? '')),
            'defeito_relatado'  => Security::sanitizeInput($_POST['defeito_relatado'] ?? $os['defeito_relatado']),
            'laudo_inicial'     => Security::sanitizeInput($_POST['laudo_inicial'] ?? ''),
            'diagnostico_final' => Security::sanitizeInput($_POST['diagnostico_final'] ?? ''),
            'solucao_aplicada'  => Security::sanitizeInput($_POST['solucao_aplicada'] ?? ''),
            'usou_pecas'        => !empty($_POST['usou_pecas']) ? 1 : 0,
            'pecas_trocadas'    => Security::sanitizeInput($_POST['pecas_trocadas'] ?? ''),
            'garantia_dias'     => (int)($_POST['garantia_dias'] ?? 90),
            'orcamento_status'  => $orcStatus,
        ], $directLaborPrice);

        \app\Services\AdminMirrorNotifier::notifyAdmin(
            'OS Atualizada — ' . $os['codigo_os'] . ' (' . (OrdemServicoService::STATUSES[$status] ?? $status) . ')',
            [
                'Código OS' => $os['codigo_os'],
                'Cliente'   => $os['cliente_nome'] ?? '-',
                'Status'    => OrdemServicoService::STATUSES[$status] ?? $status,
                'Orçamento' => $orcStatus,
            ],
            Env::appUrl('m/assistencia-tecnica/ver/' . (int)$id),
            'Abrir OS'
        );

        $this->flash('success', 'Ordem de Serviço, laudo técnico e valores atualizados com sucesso.');
        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$id);
    }

    public function adicionarItem(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $isAdmin = AuthMiddleware::isAdmin();
        $tipo = (string)($_POST['tipo'] ?? 'mao_obra');
        $meta = [
            'servico_catalogo_id'  => !empty($_POST['servico_catalogo_id']) ? (int)$_POST['servico_catalogo_id'] : null,
            'catalogo_item_id'     => !empty($_POST['catalogo_item_id']) ? (int)$_POST['catalogo_item_id'] : null,
            'aliquota_iss'         => isset($_POST['aliquota_iss']) && trim((string)$_POST['aliquota_iss']) !== '' ? Security::parseMoney((string)$_POST['aliquota_iss']) : null,
            'aliquota_federal'     => isset($_POST['aliquota_federal']) && trim((string)$_POST['aliquota_federal']) !== '' ? Security::parseMoney((string)$_POST['aliquota_federal']) : null,
            'codigo_servico_lc116' => Security::sanitizeInput((string)($_POST['codigo_servico_lc116'] ?? '')),
        ];
        if ($isAdmin && isset($_POST['custo_unitario']) && trim((string)$_POST['custo_unitario']) !== '') {
            $meta['custo_unitario'] = max(0.0, Security::parseMoney((string)$_POST['custo_unitario']));
        }

        try {
            $this->service->addItem(
                (int)$id,
                $tipo,
                Security::sanitizeInput($_POST['descricao'] ?? ''),
                (int)($_POST['quantidade'] ?? 1),
                Security::parseMoney($_POST['valor_unitario'] ?? '0'),
                $meta
            );
            $this->flash('success', $tipo === 'mao_obra' ? 'Serviço de mão de obra adicionado à OS!' : 'Hardware / peça adicionado à OS com ficha NF-e!');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$id);
    }

    public function editarItem(string $itemId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $isAdmin = AuthMiddleware::isAdmin();
        $payload = [
            'descricao'      => Security::sanitizeInput((string)($_POST['descricao'] ?? '')),
            'quantidade'     => max(1, (int)($_POST['quantidade'] ?? 1)),
            'valor_unitario' => max(0.0, Security::parseMoney((string)($_POST['valor_unitario'] ?? '0'))),
        ];
        if (isset($_POST['aliquota_iss']) && trim((string)$_POST['aliquota_iss']) !== '') {
            $payload['aliquota_iss'] = Security::parseMoney((string)$_POST['aliquota_iss']);
        }
        if (isset($_POST['aliquota_federal']) && trim((string)$_POST['aliquota_federal']) !== '') {
            $payload['aliquota_federal'] = Security::parseMoney((string)$_POST['aliquota_federal']);
        }
        if ($isAdmin && isset($_POST['custo_unitario']) && trim((string)$_POST['custo_unitario']) !== '') {
            $payload['custo_unitario'] = max(0.0, Security::parseMoney((string)$_POST['custo_unitario']));
        }

        $ordemId = $this->service->updateItem((int)$itemId, $payload);
        $this->flash($ordemId ? 'success' : 'error', $ordemId ? 'Item atualizado e totais/impostos recalculados.' : 'Item não encontrado.');
        $this->redirect($ordemId ? '/m/assistencia-tecnica/ver/' . $ordemId : '/m/assistencia-tecnica');
    }

    public function removerItem(string $itemId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $ordemId = $this->service->removeItem((int)$itemId);
        $this->flash($ordemId ? 'success' : 'error', $ordemId ? 'Item removido.' : 'Item não encontrado.');
        $this->redirect($ordemId ? '/m/assistencia-tecnica/ver/' . $ordemId : '/m/assistencia-tecnica');
    }

    public function uploadFoto(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $os = $this->repo->findById((int)$id);
        if (!$os || empty($_FILES['foto'])) {
            $this->flash('error', 'OS ou foto inválida.');
            $this->redirect('/m/assistencia-tecnica');
        }

        $categoria = in_array($_POST['categoria'] ?? '', ['entrada', 'bancada', 'saida'], true) ? $_POST['categoria'] : 'bancada';
        $legenda = Security::sanitizeInput($_POST['legenda'] ?? '');

        $stored = StorageGuard::storeUploadedFile($_FILES['foto'], 'assistencia/os_' . (int)$id, StorageGuard::ALLOWED_IMAGES);
        if ($stored['ok']) {
            $this->repo->addPhoto((int)$id, (int)AuthMiddleware::userId(), $categoria, $stored, $legenda ?: null);
            $this->flash('success', 'Foto anexada com segurança.');
        } else {
            $this->flash('error', $stored['error'] ?? 'Falha no upload.');
        }
        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$id);
    }

    public function verFoto(string $photoId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $foto = $this->repo->findPhotoById((int)$photoId);
        if (!$foto) {
            http_response_code(404);
            exit('Foto não encontrada.');
        }
        AuthMiddleware::assertClientOwnership((int)$foto['cliente_id']);
        StorageGuard::streamFile($foto['caminho_storage'], $foto['nome_original'], true);
    }

    /**
     * Página pública segura de aprovação/recusa do orçamento da OS.
     * Exibe itens de mão de obra separados, peças e incidência tributária de Nova Lima - MG (NUNCA custo ou lucro).
     */
    public function aprovar(string $token): void
    {
        $os = $this->repo->findByToken($token);
        $itens = $os ? $this->repo->getBudgetItems((int)$os['id']) : [];
        $resumo = $this->pricingService->calcularResumoFinanceiroOs($itens);
        unset(
            $resumo['custo_mao_obra'],
            $resumo['custo_pecas'],
            $resumo['custo_total'],
            $resumo['lucro_liquido'],
            $resumo['margem_lucro_pct']
        );

        $this->renderModuleView('aprovar_publico', [
            'os'               => $os,
            'itens'            => $itens,
            'resumoFinanceiro' => $resumo,
            'statusLabels'     => OrdemServicoService::STATUSES,
        ], false);
    }

    public function decidirOrcamento(): void
    {
        $this->requirePost();

        $token = trim((string)($_POST['token'] ?? ''));
        $acao = trim((string)($_POST['acao'] ?? ''));
        $obs = Security::sanitizeInput($_POST['observacao'] ?? '');

        $res = $this->service->decideBudgetByToken(
            $token,
            $acao,
            $obs !== '' ? $obs : null,
            AuthMiddleware::clientIp(),
            AuthMiddleware::userAgent()
        );

        if ($res['ok'] && !empty($res['ordem_id'])) {
            $osAtual = $this->repo->findById((int)$res['ordem_id']);
            if ($osAtual) {
                \app\Services\AdminMirrorNotifier::notifyAdmin(
                    'Orçamento de OS ' . strtoupper($acao) . ' — ' . $osAtual['codigo_os'],
                    [
                        'Código OS'  => $osAtual['codigo_os'],
                        'Cliente'    => $osAtual['cliente_nome'] ?? '-',
                        'Decisão'    => strtoupper($acao),
                        'Valor'      => 'R$ ' . number_format((float)$osAtual['valor_total'], 2, ',', '.'),
                        'Observação' => $obs ?: '-',
                    ],
                    Env::appUrl('m/assistencia-tecnica/ver/' . (int)$osAtual['id']),
                    'Abrir OS',
                    $acao === 'aprovado'
                );
            }
        }

        $this->flash($res['ok'] ? 'success' : 'error', $res['message']);
        $this->redirect('/m/assistencia-tecnica/aprovar/' . rawurlencode($token));
    }

    /**
     * Visualização HTML limpa do Relatório Técnico Final para impressão.
     */
    public function relatorio(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $os = $this->repo->findById((int)$id);
        if (!$os) {
            http_response_code(404);
            exit('Ordem de Serviço não encontrada.');
        }
        AuthMiddleware::assertClientOwnership((int)$os['cliente_id']);

        echo $this->pdfService->renderHtml($os, $this->repo->getBudgetItems((int)$os['id']), false);
        exit;
    }

    /**
     * Exportação em PDF do Relatório Técnico Final (Dompdf).
     */
    public function relatorioPdf(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE]);
        $os = $this->repo->findById((int)$id);
        if (!$os) {
            http_response_code(404);
            exit('Ordem de Serviço não encontrada.');
        }
        AuthMiddleware::assertClientOwnership((int)$os['cliente_id']);

        $itens = $this->repo->getBudgetItems((int)$os['id']);
        $pdfBytes = $this->pdfService->generatePdfBytes($os, $itens);

        if ($pdfBytes === null) {
            $this->flash('warning', 'Dompdf ainda não instalado via Composer; exibindo versão HTML otimizada para Impressão/PDF.');
            echo $this->pdfService->renderHtml($os, $itens, false);
            exit;
        }

        $filename = 'Relatorio_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $os['codigo_os']) . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . (string)strlen($pdfBytes));
        echo $pdfBytes;
        exit;
    }

    /**
     * Envia automaticamente o Relatório Técnico Final ao cliente (e-mail com anexo PDF + WhatsApp opcional).
     */
    public function enviarRelatorio(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $os = $this->repo->findById((int)$id);
        if (!$os || empty($os['cliente_email'])) {
            $this->flash('error', 'OS não encontrada ou cliente sem e-mail cadastrado.');
            $this->redirect('/m/assistencia-tecnica');
        }

        $itens = $this->repo->getBudgetItems((int)$os['id']);
        $pdfBytes = $this->pdfService->generatePdfBytes($os, $itens);
        $attachments = [];
        if ($pdfBytes !== null) {
            $attachments[] = [
                'content'  => $pdfBytes,
                'filename' => 'Relatorio_' . $os['codigo_os'] . '.pdf',
                'mime'     => 'application/pdf',
            ];
        }

        $reportLink = Env::appUrl('m/assistencia-tecnica/relatorio/' . (int)$os['id']);
        $html = "<p>O serviço da sua Ordem de Serviço <strong>" . Security::esc($os['codigo_os']) . "</strong> (" . Security::esc($os['marca'] . ' ' . $os['modelo']) . ") foi concluído!</p>"
            . "<p><strong>Diagnóstico:</strong> " . nl2br(Security::esc($os['diagnostico_final'] ?: ($os['laudo_inicial'] ?: '-'))) . "</p>"
            . "<p><strong>Solução Aplicada:</strong> " . nl2br(Security::esc($os['solucao_aplicada'] ?: '-')) . "</p>"
            . "<p><strong>Peças Trocadas:</strong> " . nl2br(Security::esc($os['pecas_trocadas'] ?: 'Nenhuma')) . "</p>"
            . "<p><strong>Garantia:</strong> " . (int)$os['garantia_dias'] . " dias &middot; <strong>Total:</strong> R$ " . number_format((float)$os['valor_total'], 2, ',', '.') . "</p>"
            . "<p style='margin:20px 0;'><a href='" . Security::esc($reportLink) . "' style='display:inline-block;padding:12px 22px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Abrir Relatório Técnico Completo</a></p>";

        $sent = MailHelper::enviarEmail(
            $os['cliente_email'],
            $os['cliente_nome'],
            'Relatório Técnico Final - ' . $os['codigo_os'],
            $html,
            $attachments
        );

        if ($sent) {
            $this->repo->markReportSent((int)$os['id']);
            $this->flash('success', 'Relatório Técnico enviado com sucesso ao e-mail do cliente!');
        } else {
            $this->flash('error', 'Não foi possível enviar o e-mail. Verifique as credenciais SMTP no .env.');
        }

        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$os['id']);
    }
}
