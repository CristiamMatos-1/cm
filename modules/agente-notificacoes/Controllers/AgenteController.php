<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Controllers;

use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Modules\AgenteNotificacoes\Repositories\NotificacaoRepository;
use Modules\AgenteNotificacoes\Services\NotificacaoDispatcher;

class AgenteController extends ModuleController
{
    private NotificacaoRepository $repo;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        $this->repo = new NotificacaoRepository();
    }

    public function index(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);

        $daysBefore = Env::int('NOTIF_INVOICE_DAYS_BEFORE', 3);

        $this->renderModuleView('index', [
            'title'          => 'Agente de Notificações e Cobrança',
            'logs'           => $this->repo->listRecentLogs(50),
            'pendencias'     => [
                'mkt_propostas' => count($this->repo->findPendingMarketingProposals()),
                'mkt_etapas'    => count($this->repo->findMarketingStagesWaitingClient()),
                'os_orcamentos' => count($this->repo->findPendingOsBudgets()),
                'faturas'       => count($this->repo->findUpcomingAndOverdueInvoices($daysBefore)),
            ],
            'cooldownHours'  => Env::int('NOTIF_COOLDOWN_HOURS', 24),
            'daysBefore'     => $daysBefore,
            'whatsappActive' => Env::bool('WHATSAPP_WEBHOOK_ENABLED', false),
            'cronCommand'    => '/usr/local/bin/php ' . Env::rootPath('cron/agente_pendencias.php') . ' >> ' . Env::rootPath('storage/logs/cron_agente.log') . ' 2>&1',
        ]);
    }

    public function executarAgora(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        try {
            $dispatcher = new NotificacaoDispatcher($this->repo);
            $res = $dispatcher->runAll();
            $this->flash(
                'success',
                "Varredura concluída: {$res['sent']} enviada(s), {$res['skipped_cooldown']} ignorada(s) por cooldown, {$res['errors']} erro(s)."
            );
        } catch (\Throwable $e) {
            $this->flash('error', 'Erro ao executar agente: ' . $e->getMessage());
        }

        $this->redirect('/m/agente-notificacoes');
    }
}
