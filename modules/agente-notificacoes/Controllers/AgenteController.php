<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Controllers;

use app\Helpers\Security;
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

        $logDir = Env::rootPath('storage/logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $smtpConfigured = trim((string)Env::get('MAIL_HOST', '')) !== ''
            && trim((string)Env::get('MAIL_USERNAME', '')) !== ''
            && trim((string)Env::get('MAIL_PASSWORD', '')) !== '';
        $whatsappActive = Env::bool('WHATSAPP_WEBHOOK_ENABLED', false)
            && trim((string)Env::get('WHATSAPP_WEBHOOK_URL', '')) !== '';

        $phpBin = (defined('PHP_BINARY') && PHP_BINARY !== '' && stripos(PHP_BINARY, 'fpm') === false)
            ? PHP_BINARY
            : '/usr/local/bin/php';

        $this->renderModuleView('index', [
            'title'          => 'Agente de Notificações e Cobrança',
            'logs'           => $this->repo->listRecentLogs(50),
            'mensagens'      => $this->repo->listMessageTemplates(),
            'pendencias'     => [
                'mkt_propostas'         => count($this->repo->findPendingMarketingProposals()),
                'mkt_etapas'            => count($this->repo->findMarketingStagesWaitingClient()),
                'os_orcamentos'         => count($this->repo->findPendingOsBudgets()),
                'faturas'               => count($this->repo->findUpcomingAndOverdueInvoices($daysBefore)),
                'orcamentos_pendentes'  => count($this->repo->findPendingBudgets()),
                'contratos_recorrentes' => count($this->repo->findActiveAutoBillingContracts()),
            ],
            'cooldownHours'  => Env::int('NOTIF_COOLDOWN_HOURS', 24),
            'daysBefore'     => $daysBefore,
            'smtpConfigured' => $smtpConfigured,
            'whatsappActive' => $whatsappActive,
            'cronCommand'    => $phpBin . ' ' . Env::rootPath('cron/agente_pendencias.php') . ' >> ' . Env::rootPath('storage/logs/cron_agente.log') . ' 2>&1',
        ]);
    }

    public function salvarMensagem(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $chave = Security::sanitizeInput($_POST['chave'] ?? '');
        $assunto = Security::sanitizeInput($_POST['assunto_email'] ?? '');
        $corpo = trim((string)($_POST['corpo_mensagem'] ?? ''));
        $ativo = !empty($_POST['ativo']) ? 1 : 0;
        $cooldown = max(1, min(720, (int)($_POST['cooldown_horas'] ?? 48)));

        if ($chave === '' || $assunto === '' || $corpo === '') {
            $this->flash('error', 'Informe o assunto e o texto da mensagem automática.');
            $this->redirect('/m/agente-notificacoes');
        }

        try {
            $ok = $this->repo->saveMessageTemplate(
                $chave,
                $assunto,
                $corpo,
                $ativo,
                $cooldown,
                !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null
            );
            $this->flash(
                $ok ? 'success' : 'error',
                $ok ? 'Configuração de mensagem "' . $chave . '" salva com sucesso!' : 'Não foi possível salvar a mensagem.'
            );
        } catch (\Throwable $e) {
            error_log('[AgenteController::salvarMensagem] ' . $e->getMessage());
            $this->flash('error', 'Erro ao salvar mensagem automática: ' . $e->getMessage());
        }

        $this->redirect('/m/agente-notificacoes');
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
