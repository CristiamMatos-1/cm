<?php
declare(strict_types=1);

namespace Modules\FinanceiroC6\Controllers;

use app\Helpers\Security;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Modules\FinanceiroC6\Repositories\CobrancaRepository;
use Modules\FinanceiroC6\Services\C6PaymentService;
use Modules\FinanceiroC6\Services\CobrancaService;

class FinanceiroC6Controller extends ModuleController
{
    private CobrancaRepository $repo;
    private CobrancaService $service;
    private C6PaymentService $c6;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        $this->repo = new CobrancaRepository();
        $this->c6 = new C6PaymentService();
        $this->service = new CobrancaService($this->repo, $this->c6);
    }

    public function index(): void
    {
        AuthMiddleware::requireRoles(
            [AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_CLIENTE],
            'acesso_financeiro'
        );

        $this->repo->markOverdue();
        $isStaff = !AuthMiddleware::isCliente();
        $cobrancas = $isStaff
            ? $this->repo->listAll()
            : $this->repo->listByClient((int)AuthMiddleware::userId());

        $this->renderModuleView('index', [
            'title'         => 'Pagamentos Pix — Banco C6',
            'cobrancas'     => $cobrancas,
            'isStaff'       => $isStaff,
            'c6Configured'  => $this->c6->isConfigured(),
            'webhookUrl'    => Env::appUrl('api/webhooks/c6.php'),
            'webhookLogs'   => $isStaff ? $this->repo->listRecentWebhookLogs(10) : [],
        ]);
    }

    public function nova(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');

        $this->renderModuleView('nova', [
            'title'            => 'Emitir Cobrança Pix (Banco C6)',
            'clientes'         => $this->repo->getClients(),
            'prefillClienteId' => (int)($_GET['cliente_id'] ?? 0),
            'prefillOrigem'    => Security::sanitizeInput($_GET['origem_tipo'] ?? 'avulso'),
            'prefillOrigemId'  => (int)($_GET['origem_id'] ?? 0),
            'prefillValor'     => Security::sanitizeInput($_GET['valor'] ?? ''),
            'c6Configured'     => $this->c6->isConfigured(),
        ]);
    }

    public function criar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');
        $this->requirePost();

        try {
            $res = $this->service->emitirCobrancaPix([
                'cliente_id'  => (int)($_POST['cliente_id'] ?? 0),
                'origem_tipo' => Security::sanitizeInput($_POST['origem_tipo'] ?? 'avulso'),
                'origem_id'   => !empty($_POST['origem_id']) ? (int)$_POST['origem_id'] : null,
                'competencia' => Security::sanitizeInput($_POST['competencia'] ?? date('Y-m')),
                'descricao'   => Security::sanitizeInput($_POST['descricao'] ?? ''),
                'valor'       => Security::parseMoney($_POST['valor'] ?? '0'),
                'vencimento'  => Security::sanitizeInput($_POST['vencimento'] ?? date('Y-m-d', strtotime('+3 days'))),
            ]);

            if (!empty($res['warning'])) {
                $this->flash('warning', $res['warning']);
            } else {
                $this->flash('success', 'Cobrança Pix C6 gerada com sucesso!');
            }
            $this->redirect('/m/financeiro-c6/pagar/' . (int)$res['id']);
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/m/financeiro-c6/nova');
        }
    }

    public function gerarRecorrentes(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN], null);
        $this->requirePost();

        try {
            $res = $this->service->gerarMensalidadesMarketing(date('Y-m'));
            $this->flash('success', "Competência {$res['competencia']}: {$res['criadas']} cobrança(s) gerada(s), {$res['ignoradas']} já existente(s).");
        } catch (\Throwable $e) {
            $this->flash('error', 'Erro ao gerar mensalidades: ' . $e->getMessage());
        }
        $this->redirect('/m/financeiro-c6');
    }

    /**
     * Exibe QR Code Pix (base64/imagem) e Pix Copia e Cola (Admin, Técnico financeiro ou Cliente dono da fatura).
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
            $this->redirect('/m/financeiro-c6');
        }
        AuthMiddleware::assertClientOwnership((int)$cobranca['cliente_id']);

        $this->renderModuleView('pagar', [
            'title'    => 'Pagamento Pix #' . (int)$cobranca['id'],
            'cobranca' => $cobranca,
            'isStaff'  => !AuthMiddleware::isCliente(),
        ]);
    }

    /**
     * Sincroniza status da cobrança diretamente na API C6 (ou baixa manual pelo admin).
     */
    public function sincronizar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO], 'acesso_financeiro');
        $this->requirePost();

        $cobranca = $this->repo->findById((int)$id);
        if (!$cobranca) {
            $this->flash('error', 'Cobrança não encontrada.');
            $this->redirect('/m/financeiro-c6');
        }

        try {
            $apiData = $this->c6->consultarCobrancaPix($cobranca['txid']);
            if (strtoupper((string)($apiData['status'] ?? '')) === 'CONCLUIDA') {
                $e2e = $apiData['pix'][0]['endToEndId'] ?? null;
                $this->service->baixarPagamentoPorTxid($cobranca['txid'], $e2e);
                $this->flash('success', 'Pagamento confirmado pelo Banco C6 e baixado automaticamente!');
            } else {
                $this->flash('info', 'Status atual no Banco C6: ' . ($apiData['status'] ?? 'ATIVA'));
            }
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect('/m/financeiro-c6/pagar/' . (int)$id);
    }

    public function baixarManual(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $cobranca = $this->repo->findById((int)$id);
        if (!$cobranca) {
            $this->flash('error', 'Cobrança não encontrada.');
            $this->redirect('/m/financeiro-c6');
        }

        $res = $this->service->baixarPagamentoPorTxid($cobranca['txid'], 'MANUAL-' . date('YmdHis'));
        $this->flash($res['ok'] ? 'success' : 'error', $res['message']);
        $this->redirect('/m/financeiro-c6/pagar/' . (int)$id);
    }
}
