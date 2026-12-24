<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Controllers;

use app\Helpers\Security;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Modules\Pagamentos\Repositories\MercadoPagoConfigRepository;
use Modules\Pagamentos\Repositories\PagamentoRepository;
use Modules\Pagamentos\Services\CryptoService;
use Modules\Pagamentos\Services\MercadoPagoService;
use Modules\Pagamentos\Services\PagamentoService;
use Throwable;

/**
 * Controller do módulo oficial de Pagamentos Mercado Pago (/m/pagamentos/*).
 *
 * Controle de Acesso:
 * - Rotas de configuração, credenciais, teste de API e auditoria: EXCLUSIVAS para role === 'superadmin'.
 * - Rotas operacionais de cobrança: admin/superadmin/financeiro; clientes visualizam e pagam apenas suas cobranças.
 */
final class PagamentosController extends ModuleController
{
    private PagamentoRepository $repo;
    private MercadoPagoConfigRepository $configRepo;
    private MercadoPagoService $mp;
    private PagamentoService $service;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        $this->repo = new PagamentoRepository();
        $this->configRepo = new MercadoPagoConfigRepository();
        $this->mp = new MercadoPagoService($this->configRepo);
        $this->service = new PagamentoService($this->repo, $this->configRepo, $this->mp);
    }

    // =========================================================================
    // ÁREA OPERACIONAL (COBRANÇAS E CHECKOUT TRANSPARENTE)
    // =========================================================================

    public function index(): void
    {
        AuthMiddleware::requireRoles(
            [AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE],
            'acesso_financeiro'
        );

        $isCliente = AuthMiddleware::isCliente();
        $publicConfig = $this->configRepo->getPublicCheckoutConfig();

        $recebiveisAbertos = [];
        $recebiveisPagos = [];
        $recebiveisResumo = [];
        $cobrancas = [];

        $recService = new \app\Services\ReceivablesService();
        $recService->garantirMensalidadesProximas(false);

        if ($isCliente) {
            $recData = $recService->listarRecebiveis([
                'cliente_id'               => (int)AuthMiddleware::ownerClientId(),
                'status'                   => 'todos',
                'apenas_aprovados_cliente' => true,
            ]);
            $recebiveisResumo = $recData['resumo'];
            foreach ($recData['itens'] as $item) {
                if (($item['status'] ?? '') === 'pago') {
                    $recebiveisPagos[] = $item;
                } else {
                    $recebiveisAbertos[] = $item;
                }
            }
        } else {
            $cobrancas = $this->repo->listAll($_GET['status'] ?? null);
        }

        $this->renderModuleView('index', [
            'title'             => $isCliente ? 'Valores em Aberto & Pagamentos' : 'Pagamentos — Mercado Pago',
            'cobrancas'         => $cobrancas,
            'recebiveisAbertos' => $recebiveisAbertos,
            'recebiveisPagos'   => $recebiveisPagos,
            'recebiveisResumo'  => $recebiveisResumo,
            'isCliente'         => $isCliente,
            'isAdmin'           => AuthMiddleware::isAdmin(),
            'isSuperAdmin'      => AuthMiddleware::isSuperAdmin(),
            'mpConfigured'      => $publicConfig['configured'],
            'mpAmbiente'        => $publicConfig['ambiente'],
            'publicConfig'      => $publicConfig,
            'webhooks'          => AuthMiddleware::isAdmin() ? $this->repo->listRecentWebhooks(15) : [],
        ]);
    }

    /**
     * Endpoint JSON para o botão "Maiores detalhes" no Portal do Cliente / Pagamentos.
     */
    public function detalhes(string $entidade = '', string $id = ''): void
    {
        AuthMiddleware::requireRoles(
            [AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE],
            'acesso_financeiro'
        );

        $entidade = trim($entidade);
        $entidadeId = (int)$id;
        if ($entidade === '' || $entidadeId <= 0) {
            $this->json(['success' => false, 'message' => 'Item inválido.'], 400);
        }

        $expectedClienteId = AuthMiddleware::isCliente() ? (int)AuthMiddleware::ownerClientId() : null;
        $recService = new \app\Services\ReceivablesService();
        $detalhe = $recService->getDetalheCompleto($entidade, $entidadeId, $expectedClienteId);

        if (!$detalhe) {
            $this->json(['success' => false, 'message' => 'Detalhes não encontrados para este pagamento.'], 404);
        }

        $this->json(['success' => true, 'data' => $detalhe]);
    }

    /**
     * Inicia/reaproveita o checkout para um valor em aberto do cliente (contrato, orçamento, venda, avulso, OS, marketing).
     */
    public function iniciarCliente(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_CLIENTE]);
        $this->requirePost();

        $entidade = trim((string)($_POST['entidade'] ?? ''));
        $entidadeId = (int)($_POST['entidade_id'] ?? 0);
        $competencia = trim((string)($_POST['competencia'] ?? date('Y-m')));

        try {
            $recService = new \app\Services\ReceivablesService();
            $mpId = $recService->gerarOuObterCobrancaParaCliente(
                $entidade,
                $entidadeId,
                (int)AuthMiddleware::ownerClientId(),
                $competencia
            );
            $this->redirect('/m/pagamentos/pagar/' . $mpId);
        } catch (Throwable $e) {
            $this->flash('error', 'Não foi possível iniciar o pagamento: ' . $e->getMessage());
            $this->redirect('/m/pagamentos');
        }
    }

    public function nova(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');

        $this->renderModuleView('nova', [
            'title'    => 'Nova Cobrança — Mercado Pago',
            'clientes' => $this->repo->listClientes(),
            'prefill'  => [
                'cliente_id'  => (int)($_GET['cliente_id'] ?? 0),
                'origem_tipo' => (string)($_GET['origem_tipo'] ?? 'avulso'),
                'origem_id'   => (int)($_GET['origem_id'] ?? 0),
                'valor'       => (string)($_GET['valor'] ?? ''),
                'descricao'   => (string)($_GET['descricao'] ?? ''),
            ],
        ]);
    }

    public function criar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');
        $this->requirePost();

        try {
            $res = $this->service->criarCobranca($_POST);
            $this->flash('success', 'Cobrança criada com sucesso (Ref. ' . $res['external_reference'] . '). Compartilhe o link do Checkout Transparente com o cliente.');
            $this->redirect('/m/pagamentos/pagar/' . (int)$res['id']);
        } catch (Throwable $e) {
            $this->flash('error', 'Erro ao criar cobrança: ' . $e->getMessage());
            $this->redirect('/m/pagamentos/nova');
        }
    }

    public function gerarRecorrentes(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $competencia = trim((string)($_POST['competencia'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
            $competencia = date('Y-m');
        }

        $res = $this->service->gerarMensalidadesMarketing($competencia);
        $msg = "Mensalidades ({$competencia}): {$res['criadas']} criada(s), {$res['ignoradas']} ignorada(s).";
        if (!empty($res['erros'])) {
            $msg .= ' Avisos: ' . implode(' | ', $res['erros']);
        }
        $this->flash(empty($res['erros']) ? 'success' : 'warning', $msg);
        $this->redirect('/m/pagamentos');
    }

    /**
     * Tela do Checkout Transparente Mercado Pago (Cartão via Payment Brick, Pix com QR Code/timer e Transferência).
     */
    public function pagar(string $id): void
    {
        AuthMiddleware::requireRoles(
            [AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE],
            'acesso_financeiro'
        );

        $cobranca = $this->repo->findById((int)$id);
        if (!$cobranca) {
            $this->flash('error', 'Cobrança não encontrada.');
            $this->redirect('/m/pagamentos');
        }

        AuthMiddleware::assertClientOwnership((int)$cobranca['cliente_id']);

        // Sincroniza encargos automáticos (multa + juros diários legais) ou isenção de negociação do Admin
        $sync = $this->service->sincronizarEncargosCobranca($cobranca);
        $cobranca = $sync['cobranca'];
        $calculoJuros = $sync['calculo'];

        $publicConfig = $this->configRepo->getPublicCheckoutConfig();
        $preferenceId = null;

        // Quando Transferência/Conta Mercado Pago estiver habilitada e a cobrança ainda estiver aberta,
        // cria opcionalmente uma Preference para habilitar Transferência via Conta Mercado Pago no Brick.
        if (
            $publicConfig['configured']
            && $publicConfig['enable_bank_transfer']
            && !in_array($cobranca['status'], ['pago', 'cancelado', 'estornado'], true)
        ) {
            $returnUrl = Env::appUrl('m/pagamentos/pagar/' . (int)$cobranca['id']);
            $preferenceId = $this->service->criarPreferenceCheckout((int)$cobranca['id'], $returnUrl);
        }

        $isCliente = AuthMiddleware::isCliente();
        $recService = new \app\Services\ReceivablesService();
        $detalheCompleto = $recService->getDetalheCompleto(
            'mp_pagamento',
            (int)$cobranca['id'],
            $isCliente ? (int)AuthMiddleware::ownerClientId() : null
        );

        $this->renderModuleView('pagar', [
            'title'            => 'Pagamento #' . (int)$cobranca['id'] . ' — Mercado Pago',
            'cobranca'         => $cobranca,
            'calculoJuros'     => $calculoJuros,
            'detalheCompleto'  => $detalheCompleto,
            'publicConfig'     => $publicConfig,
            'preferenceId'     => $preferenceId,
            'isCliente'        => $isCliente,
            'isAdmin'          => AuthMiddleware::isAdmin(),
            'isSuperAdmin'     => AuthMiddleware::isSuperAdmin(),
            'isStaff'          => AuthMiddleware::isStaff(),
            'plataformasBaixa' => \app\Services\ReceivablesService::PLATAFORMAS_BAIXA,
        ]);
    }

    /**
     * Endpoint JSON chamado pelo Checkout Transparente (Payment Brick / botão Pix).
     */
    public function processar(string $id): void
    {
        AuthMiddleware::requireRoles(
            [AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE],
            'acesso_financeiro'
        );

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(['success' => false, 'message' => 'Método não permitido.'], 405);
        }

        $raw = file_get_contents('php://input') ?: '';
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            $json = $_POST;
        }

        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($json['csrf_token'] ?? ''));
        if (!Security::validateCsrfToken($csrfToken)) {
            $this->json(['success' => false, 'message' => 'Token CSRF inválido ou expirado. Recarregue a página.'], 403);
        }

        $cobranca = $this->repo->findById((int)$id);
        if (!$cobranca) {
            $this->json(['success' => false, 'message' => 'Cobrança não encontrada.'], 404);
        }

        AuthMiddleware::assertClientOwnership((int)$cobranca['cliente_id']);

        try {
            $result = $this->service->processarCheckoutTransparente((int)$cobranca['id'], $json);
            $this->json([
                'success' => true,
                'data'    => $result,
            ]);
        } catch (Throwable $e) {
            error_log('[MercadoPago][Processar] Cobrança #' . (int)$id . ': ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Endpoint JSON leve para o frontend acompanhar em tempo real a confirmação de pagamento (ex.: Pix pago via Webhook).
     */
    public function status(string $id): void
    {
        AuthMiddleware::requireRoles(
            [AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE],
            'acesso_financeiro'
        );

        $cobranca = $this->repo->findById((int)$id);
        if (!$cobranca) {
            $this->json(['success' => false, 'message' => 'Cobrança não encontrada.'], 404);
        }

        AuthMiddleware::assertClientOwnership((int)$cobranca['cliente_id']);

        $this->json([
            'success'          => true,
            'status'           => $cobranca['status'],
            'mp_status'        => $cobranca['mp_status'],
            'mp_status_detail' => $cobranca['mp_status_detail'],
            'pago_em'          => $cobranca['pago_em'],
        ]);
    }

    public function sincronizar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');
        $this->requirePost();

        try {
            $res = $this->service->sincronizarPagamento((int)$id);
            $this->flash('success', 'Status sincronizado com a API do Mercado Pago: ' . strtoupper((string)$res['status']) . ' (' . (string)($res['mp_status'] ?? '-') . ').');
        } catch (Throwable $e) {
            $this->flash('error', 'Falha ao sincronizar pagamento: ' . $e->getMessage());
        }
        $this->redirect('/m/pagamentos/pagar/' . (int)$id);
    }

    /**
     * Retira ou restaura juros/multa em caso de negociação — EXCLUSIVO ADMINISTRADOR / SUPERADMINISTRADOR.
     */
    public function alternarJuros(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $acao = trim((string)($_POST['acao'] ?? 'retirar'));
        $isentar = $acao !== 'restaurar';
        $motivo = Security::sanitizeInput($_POST['motivo'] ?? '');

        try {
            $sync = $this->service->alterarIsencaoJuros(
                (int)$id,
                $isentar,
                (int)AuthMiddleware::userId(),
                $motivo
            );
            $valorFmt = 'R$ ' . number_format((float)$sync['calculo']['valor_atualizado'], 2, ',', '.');
            $this->flash('success', $isentar
                ? 'Juros e multa retirados para negociação! Valor atualizado para pagamento: ' . $valorFmt . '.'
                : 'Cálculo automático de juros restaurado! Valor atualizado: ' . $valorFmt . '.'
            );
        } catch (Throwable $e) {
            $this->flash('error', 'Erro ao atualizar juros da cobrança: ' . $e->getMessage());
        }
        $this->redirect('/m/pagamentos/pagar/' . (int)$id);
    }

    public function baixarManual(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');
        $this->requirePost();

        $plataforma = Security::sanitizeInput($_POST['plataforma'] ?? 'Outra Plataforma / Manual');
        $plataformaOutro = Security::sanitizeInput($_POST['plataforma_outro'] ?? '');
        if ($plataforma === 'Outra Plataforma' && $plataformaOutro !== '') {
            $plataforma = $plataformaOutro;
        }
        $dataPgto = trim((string)($_POST['data_pagamento'] ?? date('Y-m-d')));
        $obs = Security::sanitizeInput($_POST['observacao'] ?? '');

        try {
            $ok = $this->service->baixarManualmente(
                (int)$id,
                $plataforma,
                $dataPgto,
                $obs,
                (int)AuthMiddleware::userId()
            );
            $this->flash($ok ? 'success' : 'warning', $ok ? 'Baixa manual registrada com sucesso (' . $plataforma . ').' : 'Cobrança já estava paga ou não encontrada.');
        } catch (Throwable $e) {
            $this->flash('error', 'Erro ao registrar baixa manual: ' . $e->getMessage());
        }
        $this->redirect('/m/pagamentos/pagar/' . (int)$id);
    }

    // =========================================================================
    // PAINEL DE CONFIGURAÇÃO MERCADO PAGO — EXCLUSIVO SUPERADMINISTRADOR
    // =========================================================================

    public function configuracoes(): void
    {
        // Middleware estrito: somente role === 'superadmin' pode acessar!
        AuthMiddleware::requireSuperAdmin();

        $crypto = new CryptoService();

        $this->renderModuleView('configuracoes', [
            'title'          => 'Configurações Mercado Pago (Superadmin)',
            'config'         => $this->configRepo->getSafeConfig(),
            'auditLogs'      => $this->configRepo->listAuditLogs(30),
            'webhookUrl'     => $this->mp->webhookUrl(),
            'hasExplicitKey' => $crypto->hasExplicitKey(),
        ]);
    }

    public function salvarConfiguracoes(): void
    {
        AuthMiddleware::requireSuperAdmin();
        $this->requirePost();

        $ambiente = ($_POST['ambiente'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
        $publicKey = trim((string)($_POST['public_key'] ?? ''));
        $accessToken = trim((string)($_POST['access_token'] ?? ''));
        $webhookSecret = trim((string)($_POST['webhook_secret'] ?? ''));

        $currentSafe = $this->configRepo->getSafeConfig();
        $effectivePk = $publicKey !== '' ? $publicKey : (string)($currentSafe['public_key'] ?? '');
        $effectiveAtRef = $accessToken !== '' ? $accessToken : (string)($currentSafe['access_token_mask'] ?? '');

        // Validações básicas de formato conforme padrão Mercado Pago Developers
        if ($publicKey !== '' && !preg_match('/^(TEST|APP_USR)-[A-Za-z0-9\-_]{10,}$/', $publicKey)) {
            $this->flash('error', 'Formato de Public Key inválido. Deve iniciar com TEST- (Sandbox) ou APP_USR- (Produção).');
            $this->redirect('/m/pagamentos/configuracoes');
        }
        if ($accessToken !== '' && !preg_match('/^(TEST|APP_USR)-[A-Za-z0-9\-_]{10,}$/', $accessToken)) {
            $this->flash('error', 'Formato de Access Token inválido. Deve iniciar com TEST- (Sandbox) ou APP_USR- (Produção).');
            $this->redirect('/m/pagamentos/configuracoes');
        }
        if ($ambiente === 'production' && str_starts_with($effectivePk, 'TEST-')) {
            $this->flash('error', 'Ambiente Produção exige Public Key de produção (APP_USR-).');
            $this->redirect('/m/pagamentos/configuracoes');
        }
        if ($ambiente === 'production' && str_starts_with($effectiveAtRef, 'TEST-')) {
            $this->flash('error', 'Ambiente Produção exige Access Token de produção (APP_USR-). Informe o Access Token de produção.');
            $this->redirect('/m/pagamentos/configuracoes');
        }
        if ($effectivePk !== '' && $effectiveAtRef !== '') {
            $pkIsTest = str_starts_with($effectivePk, 'TEST-');
            $atIsTest = str_starts_with($effectiveAtRef, 'TEST-');
            if ($pkIsTest !== $atIsTest) {
                $this->flash('error', 'Não é permitido misturar chaves de ambientes diferentes: Public Key e Access Token devem ambos iniciar com TEST- ou ambos com APP_USR-. Informe o par completo.');
                $this->redirect('/m/pagamentos/configuracoes');
            }
        }

        try {
            $this->configRepo->saveConfig(
                (int)AuthMiddleware::userId(),
                [
                    'ambiente'               => $ambiente,
                    'public_key'             => $publicKey,
                    'access_token'           => $accessToken,
                    'webhook_secret'         => $webhookSecret,
                    'enable_pix'             => !empty($_POST['enable_pix']),
                    'enable_credit_card'     => !empty($_POST['enable_credit_card']),
                    'enable_bank_transfer'   => !empty($_POST['enable_bank_transfer']),
                    'pix_expiration_minutes' => (int)($_POST['pix_expiration_minutes'] ?? 30),
                ],
                AuthMiddleware::clientIp(),
                AuthMiddleware::userAgent()
            );

            $this->flash('success', 'Configurações do Mercado Pago salvas com criptografia AES-256-GCM e registradas no log de auditoria.');
        } catch (Throwable $e) {
            error_log('[MercadoPago][Config] Erro ao salvar configurações: ' . $e->getMessage());
            $this->flash('error', 'Erro ao salvar configurações: ' . $e->getMessage());
        }

        $this->redirect('/m/pagamentos/configuracoes');
    }

    /**
     * Testa as credenciais salvas contra a API oficial do Mercado Pago (exclusivo Superadmin).
     */
    public function testarConexao(): void
    {
        AuthMiddleware::requireSuperAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(['success' => false, 'message' => 'Método não permitido.'], 405);
        }

        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        if (!Security::validateCsrfToken($csrfToken)) {
            $this->json(['success' => false, 'message' => 'Token CSRF inválido ou expirado.'], 403);
        }

        $safeConfig = $this->configRepo->getSafeConfig();

        try {
            $res = $this->mp->testConnection();
            $this->configRepo->logAudit(
                (int)AuthMiddleware::userId(),
                'testar_conexao',
                $safeConfig['ambiente'],
                ['resultado:sucesso', 'meios:' . $res['total_methods']],
                AuthMiddleware::clientIp(),
                AuthMiddleware::userAgent()
            );
            $this->json([
                'success' => true,
                'data'    => $res,
            ]);
        } catch (Throwable $e) {
            $this->configRepo->logAudit(
                (int)AuthMiddleware::userId(),
                'testar_conexao',
                $safeConfig['ambiente'],
                ['resultado:erro'],
                AuthMiddleware::clientIp(),
                AuthMiddleware::userAgent()
            );
            $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
