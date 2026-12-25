<?php
declare(strict_types=1);

namespace Modules\EstruturaRede\Controllers;

use app\Helpers\Security;
use app\Services\DocumentPrintService;
use Config\AuthMiddleware;
use Config\ModuleController;
use Config\SchemaMigrator;
use Config\StorageGuard;
use Modules\EstruturaRede\Repositories\RedeRepository;
use Modules\EstruturaRede\Services\RedeService;

/**
 * Controller do módulo Estrutura de Rede e Cabeamento Estruturado (/m/estrutura-rede).
 */
class EstruturaRedeController extends ModuleController
{
    private RedeRepository $repo;
    private RedeService $service;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        SchemaMigrator::ensureIfNeeded();
        $this->repo = new RedeRepository();
        $this->service = new RedeService($this->repo);
    }

    private function isStaff(): bool
    {
        return in_array(AuthMiddleware::role(), [
            AuthMiddleware::ROLE_SUPERADMIN,
            AuthMiddleware::ROLE_ADMIN,
            AuthMiddleware::ROLE_ENGENHEIRO,
            AuthMiddleware::ROLE_TECNICO,
        ], true);
    }

    private function requireStaff(): void
    {
        AuthMiddleware::requireRoles([
            AuthMiddleware::ROLE_ADMIN,
            AuthMiddleware::ROLE_ENGENHEIRO,
            AuthMiddleware::ROLE_TECNICO,
        ]);
    }

    private function requireProjectAccess(int $projetoId): array
    {
        AuthMiddleware::requireRoles([
            AuthMiddleware::ROLE_ADMIN,
            AuthMiddleware::ROLE_ENGENHEIRO,
            AuthMiddleware::ROLE_TECNICO,
            AuthMiddleware::ROLE_CLIENTE,
        ]);

        $projeto = $this->repo->findProjetoById($projetoId);
        if (!$projeto) {
            $this->flash('error', 'Projeto de Estrutura de Rede não encontrado.');
            $this->redirect('/m/estrutura-rede');
        }

        if (!$this->isStaff()) {
            $ownerClientId = (int)AuthMiddleware::ownerClientId();
            if ((int)$projeto['cliente_id'] !== $ownerClientId || !AuthMiddleware::hasClientPermission('ver_projetos')) {
                $this->flash('error', 'Acesso não autorizado a este projeto.');
                $this->redirect('/m/estrutura-rede');
            }
        }

        return $projeto;
    }

    // =========================================================================
    // LISTAGEM DE PROJETOS / OS DE ESTRUTURA DE REDE
    // =========================================================================

    public function index(): void
    {
        AuthMiddleware::requireRoles([
            AuthMiddleware::ROLE_ADMIN,
            AuthMiddleware::ROLE_ENGENHEIRO,
            AuthMiddleware::ROLE_TECNICO,
            AuthMiddleware::ROLE_CLIENTE,
        ]);

        $isStaff = $this->isStaff();
        $isAdmin = AuthMiddleware::isAdmin();

        if (!$isStaff && !AuthMiddleware::hasClientPermission('ver_projetos')) {
            $this->flash('error', 'Você não possui permissão para visualizar projetos.');
            $this->redirect('/client');
        }

        $filters = [
            'tipo_projeto' => trim((string)($_GET['tipo'] ?? '')),
            'status'       => trim((string)($_GET['status'] ?? '')),
            'busca'        => trim((string)($_GET['q'] ?? '')),
        ];

        $projetos = $isStaff
            ? $this->repo->listProjetos(null, $filters)
            : $this->repo->listProjetos((int)AuthMiddleware::ownerClientId(), $filters);

        $this->renderModuleView('index', [
            'title'         => 'Estrutura de Rede e Cabeamento',
            'projetos'      => $projetos,
            'filters'       => $filters,
            'isStaff'       => $isStaff,
            'isAdmin'       => $isAdmin,
            'statusLabels'  => RedeService::STATUS_PROJETO,
            'tipoLabels'    => RedeService::TIPO_PROJETO,
        ]);
    }

    // =========================================================================
    // SUBMÓDULO A: CATÁLOGO TÉCNICO E KITS (MATERIAIS NF-e vs. SERVIÇOS NFS-e)
    // =========================================================================

    public function catalogo(): void
    {
        $this->requireStaff();

        $filtroTipo = strtoupper(trim((string)($_GET['tipo'] ?? '')));
        $busca = trim((string)($_GET['q'] ?? ''));
        $editId = (int)($_GET['editar'] ?? 0);

        $itensSimples = $this->repo->listCatalogo(
            in_array($filtroTipo, ['MATERIAL', 'SERVICO'], true) ? $filtroTipo : null,
            0,
            false,
            $busca
        );
        $todosSimplesAtivos = $this->repo->listCatalogo(null, 0, true);
        $kits = $this->repo->getAllKitsWithComponents(false);
        $itemEdicao = $editId > 0 ? $this->repo->findCatalogoById($editId) : null;

        $this->renderModuleView('catalogo', [
            'title'              => 'Catálogo Técnico & Kits de Rede',
            'itensSimples'       => $itensSimples,
            'todosSimplesAtivos' => $todosSimplesAtivos,
            'kits'               => $kits,
            'itemEdicao'         => $itemEdicao,
            'filtroTipo'         => $filtroTipo,
            'busca'              => $busca,
            'unidades'           => RedeService::UNIDADES,
            'csrf_token'         => Security::generateCsrfToken(),
        ]);
    }

    public function salvarItemCatalogo(): void
    {
        $this->requireStaff();
        $this->requirePost();

        $id = (int)($_POST['id'] ?? 0);
        $nome = Security::sanitizeInput($_POST['nome'] ?? '');
        $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'MATERIAL')));
        $unidade = strtoupper(trim((string)($_POST['unidade'] ?? 'UN')));
        $isKit = !empty($_POST['is_kit']) ? 1 : 0;

        if ($nome === '') {
            $this->flash('error', 'Informe o nome do item ou kit.');
            $this->redirect('/m/estrutura-rede/catalogo');
        }
        if (!in_array($tipo, ['MATERIAL', 'SERVICO'], true)) {
            $tipo = 'MATERIAL';
        }
        if (!array_key_exists($unidade, RedeService::UNIDADES)) {
            $unidade = 'UN';
        }

        try {
            $savedId = $this->repo->saveCatalogoItem([
                'codigo_sku'        => Security::sanitizeInput($_POST['codigo_sku'] ?? ''),
                'nome'              => $nome,
                'descricao'         => Security::sanitizeInput($_POST['descricao'] ?? ''),
                'categoria'         => Security::sanitizeInput($_POST['categoria'] ?? ''),
                'tipo'              => $tipo,
                'unidade'           => $unidade,
                'aplica_perda_cabo' => ($tipo === 'MATERIAL' && !$isKit && !empty($_POST['aplica_perda_cabo'])) ? 1 : 0,
                'custo'             => (float)Security::parseMoney($_POST['custo'] ?? '0'),
                'preco_venda'       => (float)Security::parseMoney($_POST['preco_venda'] ?? '0'),
                'is_kit'            => $isKit,
                'ativo'             => 1,
            ], $id > 0 ? $id : null);

            if ($isKit && $id > 0) {
                $this->repo->syncKitTotals($savedId);
            }

            $this->flash('success', ($isKit ? 'Kit' : 'Item') . ' salvo com sucesso no Catálogo Técnico!');
        } catch (\Throwable $e) {
            error_log('[EstruturaRede::salvarItemCatalogo] ' . $e->getMessage());
            $this->flash('error', 'Não foi possível salvar o item (verifique se o código SKU já existe).');
        }

        $this->redirect('/m/estrutura-rede/catalogo' . ($isKit ? '#kits' : ''));
    }

    public function toggleItemCatalogo(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $itemId = (int)$id;
        if ($itemId > 0) {
            $this->repo->toggleCatalogoAtivo($itemId);
            $this->flash('success', 'Status do item atualizado.');
        }
        $this->redirect('/m/estrutura-rede/catalogo');
    }

    public function salvarKitComponente(): void
    {
        $this->requireStaff();
        $this->requirePost();

        $kitId = (int)($_POST['kit_id'] ?? 0);
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qtd = (float)str_replace(',', '.', (string)($_POST['quantidade'] ?? '1'));

        if ($kitId <= 0 || $itemId <= 0 || $qtd <= 0) {
            $this->flash('error', 'Selecione um insumo/serviço e informe uma quantidade válida.');
            $this->redirect('/m/estrutura-rede/catalogo#kits');
        }

        $this->repo->addKitComponent($kitId, $itemId, $qtd);
        $this->flash('success', 'Componente adicionado à composição do Kit!');
        $this->redirect('/m/estrutura-rede/catalogo#kit-' . $kitId);
    }

    public function removerKitComponente(string $kitId = '0', string $vinculoId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $kId = (int)$kitId;
        $vId = (int)$vinculoId;
        if ($kId > 0 && $vId > 0) {
            $this->repo->removeKitComponent($kId, $vId);
            $this->flash('success', 'Componente removido do Kit.');
        }
        $this->redirect('/m/estrutura-rede/catalogo#kit-' . $kId);
    }

    public function popularCatalogoPadrao(): void
    {
        $this->requireStaff();
        $this->requirePost();

        $criados = $this->service->popularCatalogoPadrao();
        if ($criados > 0) {
            $this->flash('success', "{$criados} item(ns)/kit padrão Cat6 adicionados ao Catálogo Técnico!");
        } else {
            $this->flash('info', 'Os itens e kits padrão Cat6 já estavam cadastrados.');
        }
        $this->redirect('/m/estrutura-rede/catalogo');
    }

    // =========================================================================
    // SUBMÓDULO B: PROJETOS / OS DE REDE & ORÇAMENTO TÉCNICO
    // =========================================================================

    public function novo(): void
    {
        $this->requireStaff();

        $prefillCliente = (int)($_GET['cliente_id'] ?? 0);
        $prefillOs = (int)($_GET['os_id'] ?? 0);

        $this->renderModuleView('novo', [
            'title'            => 'Novo Projeto / OS de Estrutura de Rede',
            'clientes'         => $this->repo->getClients(),
            'funcionarios'     => $this->repo->getStaff(),
            'ordens'           => $this->repo->getOrdensServico(),
            'prefillCliente'   => $prefillCliente,
            'prefillOs'        => $prefillOs,
            'tipoLabels'       => RedeService::TIPO_PROJETO,
            'alturaLabels'     => RedeService::TRABALHO_ALTURA,
            'csrf_token'       => Security::generateCsrfToken(),
        ]);
    }

    public function salvarProjeto(): void
    {
        $this->requireStaff();
        $this->requirePost();

        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $titulo = Security::sanitizeInput($_POST['titulo'] ?? '');

        if ($clienteId <= 0 || $titulo === '') {
            $this->flash('error', 'Selecione o cliente e informe o título do projeto de rede.');
            $this->redirect('/m/estrutura-rede/novo');
        }

        $tipoProjeto = (string)($_POST['tipo_projeto'] ?? 'NOVA_ESTRUTURA');
        if (!array_key_exists($tipoProjeto, RedeService::TIPO_PROJETO)) {
            $tipoProjeto = 'NOVA_ESTRUTURA';
        }

        $altura = (string)($_POST['trabalho_altura'] ?? 'NAO');
        if (!array_key_exists($altura, RedeService::TRABALHO_ALTURA)) {
            $altura = 'NAO';
        }

        $perda = max(0.0, min(50.0, (float)str_replace(',', '.', (string)($_POST['percentual_perda_cabo'] ?? '15'))));
        $bdi   = max(0.0, min(100.0, (float)str_replace(',', '.', (string)($_POST['percentual_bdi'] ?? '0'))));

        $projetoId = $this->repo->createProjeto([
            'cliente_id'               => $clienteId,
            'os_id'                    => (int)($_POST['os_id'] ?? 0) ?: null,
            'responsavel_id'           => (int)($_POST['responsavel_id'] ?? ($_SESSION['user_id'] ?? 0)) ?: null,
            'titulo'                   => $titulo,
            'tipo_projeto'             => $tipoProjeto,
            'status'                   => 'LEVANTAMENTO',
            'endereco_obra'            => Security::sanitizeInput($_POST['endereco_obra'] ?? ''),
            'distancia_media_rack_m'   => str_replace(',', '.', (string)($_POST['distancia_media_rack_m'] ?? '')),
            'tipo_infraestrutura'      => Security::sanitizeInput($_POST['tipo_infraestrutura'] ?? ''),
            'trabalho_altura'          => $altura,
            'qtd_pontos_estimada'      => (int)($_POST['qtd_pontos_estimada'] ?? 0),
            'observacoes_levantamento' => Security::sanitizeInput($_POST['observacoes_levantamento'] ?? ''),
            'percentual_perda_cabo'    => $perda,
            'percentual_bdi'           => $bdi,
            'validade_orcamento'       => !empty($_POST['validade_orcamento']) ? $_POST['validade_orcamento'] : date('Y-m-d', strtotime('+15 days')),
            'condicoes_comerciais'     => Security::sanitizeInput($_POST['condicoes_comerciais'] ?? ''),
            'data_inicio'              => !empty($_POST['data_inicio']) ? $_POST['data_inicio'] : null,
            'data_previsao'            => !empty($_POST['data_previsao']) ? $_POST['data_previsao'] : null,
        ]);

        $this->flash('success', 'Projeto de Estrutura de Rede criado! Monte agora o orçamento técnico ou registre o levantamento.');
        $this->redirect('/m/estrutura-rede/ver/' . $projetoId);
    }

    public function ver(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $isStaff = $this->isStaff();

        $itensOrcamento = $this->repo->getOrcamentoItens($projetoId);
        $materiais = array_values(array_filter($itensOrcamento, static fn($i) => $i['tipo'] === 'MATERIAL'));
        $servicos  = array_values(array_filter($itensOrcamento, static fn($i) => $i['tipo'] === 'SERVICO'));

        $this->renderModuleView('ver', [
            'title'          => $projeto['codigo_projeto'] . ' — ' . $projeto['titulo'],
            'projeto'        => $projeto,
            'isStaff'        => $isStaff,
            'materiais'      => $materiais,
            'servicos'       => $servicos,
            'catalogoItens'  => $isStaff ? $this->repo->listCatalogo(null, 0, true) : [],
            'kits'           => $isStaff ? $this->repo->getAllKitsWithComponents(true) : [],
            'funcionarios'   => $isStaff ? $this->repo->getStaff() : [],
            'ordens'         => $isStaff ? $this->repo->getOrdensServico((int)$projeto['cliente_id']) : [],
            'contadores'     => $this->repo->getContadoresProjeto($projetoId),
            'statusLabels'   => RedeService::STATUS_PROJETO,
            'tipoLabels'     => RedeService::TIPO_PROJETO,
            'alturaLabels'   => RedeService::TRABALHO_ALTURA,
            'unidades'       => RedeService::UNIDADES,
            'csrf_token'     => Security::generateCsrfToken(),
        ]);
    }

    public function salvarLevantamento(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $projeto = $this->repo->findProjetoById($projetoId);
        if (!$projeto) {
            $this->redirect('/m/estrutura-rede');
        }

        $status = (string)($_POST['status'] ?? $projeto['status']);
        if (!array_key_exists($status, RedeService::STATUS_PROJETO)) {
            $status = $projeto['status'];
        }
        $tipoProjeto = (string)($_POST['tipo_projeto'] ?? $projeto['tipo_projeto']);
        if (!array_key_exists($tipoProjeto, RedeService::TIPO_PROJETO)) {
            $tipoProjeto = $projeto['tipo_projeto'];
        }
        $altura = (string)($_POST['trabalho_altura'] ?? $projeto['trabalho_altura']);
        if (!array_key_exists($altura, RedeService::TRABALHO_ALTURA)) {
            $altura = 'NAO';
        }

        $perda = max(0.0, min(50.0, (float)str_replace(',', '.', (string)($_POST['percentual_perda_cabo'] ?? $projeto['percentual_perda_cabo']))));
        $bdi   = max(0.0, min(100.0, (float)str_replace(',', '.', (string)($_POST['percentual_bdi'] ?? $projeto['percentual_bdi']))));
        $desc  = max(0.0, (float)Security::parseMoney($_POST['desconto_valor'] ?? '0'));

        $this->repo->updateProjeto($projetoId, [
            'os_id'                    => (int)($_POST['os_id'] ?? 0) ?: null,
            'responsavel_id'           => (int)($_POST['responsavel_id'] ?? 0) ?: null,
            'titulo'                   => Security::sanitizeInput($_POST['titulo'] ?? $projeto['titulo']),
            'tipo_projeto'             => $tipoProjeto,
            'status'                   => $status,
            'endereco_obra'            => Security::sanitizeInput($_POST['endereco_obra'] ?? ''),
            'distancia_media_rack_m'   => str_replace(',', '.', (string)($_POST['distancia_media_rack_m'] ?? '')),
            'tipo_infraestrutura'      => Security::sanitizeInput($_POST['tipo_infraestrutura'] ?? ''),
            'trabalho_altura'          => $altura,
            'qtd_pontos_estimada'      => (int)($_POST['qtd_pontos_estimada'] ?? 0),
            'observacoes_levantamento' => Security::sanitizeInput($_POST['observacoes_levantamento'] ?? ''),
            'percentual_perda_cabo'    => $perda,
            'percentual_bdi'           => $bdi,
            'desconto_valor'           => $desc,
            'validade_orcamento'       => !empty($_POST['validade_orcamento']) ? $_POST['validade_orcamento'] : null,
            'condicoes_comerciais'     => Security::sanitizeInput($_POST['condicoes_comerciais'] ?? ''),
            'data_inicio'              => !empty($_POST['data_inicio']) ? $_POST['data_inicio'] : null,
            'data_previsao'            => !empty($_POST['data_previsao']) ? $_POST['data_previsao'] : null,
        ]);

        // Recalcula todos os itens do orçamento caso perda de cabo, BDI ou desconto tenham sido alterados
        $this->service->recalcularOrcamento($projetoId);

        $this->flash('success', 'Levantamento técnico e parâmetros de cálculo atualizados com sucesso!');
        $this->redirect('/m/estrutura-rede/ver/' . $projetoId);
    }

    public function adicionarKitOrcamento(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $kitId = (int)($_POST['kit_id'] ?? 0);
        $qtdKits = (float)str_replace(',', '.', (string)($_POST['quantidade_kits'] ?? '1'));

        if ($projetoId <= 0 || $kitId <= 0 || $qtdKits <= 0) {
            $this->flash('error', 'Selecione um Kit e informe uma quantidade válida.');
            $this->redirect('/m/estrutura-rede/ver/' . $projetoId . '#orcamento');
        }

        $count = $this->service->explodirKitNoOrcamento($projetoId, $kitId, $qtdKits);
        if ($count > 0) {
            $this->flash('success', "Kit aplicado com sucesso ({$count} item(ns) separados em Materiais e Mão de Obra)!");
        } else {
            $this->flash('error', 'Este Kit ainda não possui componentes cadastrados no Catálogo.');
        }

        $this->redirect('/m/estrutura-rede/ver/' . $projetoId . '#orcamento');
    }

    public function adicionarItemOrcamento(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $projeto = $this->repo->findProjetoById($projetoId);
        if (!$projeto) {
            $this->redirect('/m/estrutura-rede');
        }

        $catId = (int)($_POST['catalogo_item_id'] ?? 0);
        $qtdBase = max(0.01, (float)str_replace(',', '.', (string)($_POST['quantidade_base'] ?? '1')));

        if ($catId > 0) {
            $cat = $this->repo->findCatalogoById($catId);
            if (!$cat) {
                $this->flash('error', 'Item do catálogo não encontrado.');
                $this->redirect('/m/estrutura-rede/ver/' . $projetoId . '#orcamento');
            }
            $tipo = $cat['tipo'];
            $descricao = $cat['nome'];
            $unidade = $cat['unidade'];
            $custo = (float)$cat['custo'];
            $preco = isset($_POST['preco_unitario']) && trim((string)$_POST['preco_unitario']) !== ''
                ? (float)Security::parseMoney($_POST['preco_unitario'])
                : (float)$cat['preco_venda'];
            $aplicaPerda = !empty($cat['aplica_perda_cabo']) && $tipo === 'MATERIAL';
        } else {
            $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'MATERIAL')));
            if (!in_array($tipo, ['MATERIAL', 'SERVICO'], true)) {
                $tipo = 'MATERIAL';
            }
            $descricao = Security::sanitizeInput($_POST['descricao'] ?? '');
            $unidade = strtoupper(trim((string)($_POST['unidade'] ?? 'UN')));
            if (!array_key_exists($unidade, RedeService::UNIDADES)) {
                $unidade = 'UN';
            }
            $custo = (float)Security::parseMoney($_POST['custo_unitario'] ?? '0');
            $preco = (float)Security::parseMoney($_POST['preco_unitario'] ?? '0');
            $aplicaPerda = ($tipo === 'MATERIAL' && !empty($_POST['aplica_perda_cabo']));

            if ($descricao === '') {
                $this->flash('error', 'Informe a descrição do item ou selecione um item do catálogo.');
                $this->redirect('/m/estrutura-rede/ver/' . $projetoId . '#orcamento');
            }
        }

        $calc = $this->service->calcularLinha(
            $qtdBase,
            $preco,
            $aplicaPerda,
            (float)($projeto['percentual_perda_cabo'] ?? 15.0),
            (float)($projeto['percentual_bdi'] ?? 0.0)
        );

        $this->repo->addOrcamentoItem($projetoId, [
            'catalogo_item_id' => $catId > 0 ? $catId : null,
            'origem_kit_id'    => null,
            'tipo'             => $tipo,
            'descricao'        => $descricao,
            'unidade'          => $unidade,
            'quantidade_base'  => $qtdBase,
            'aplica_perda_cabo'=> $aplicaPerda ? 1 : 0,
            'quantidade_final' => $calc['quantidade_final'],
            'custo_unitario'   => $custo,
            'preco_unitario'   => $preco,
            'subtotal'         => $calc['subtotal'],
            'ordem'            => $tipo === 'MATERIAL' ? 10 : 20,
        ]);

        $this->service->recalcularOrcamento($projetoId);
        $this->flash('success', 'Item adicionado ao orçamento técnico!');
        $this->redirect('/m/estrutura-rede/ver/' . $projetoId . '#orcamento');
    }

    public function removerItemOrcamento(string $projetoId = '0', string $itemId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $iId = (int)$itemId;
        if ($pId > 0 && $iId > 0) {
            $this->repo->deleteOrcamentoItem($pId, $iId);
            $this->service->recalcularOrcamento($pId);
            $this->flash('success', 'Item removido do orçamento.');
        }
        $this->redirect('/m/estrutura-rede/ver/' . $pId . '#orcamento');
    }

    // =========================================================================
    // PROPOSTA TÉCNICA / COMERCIAL A4 (MATERIAIS NF-e vs. MÃO DE OBRA NFS-e)
    // =========================================================================

    public function propostaImprimir(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $itens = $this->repo->getOrcamentoItens($projetoId);

        $bodyHtml = $this->service->buildPropostaBody($projeto, $itens);
        $docTitle = 'Proposta Técnica e Comercial — Estrutura de Rede';
        $docSubtitle = $projeto['codigo_projeto'] . ' • ' . $projeto['titulo'];

        echo DocumentPrintService::renderDocumentHtml(
            $docTitle,
            $docSubtitle,
            $bodyHtml,
            BASE_URL . '/m/estrutura-rede/propostaPdf/' . $projetoId,
            false,
            BASE_URL . '/m/estrutura-rede/ver/' . $projetoId
        );
        exit;
    }

    public function propostaPdf(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $itens = $this->repo->getOrcamentoItens($projetoId);

        $bodyHtml = $this->service->buildPropostaBody($projeto, $itens);
        $docTitle = 'Proposta Técnica e Comercial — Estrutura de Rede';
        $docSubtitle = $projeto['codigo_projeto'] . ' • ' . $projeto['titulo'];
        $filename = 'Proposta_Rede_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$projeto['codigo_projeto']) . '.pdf';

        DocumentPrintService::streamPdf($filename, $docTitle, $docSubtitle, $bodyHtml);
    }

    // =========================================================================
    // SUBMÓDULO C1: DIAGNÓSTICO TÉCNICO (MANUTENÇÃO / AUDITORIA)
    // =========================================================================

    public function diagnostico(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $isStaff = $this->isStaff();
        $diagnosticos = $this->repo->getDiagnosticos($projetoId);

        $resumo = ['OK' => 0, 'ALERTA' => 0, 'CRITICO' => 0];
        foreach ($diagnosticos as $d) {
            if (isset($resumo[$d['status']])) {
                $resumo[$d['status']]++;
            }
        }

        $this->renderModuleView('diagnostico', [
            'title'         => 'Diagnóstico Técnico — ' . $projeto['codigo_projeto'],
            'projeto'       => $projeto,
            'isStaff'       => $isStaff,
            'diagnosticos'  => $diagnosticos,
            'resumo'        => $resumo,
            'categorias'    => RedeService::DIAGNOSTICO_CATEGORIAS,
            'statusDiag'    => RedeService::DIAGNOSTICO_STATUS,
            'contadores'    => $this->repo->getContadoresProjeto($projetoId),
            'activeSubTab'  => 'diagnostico',
            'csrf_token'    => Security::generateCsrfToken(),
        ]);
    }

    public function popularDiagnosticoPadrao(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $this->requireProjectAccess($projetoId);
        $qtd = $this->service->popularChecklistDiagnosticoPadrao($projetoId, (int)($_SESSION['user_id'] ?? 0) ?: null);

        $this->flash(
            $qtd > 0 ? 'success' : 'info',
            $qtd > 0 ? "{$qtd} itens padrão de auditoria carregados!" : 'Este projeto já possui itens de diagnóstico cadastrados.'
        );
        $this->redirect('/m/estrutura-rede/diagnostico/' . $projetoId);
    }

    public function salvarDiagnostico(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $this->requireProjectAccess($projetoId);

        $diagId = (int)($_POST['diag_id'] ?? 0);
        $categoria = Security::sanitizeInput($_POST['categoria'] ?? 'Rack e Organização');
        $item = Security::sanitizeInput($_POST['item_verificado'] ?? '');
        $status = strtoupper(trim((string)($_POST['status'] ?? 'OK')));
        if (!in_array($status, ['OK', 'ALERTA', 'CRITICO'], true)) {
            $status = 'OK';
        }

        if ($item === '') {
            $this->flash('error', 'Informe o item verificado no diagnóstico.');
            $this->redirect('/m/estrutura-rede/diagnostico/' . $projetoId);
        }

        $payload = [
            'categoria'          => $categoria,
            'item_verificado'    => $item,
            'status'             => $status,
            'observacao_tecnica' => Security::sanitizeInput($_POST['observacao_tecnica'] ?? ''),
            'recomendacao_acao'  => Security::sanitizeInput($_POST['recomendacao_acao'] ?? ''),
            'avaliado_por'       => (int)($_SESSION['user_id'] ?? 0) ?: null,
        ];

        if (!empty($_FILES['foto']['name']) && (int)($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = StorageGuard::storeUploadedFile($_FILES['foto'], 'estrutura-rede/diagnosticos', StorageGuard::ALLOWED_IMAGES);
            if ($up['ok']) {
                $payload['foto_url'] = $up['relative_path'];
            } else {
                $this->flash('error', $up['error'] ?? 'Falha ao salvar foto do diagnóstico.');
                $this->redirect('/m/estrutura-rede/diagnostico/' . $projetoId);
            }
        }

        $this->repo->saveDiagnostico($projetoId, $payload, $diagId > 0 ? $diagId : null);
        $this->flash('success', 'Item de diagnóstico técnico salvo com sucesso!');
        $this->redirect('/m/estrutura-rede/diagnostico/' . $projetoId);
    }

    public function excluirDiagnostico(string $projetoId = '0', string $diagId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $dId = (int)$diagId;
        $this->requireProjectAccess($pId);
        $this->repo->deleteDiagnostico($pId, $dId);
        $this->flash('success', 'Item de diagnóstico removido.');
        $this->redirect('/m/estrutura-rede/diagnostico/' . $pId);
    }

    // =========================================================================
    // SUBMÓDULO C2: TOPOLOGIA DE REDE (ÁRVORE HIERÁRQUICA + VLANS/IPS)
    // =========================================================================

    public function topologia(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $isStaff = $this->isStaff();
        $nos = $this->repo->getTopologiaNos($projetoId);
        $arvore = $this->service->buildArvoreTopologia($nos);

        $this->renderModuleView('topologia', [
            'title'         => 'Topologia de Rede — ' . $projeto['codigo_projeto'],
            'projeto'       => $projeto,
            'isStaff'       => $isStaff,
            'nos'           => $nos,
            'arvore'        => $arvore,
            'tiposTopo'     => RedeService::TOPOLOGIA_TIPOS,
            'contadores'    => $this->repo->getContadoresProjeto($projetoId),
            'activeSubTab'  => 'topologia',
            'csrf_token'    => Security::generateCsrfToken(),
        ]);
    }

    public function popularTopologiaModelo(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $this->requireProjectAccess($projetoId);
        $qtd = $this->service->popularTopologiaModelo($projetoId);
        $this->flash(
            $qtd > 0 ? 'success' : 'info',
            $qtd > 0 ? "Modelo inicial de topologia criado ({$qtd} nós)!" : 'A topologia já possui dispositivos cadastrados.'
        );
        $this->redirect('/m/estrutura-rede/topologia/' . $projetoId);
    }

    public function salvarTopologiaNo(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $this->requireProjectAccess($projetoId);

        $noId = (int)($_POST['no_id'] ?? 0);
        $nome = Security::sanitizeInput($_POST['nome_dispositivo'] ?? '');
        $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'SWITCH')));
        if (!array_key_exists($tipo, RedeService::TOPOLOGIA_TIPOS)) {
            $tipo = 'SWITCH';
        }

        if ($nome === '') {
            $this->flash('error', 'Informe o nome do dispositivo na topologia.');
            $this->redirect('/m/estrutura-rede/topologia/' . $projetoId);
        }

        $this->repo->saveTopologiaNo($projetoId, [
            'parent_id'        => (int)($_POST['parent_id'] ?? 0) ?: null,
            'nome_dispositivo' => $nome,
            'tipo'             => $tipo,
            'ip_vlan'          => Security::sanitizeInput($_POST['ip_vlan'] ?? ''),
            'porta_uplink'     => Security::sanitizeInput($_POST['porta_uplink'] ?? ''),
            'observacoes'      => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            'ordem'            => (int)($_POST['ordem'] ?? 0),
        ], $noId > 0 ? $noId : null);

        $this->flash('success', 'Dispositivo salvo na topologia de rede!');
        $this->redirect('/m/estrutura-rede/topologia/' . $projetoId);
    }

    public function excluirTopologiaNo(string $projetoId = '0', string $noId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $nId = (int)$noId;
        $this->requireProjectAccess($pId);
        $this->repo->deleteTopologiaNo($pId, $nId);
        $this->flash('success', 'Nó removido da topologia.');
        $this->redirect('/m/estrutura-rede/topologia/' . $pId);
    }

    // =========================================================================
    // SUBMÓDULO D: RACKS, EQUIPAMENTOS (MULTI-PP <-> MULTI-SW) & MAPA DE PORTAS
    // =========================================================================

    public function racks(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $isStaff = $this->isStaff();
        $racks = $this->repo->getRacks($projetoId);

        $selectedRackId = (int)($_GET['rack'] ?? 0);
        $selectedRack = null;
        if ($selectedRackId > 0) {
            foreach ($racks as $rk) {
                if ((int)$rk['id'] === $selectedRackId) {
                    $selectedRack = $rk;
                    break;
                }
            }
        }
        if ($selectedRack === null && !empty($racks)) {
            $selectedRack = $racks[0];
            $selectedRackId = (int)$selectedRack['id'];
        }

        $equipamentos = $selectedRackId > 0 ? $this->repo->getEquipamentosByRack($selectedRackId) : [];
        $patchPanels  = array_values(array_filter($equipamentos, static fn($e) => $e['tipo'] === 'PATCH_PANEL'));
        $switches     = array_values(array_filter($equipamentos, static fn($e) => $e['tipo'] === 'SWITCH'));
        $portas       = $selectedRackId > 0 ? $this->repo->getPortasByRack($selectedRackId) : [];

        $this->renderModuleView('racks', [
            'title'            => 'Racks & Mapa de Portas — ' . $projeto['codigo_projeto'],
            'projeto'          => $projeto,
            'isStaff'          => $isStaff,
            'racks'            => $racks,
            'selectedRack'     => $selectedRack,
            'equipamentos'     => $equipamentos,
            'patchPanels'      => $patchPanels,
            'switches'         => $switches,
            'portas'           => $portas,
            'coresPatchCord'   => RedeService::CORES_PATCH_CORD,
            'tiposDispositivo' => RedeService::TIPOS_DISPOSITIVO,
            'statusPorta'      => RedeService::STATUS_PORTA,
            'statusTeste'      => RedeService::STATUS_TESTE,
            'contadores'       => $this->repo->getContadoresProjeto($projetoId),
            'activeSubTab'     => 'racks',
            'csrf_token'       => Security::generateCsrfToken(),
        ]);
    }

    public function salvarRack(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $this->requireProjectAccess($projetoId);

        $rackId = (int)($_POST['rack_id'] ?? 0);
        $codigo = strtoupper(trim(Security::sanitizeInput($_POST['codigo_rack'] ?? '')));
        $ambiente = Security::sanitizeInput($_POST['ambiente'] ?? '');

        if ($codigo === '' || $ambiente === '') {
            $this->flash('error', 'Informe o código do Rack (ex.: RK-01) e o Local/Sala.');
            $this->redirect('/m/estrutura-rede/racks/' . $projetoId);
        }

        try {
            $savedId = $this->repo->saveRack($projetoId, [
                'codigo_rack'     => $codigo,
                'ambiente'        => $ambiente,
                'tamanho_u'       => (int)($_POST['tamanho_u'] ?? 12),
                'dimensoes'       => Security::sanitizeInput($_POST['dimensoes'] ?? ''),
                'padrao_etiqueta' => Security::sanitizeInput($_POST['padrao_etiqueta'] ?? '{RACK}-{EQUIP}-P{PORTA}'),
                'observacoes'     => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            ], $rackId > 0 ? $rackId : null);

            $this->flash('success', "Rack {$codigo} salvo com sucesso!");
            $this->redirect('/m/estrutura-rede/racks/' . $projetoId . '?rack=' . $savedId);
        } catch (\Throwable $e) {
            error_log('[EstruturaRede::salvarRack] ' . $e->getMessage());
            $this->flash('error', 'Já existe um Rack com este código neste projeto.');
            $this->redirect('/m/estrutura-rede/racks/' . $projetoId);
        }
    }

    public function excluirRack(string $projetoId = '0', string $rackId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $rId = (int)$rackId;
        $this->requireProjectAccess($pId);
        $this->repo->deleteRack($pId, $rId);
        $this->flash('success', 'Rack removido com sucesso.');
        $this->redirect('/m/estrutura-rede/racks/' . $pId);
    }

    public function salvarEquipamento(string $projetoId = '0', string $rackId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $rId = (int)$rackId;
        $this->requireProjectAccess($pId);
        $rack = $this->repo->findRackById($rId);
        if (!$rack || (int)$rack['projeto_id'] !== $pId) {
            $this->flash('error', 'Rack não encontrado.');
            $this->redirect('/m/estrutura-rede/racks/' . $pId);
        }

        $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'PATCH_PANEL')));
        if (!in_array($tipo, ['PATCH_PANEL', 'SWITCH'], true)) {
            $tipo = 'PATCH_PANEL';
        }
        $codigo = strtoupper(trim(Security::sanitizeInput($_POST['codigo_equipamento'] ?? '')));
        if ($codigo === '') {
            $codigo = $tipo === 'PATCH_PANEL' ? 'PP01' : 'SW01';
        }

        try {
            $equipId = $this->repo->saveEquipamento($rId, [
                'tipo'               => $tipo,
                'codigo_equipamento' => $codigo,
                'modelo'             => Security::sanitizeInput($_POST['modelo'] ?? ''),
                'qtd_portas'         => (int)($_POST['qtd_portas'] ?? 24),
                'posicao_u_inicio'   => (int)($_POST['posicao_u_inicio'] ?? 1),
                'posicao_u_fim'      => (int)($_POST['posicao_u_fim'] ?? ($_POST['posicao_u_inicio'] ?? 1)),
                'ip_gerencia'        => Security::sanitizeInput($_POST['ip_gerencia'] ?? ''),
                'observacoes'        => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            ]);

            if ($tipo === 'PATCH_PANEL') {
                $pp = $this->repo->findEquipamentoById($equipId);
                if ($pp) {
                    $geradas = $this->repo->inicializarPortasPatchPanel(
                        $rack,
                        $pp,
                        [RedeService::class, 'gerarCodigoPadrao']
                    );
                    $this->flash('success', "Patch Panel {$codigo} adicionado e {$geradas} porta(s) inicializadas com nomenclatura automática!");
                }
            } else {
                $this->flash('success', "Switch {$codigo} adicionado ao Rack {$rack['codigo_rack']}!");
            }
        } catch (\Throwable $e) {
            error_log('[EstruturaRede::salvarEquipamento] ' . $e->getMessage());
            $this->flash('error', 'Já existe um equipamento com este código neste Rack.');
        }

        $this->redirect('/m/estrutura-rede/racks/' . $pId . '?rack=' . $rId);
    }

    public function excluirEquipamento(string $projetoId = '0', string $rackId = '0', string $equipId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $rId = (int)$rackId;
        $eId = (int)$equipId;
        $this->requireProjectAccess($pId);
        $this->repo->deleteEquipamento($rId, $eId);
        $this->flash('success', 'Equipamento removido do Rack.');
        $this->redirect('/m/estrutura-rede/racks/' . $pId . '?rack=' . $rId);
    }

    /**
     * Endpoint AJAX inline para salvar o mapeamento de uma porta (PP <-> Switch + Ponta Física)
     * sem recarregar a página — ideal para o técnico com celular na frente do rack.
     */
    public function salvarPortaAjax(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        if (!$this->isStaff()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Permissão negada.']);
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
            exit;
        }
        if (!Security::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sessão expirada (CSRF). Recarregue a página.']);
            exit;
        }

        $portaId = (int)($_POST['porta_id'] ?? 0);
        $porta = $this->repo->findPortaById($portaId);
        if (!$porta) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Porta não encontrada.']);
            exit;
        }

        $switchId = (int)($_POST['switch_id'] ?? 0);
        $swPortaNum = (int)($_POST['sw_porta_num'] ?? 0);
        $codigoSw = null;

        if ($switchId > 0 && $swPortaNum > 0) {
            $sw = $this->repo->findEquipamentoById($switchId);
            if (!$sw || (int)$sw['rack_id'] !== (int)$porta['rack_id'] || $sw['tipo'] !== 'SWITCH') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Switch inválido para este Rack.']);
                exit;
            }
            if ($swPortaNum > (int)$sw['qtd_portas']) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => "O Switch {$sw['codigo_equipamento']} possui apenas {$sw['qtd_portas']} portas."]);
                exit;
            }
            $conflict = $this->repo->findSwitchPortConflict($switchId, $swPortaNum, $portaId);
            if ($conflict) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => "A porta {$sw['codigo_equipamento']}-P" . str_pad((string)$swPortaNum, 2, '0', STR_PAD_LEFT)
                        . " já está ocupada por {$conflict['codigo_padrao_pp']} ({$conflict['etiqueta_ponto']}).",
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $codigoSw = RedeService::gerarCodigoPadrao(
                (string)($porta['padrao_etiqueta'] ?? '{RACK}-{EQUIP}-P{PORTA}'),
                (string)$porta['codigo_rack'],
                (string)$sw['codigo_equipamento'],
                $swPortaNum
            );
        } else {
            $switchId = 0;
            $swPortaNum = 0;
        }

        $statusPorta = strtoupper(trim((string)($_POST['status_porta'] ?? 'LIVRE')));
        if (!array_key_exists($statusPorta, RedeService::STATUS_PORTA)) {
            $statusPorta = 'LIVRE';
        }
        $statusTeste = strtoupper(trim((string)($_POST['status_teste'] ?? 'PENDENTE')));
        if (!array_key_exists($statusTeste, RedeService::STATUS_TESTE)) {
            $statusTeste = 'PENDENTE';
        }

        $this->repo->updatePortaMapeamento($portaId, [
            'switch_id'              => $switchId > 0 ? $switchId : null,
            'sw_porta_num'           => $swPortaNum > 0 ? $swPortaNum : null,
            'codigo_padrao_sw'       => $codigoSw,
            'etiqueta_ponto'         => Security::sanitizeInput($_POST['etiqueta_ponto'] ?? ''),
            'ambiente_destino'       => Security::sanitizeInput($_POST['ambiente_destino'] ?? ''),
            'setor'                  => Security::sanitizeInput($_POST['setor'] ?? ''),
            'dispositivo_conectado'  => Security::sanitizeInput($_POST['dispositivo_conectado'] ?? ''),
            'tipo_dispositivo'       => Security::sanitizeInput($_POST['tipo_dispositivo'] ?? ''),
            'cor_patch_cord'         => Security::sanitizeInput($_POST['cor_patch_cord'] ?? ''),
            'comprimento_patch_cord' => Security::sanitizeInput($_POST['comprimento_patch_cord'] ?? ''),
            'vlan'                   => Security::sanitizeInput($_POST['vlan'] ?? ''),
            'status_porta'           => $statusPorta,
            'status_teste'           => $statusTeste,
            'observacoes'            => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            'updated_by'             => (int)($_SESSION['user_id'] ?? 0) ?: null,
        ]);

        $atualizada = $this->repo->findPortaById($portaId);
        echo json_encode([
            'success' => true,
            'message' => 'Porta atualizada com sucesso!',
            'porta'   => $atualizada,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function uploadLaudoPorta(string $portaId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$portaId;
        $porta = $this->repo->findPortaById($pId);
        if (!$porta) {
            $this->flash('error', 'Porta não encontrada.');
            $this->redirect('/m/estrutura-rede');
        }

        $projetoId = (int)$porta['projeto_id'];
        $rackId = (int)$porta['rack_id'];
        $statusTeste = strtoupper(trim((string)($_POST['status_teste'] ?? 'APROVADO')));
        if (!array_key_exists($statusTeste, RedeService::STATUS_TESTE)) {
            $statusTeste = 'APROVADO';
        }

        $laudoPath = $porta['laudo_url'] ?? null;
        if (!empty($_FILES['laudo_pdf']['name']) && (int)($_FILES['laudo_pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = StorageGuard::storeUploadedFile(
                $_FILES['laudo_pdf'],
                'estrutura-rede/laudos',
                ['application/pdf' => 'pdf']
            );
            if (!$up['ok']) {
                $this->flash('error', $up['error'] ?? 'Envie um arquivo PDF válido de certificação.');
                $this->redirect('/m/estrutura-rede/racks/' . $projetoId . '?rack=' . $rackId);
            }
            $laudoPath = $up['relative_path'];
        }

        $this->repo->updatePortaLaudo($pId, $laudoPath, $statusTeste, (int)($_SESSION['user_id'] ?? 0) ?: null);
        $this->flash('success', 'Laudo de certificação vinculado ao ponto ' . ($porta['etiqueta_ponto'] ?: $porta['codigo_padrao_pp']) . '!');
        $this->redirect('/m/estrutura-rede/racks/' . $projetoId . '?rack=' . $rackId);
    }

    public function imprimirRack(string $rackId = '0'): void
    {
        $rId = (int)$rackId;
        $rack = $this->repo->findRackById($rId);
        if (!$rack) {
            $this->flash('error', 'Rack não encontrado.');
            $this->redirect('/m/estrutura-rede');
        }
        $projeto = $this->requireProjectAccess((int)$rack['projeto_id']);
        $equips = $this->repo->getEquipamentosByRack($rId);
        $portas = $this->repo->getPortasByRack($rId);

        $body = $this->service->buildRackMapPrintBody($projeto, $rack, $equips, $portas);
        echo DocumentPrintService::renderDocumentHtml(
            'Mapa de Portas do Rack ' . $rack['codigo_rack'],
            $projeto['codigo_projeto'] . ' • ' . $rack['ambiente'],
            $body,
            BASE_URL . '/m/estrutura-rede/pdfRack/' . $rId,
            false,
            BASE_URL . '/m/estrutura-rede/racks/' . (int)$rack['projeto_id'] . '?rack=' . $rId
        );
        exit;
    }

    public function pdfRack(string $rackId = '0'): void
    {
        $rId = (int)$rackId;
        $rack = $this->repo->findRackById($rId);
        if (!$rack) {
            $this->redirect('/m/estrutura-rede');
        }
        $projeto = $this->requireProjectAccess((int)$rack['projeto_id']);
        $equips = $this->repo->getEquipamentosByRack($rId);
        $portas = $this->repo->getPortasByRack($rId);

        $body = $this->service->buildRackMapPrintBody($projeto, $rack, $equips, $portas);
        $filename = 'Mapa_Rack_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $rack['codigo_rack'] . '_' . $projeto['codigo_projeto']) . '.pdf';
        DocumentPrintService::streamPdf(
            $filename,
            'Mapa de Portas do Rack ' . $rack['codigo_rack'],
            $projeto['codigo_projeto'] . ' • ' . $rack['ambiente'],
            $body
        );
    }

    public function etiquetasRack(string $rackId = '0'): void
    {
        $rId = (int)$rackId;
        $rack = $this->repo->findRackById($rId);
        if (!$rack) {
            $this->flash('error', 'Rack não encontrado.');
            $this->redirect('/m/estrutura-rede');
        }
        $projeto = $this->requireProjectAccess((int)$rack['projeto_id']);
        $portas = $this->repo->getPortasByRack($rId);

        $this->renderModuleView('etiquetas_rack', [
            'title'   => 'Etiquetas do Rack ' . $rack['codigo_rack'],
            'projeto' => $projeto,
            'rack'    => $rack,
            'portas'  => $portas,
        ]);
    }

    // =========================================================================
    // SUBMÓDULO E: DIÁRIO DE OBRA, STREAMING AUTENTICADO & DATA BOOK AS-BUILT
    // =========================================================================

    public function diario(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        $isStaff = $this->isStaff();
        $fotos = $this->repo->getDiarioFotos($projetoId);
        $racks = $this->repo->getRacks($projetoId);

        // Lista todas as portas de todos os racks para upload/consulta consolidada de laudos Fluke
        $todasPortas = [];
        foreach ($racks as $rk) {
            $pts = $this->repo->getPortasByRack((int)$rk['id']);
            foreach ($pts as $pt) {
                $pt['_rack_codigo'] = $rk['codigo_rack'];
                $todasPortas[] = $pt;
            }
        }

        $this->renderModuleView('diario', [
            'title'        => 'Diário de Obra & Data Book — ' . $projeto['codigo_projeto'],
            'projeto'      => $projeto,
            'isStaff'      => $isStaff,
            'fotos'        => $fotos,
            'racks'        => $racks,
            'todasPortas'  => $todasPortas,
            'statusTeste'  => RedeService::STATUS_TESTE,
            'contadores'   => $this->repo->getContadoresProjeto($projetoId),
            'activeSubTab' => 'diario',
            'csrf_token'   => Security::generateCsrfToken(),
        ]);
    }

    public function uploadDiarioFoto(string $id = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $projetoId = (int)$id;
        $this->requireProjectAccess($projetoId);

        $momento = strtoupper(trim((string)($_POST['momento'] ?? 'DURANTE')));
        if (!in_array($momento, ['ANTES', 'DURANTE', 'DEPOIS'], true)) {
            $momento = 'DURANTE';
        }

        if (empty($_FILES['foto']['name'])) {
            $this->flash('error', 'Selecione uma imagem (JPG, PNG ou WebP) para o Diário de Obra.');
            $this->redirect('/m/estrutura-rede/diario/' . $projetoId);
        }

        $up = StorageGuard::storeUploadedFile($_FILES['foto'], 'estrutura-rede/diario', StorageGuard::ALLOWED_IMAGES);
        if (!$up['ok']) {
            $this->flash('error', $up['error'] ?? 'Falha ao salvar a foto.');
            $this->redirect('/m/estrutura-rede/diario/' . $projetoId);
        }

        $this->repo->addDiarioFoto($projetoId, [
            'rack_id'       => (int)($_POST['rack_id'] ?? 0) ?: null,
            'momento'       => $momento,
            'titulo'        => Security::sanitizeInput($_POST['titulo'] ?? ''),
            'descricao'     => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'foto_url'      => $up['relative_path'],
            'autor_user_id' => (int)($_SESSION['user_id'] ?? 0) ?: null,
        ]);

        $this->flash('success', 'Foto adicionada ao Diário de Obra!');
        $this->redirect('/m/estrutura-rede/diario/' . $projetoId);
    }

    public function excluirDiarioFoto(string $projetoId = '0', string $fotoId = '0'): void
    {
        $this->requireStaff();
        $this->requirePost();

        $pId = (int)$projetoId;
        $fId = (int)$fotoId;
        $this->requireProjectAccess($pId);
        $this->repo->deleteDiarioFoto($pId, $fId);
        $this->flash('success', 'Foto removida do Diário de Obra.');
        $this->redirect('/m/estrutura-rede/diario/' . $pId);
    }

    private function loadDataBookBundle(int $projetoId): array
    {
        $diagnosticos = $this->repo->getDiagnosticos($projetoId);
        $topologiaNos = $this->repo->getTopologiaNos($projetoId);
        $racks = $this->repo->getRacks($projetoId);
        $racksCompletos = [];
        foreach ($racks as $rk) {
            $rId = (int)$rk['id'];
            $racksCompletos[] = [
                'rack'         => $rk,
                'equipamentos' => $this->repo->getEquipamentosByRack($rId),
                'portas'       => $this->repo->getPortasByRack($rId),
            ];
        }
        $diarioFotos = $this->repo->getDiarioFotos($projetoId);
        return [$diagnosticos, $topologiaNos, $racksCompletos, $diarioFotos];
    }

    public function databookImprimir(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        [$diag, $topo, $racksComp, $fotos] = $this->loadDataBookBundle($projetoId);

        $body = $this->service->buildDataBookBody($projeto, $diag, $topo, $racksComp, $fotos);
        echo DocumentPrintService::renderDocumentHtml(
            'Data Book Técnico (As-Built) — Estrutura de Rede',
            $projeto['codigo_projeto'] . ' • ' . $projeto['titulo'],
            $body,
            BASE_URL . '/m/estrutura-rede/databookPdf/' . $projetoId,
            false,
            BASE_URL . '/m/estrutura-rede/diario/' . $projetoId
        );
        exit;
    }

    public function databookPdf(string $id = '0'): void
    {
        $projetoId = (int)$id;
        $projeto = $this->requireProjectAccess($projetoId);
        [$diag, $topo, $racksComp, $fotos] = $this->loadDataBookBundle($projetoId);

        $body = $this->service->buildDataBookBody($projeto, $diag, $topo, $racksComp, $fotos);
        $filename = 'DataBook_AsBuilt_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$projeto['codigo_projeto']) . '.pdf';
        DocumentPrintService::streamPdf(
            $filename,
            'Data Book Técnico (As-Built) — Estrutura de Rede',
            $projeto['codigo_projeto'] . ' • ' . $projeto['titulo'],
            $body
        );
    }

    /**
     * Entrega autenticada de arquivos privados do módulo (fotos de diagnóstico, fotos do diário, laudos Fluke PDF).
     */
    public function arquivo(string $tipo = '', string $id = '0'): void
    {
        $itemId = (int)$id;
        $path = '';
        $downloadName = 'arquivo';
        $projetoId = 0;

        if ($tipo === 'diagnostico') {
            $row = $this->repo->findDiagnosticoById($itemId);
            if ($row) {
                $projetoId = (int)$row['projeto_id'];
                $path = (string)($row['foto_url'] ?? '');
                $downloadName = 'diagnostico_' . $itemId . '.' . pathinfo($path, PATHINFO_EXTENSION);
            }
        } elseif ($tipo === 'diario') {
            $row = $this->repo->findDiarioFotoById($itemId);
            if ($row) {
                $projetoId = (int)$row['projeto_id'];
                $path = (string)($row['foto_url'] ?? '');
                $downloadName = 'diario_' . $itemId . '.' . pathinfo($path, PATHINFO_EXTENSION);
            }
        } elseif ($tipo === 'laudo') {
            $row = $this->repo->findPortaById($itemId);
            if ($row) {
                $projetoId = (int)$row['projeto_id'];
                $path = (string)($row['laudo_url'] ?? '');
                $downloadName = 'laudo_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)($row['etiqueta_ponto'] ?: $row['codigo_padrao_pp'])) . '.pdf';
            }
        }

        if ($projetoId <= 0 || $path === '') {
            http_response_code(404);
            exit('Arquivo não encontrado.');
        }

        $this->requireProjectAccess($projetoId);
        StorageGuard::streamFile($path, $downloadName, true);
    }
}
