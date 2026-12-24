<?php
declare(strict_types=1);

namespace Modules\Marketing\Controllers;

use app\Helpers\MailHelper;
use app\Helpers\Security;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Config\StorageGuard;
use Modules\Marketing\Repositories\MarketingRepository;
use Modules\Marketing\Services\MarketingService;

class MarketingController extends ModuleController
{
    private MarketingRepository $repo;
    private MarketingService $service;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        $this->repo = new MarketingRepository();
        $this->service = new MarketingService($this->repo);
    }

    /**
     * Lista projetos (Admin vê todos; Cliente vê apenas os seus).
     */
    public function index(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);

        $isAdmin = AuthMiddleware::isAdmin();
        $projetos = $isAdmin
            ? $this->repo->listAll()
            : $this->repo->listByClient((int)AuthMiddleware::ownerClientId());

        $this->renderModuleView('index', [
            'title'        => 'Projetos de Marketing Digital',
            'projetos'     => $projetos,
            'isAdmin'      => $isAdmin,
            'statusLabels' => MarketingService::PROJETO_STATUSES,
        ]);
    }

    public function novo(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);

        $this->renderModuleView('form', [
            'title'              => 'Nova Proposta / Projeto de Marketing Digital',
            'projeto'            => null,
            'plataformas'        => [],
            'clientes'           => $this->repo->getClients(),
            'funcionarios'       => $this->repo->getStaff(),
            'defaultCondicoes'   => MarketingService::DEFAULT_CONDICOES,
            'defaultDocTemplate' => MarketingService::DEFAULT_DOCUMENT_TEMPLATE,
            'isEdit'             => false,
        ]);
    }

    public function editar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $project = $this->repo->findById((int)$id);
        if (!$project) {
            $this->flash('error', 'Projeto de marketing não encontrado.');
            $this->redirect('/m/marketing');
        }

        $this->renderModuleView('form', [
            'title'              => 'Editar Projeto de Marketing #' . (int)$project['id'],
            'projeto'            => $project,
            'plataformas'        => $this->repo->getPlatforms((int)$project['id']),
            'clientes'           => $this->repo->getClients(),
            'funcionarios'       => $this->repo->getStaff(),
            'defaultCondicoes'   => MarketingService::DEFAULT_CONDICOES,
            'defaultDocTemplate' => MarketingService::DEFAULT_DOCUMENT_TEMPLATE,
            'isEdit'             => true,
        ]);
    }

    public function salvar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $dados = $this->extractProjectPayload();
        if ($dados['cliente_id'] <= 0 || $dados['titulo'] === '' || $dados['escopo'] === '' || $dados['entregaveis'] === '') {
            $this->flash('error', 'Preencha cliente, título, escopo e entregáveis.');
            $this->redirect('/m/marketing/novo');
        }

        $platforms = $this->extractPlatformsPayload();
        $milestones = $this->extractMilestonesPayload();

        $projectId = $this->service->createProposal($dados, $platforms, $milestones, (int)AuthMiddleware::userId());
        $this->flash('success', 'Proposta de Marketing #' . $projectId . ' criada com sucesso!');
        $this->redirect('/m/marketing/ver/' . $projectId);
    }

    public function atualizar(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $project = $this->repo->findById((int)$id);
        if (!$project) {
            $this->flash('error', 'Projeto não encontrado.');
            $this->redirect('/m/marketing');
        }

        $dados = $this->extractProjectPayload();
        if ($dados['titulo'] === '' || $dados['escopo'] === '' || $dados['entregaveis'] === '') {
            $this->flash('error', 'Título, escopo e entregáveis são obrigatórios.');
            $this->redirect('/m/marketing/editar/' . (int)$id);
        }

        $platforms = $this->extractPlatformsPayload();
        $this->service->updateProposal((int)$id, $dados, $platforms, (int)AuthMiddleware::userId());

        $this->flash('success', 'Proposta/Projeto de Marketing atualizado com sucesso!');
        $this->redirect('/m/marketing/ver/' . (int)$id);
    }

    /**
     * Painel detalhado com valores DevSolutio vs Plataformas, redação viva, autorização do cliente e timeline interativa (AJAX).
     */
    public function ver(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $project = $this->repo->findById((int)$id);

        if (!$project) {
            $this->flash('error', 'Projeto de marketing não encontrado.');
            $this->redirect('/m/marketing');
        }

        AuthMiddleware::assertClientOwnership((int)$project['cliente_id']);

        $etapas = $this->repo->getMilestones((int)$project['id']);
        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $resumoFinanceiro = $this->service->computeFinancialSummary($project, $plataformas);
        $total = count($etapas);
        $done = count(array_filter($etapas, static fn($e) => $e['status'] === 'concluido'));

        $this->renderModuleView('ver', [
            'title'              => 'Marketing: ' . $project['titulo'],
            'projeto'            => $project,
            'plataformas'        => $plataformas,
            'resumoFinanceiro'   => $resumoFinanceiro,
            'etapas'             => $etapas,
            'comentarios'        => $this->repo->getComments((int)$project['id']),
            'anexos'             => $this->repo->getAttachments((int)$project['id']),
            'aprovacoesLog'      => $this->repo->getApprovalLogs((int)$project['id']),
            'revisoesDocumento'  => $this->repo->getDocumentRevisions((int)$project['id']),
            'defaultDocTemplate' => MarketingService::DEFAULT_DOCUMENT_TEMPLATE,
            'progressPct'        => $total > 0 ? (int)round(($done / $total) * 100) : 0,
            'isAdmin'            => AuthMiddleware::isAdmin(),
            'etapaStatuses'      => MarketingService::ETAPA_STATUSES,
            'projetoStatuses'    => MarketingService::PROJETO_STATUSES,
            'approvalLink'       => Env::appUrl('m/marketing/proposta/' . rawurlencode($project['token_aprovacao'])),
        ]);
    }

    /**
     * Envia e-mail com o resumo completo (DevSolutio + Plataformas) e link público de autorização.
     */
    public function enviarPropostaEmail(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $project = $this->repo->findById((int)$id);
        if (!$project || empty($project['cliente_email'])) {
            $this->flash('error', 'Projeto não encontrado ou cliente sem e-mail cadastrado.');
            $this->redirect('/m/marketing');
        }

        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $fin = $this->service->computeFinancialSummary($project, $plataformas);
        $link = Env::appUrl('m/marketing/proposta/' . rawurlencode($project['token_aprovacao']));
        $tipoLabel = $project['tipo_cobranca'] === 'mensal' ? 'Mensal' : 'Valor Único';

        $fmt = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');

        $html = "<p>Sua proposta de <strong>Marketing Digital — DevSolutio</strong> está disponível para leitura completa e autorização online:</p>"
            . "<p><strong>Projeto:</strong> " . Security::esc($project['titulo']) . "</p>"
            . "<div style='background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin:16px 0;'>"
            . "<p style='margin:0 0 6px;'><strong>1. Valores pagos à DevSolutio (Gestão/Serviço):</strong> " . $fmt($fin['devsolutio_fee']) . " ({$tipoLabel})"
            . ($fin['devsolutio_setup'] > 0 ? " + Setup único de " . $fmt($fin['devsolutio_setup']) : "") . "</p>"
            . "<p style='margin:0 0 6px;'><strong>2. Investimento pago diretamente às Plataformas:</strong> " . $fmt($fin['plataformas_total']) . " <small>(pago diretamente pelo cliente às plataformas de mídia/ferramentas)</small></p>"
            . "<p style='margin:8px 0 0;border-top:1px solid #cbd5e1;padding-top:8px;'><strong>Investimento Total Previsto (1º ciclo):</strong> " . $fmt($fin['investimento_total_primeiro_mes']) . "</p>"
            . "</div>"
            . "<p style='margin:24px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 24px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Ler Proposta Completa e Autorizar</a></p>";

        $ok = MailHelper::enviarEmail($project['cliente_email'], $project['cliente_nome'], 'Proposta de Marketing Digital: ' . $project['titulo'], $html);
        $this->flash($ok ? 'success' : 'error', $ok ? 'Proposta enviada por e-mail ao cliente.' : 'Falha ao enviar e-mail. Verifique as configurações SMTP no .env.');
        $this->redirect('/m/marketing/ver/' . (int)$id);
    }

    /**
     * Gera link WhatsApp com resumo transparente (DevSolutio vs Plataformas) e link de autorização.
     */
    public function enviarWhatsApp(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $project = $this->repo->findById((int)$id);
        if (!$project || empty($project['cliente_telefone'])) {
            $this->flash('error', 'Projeto não encontrado ou cliente sem telefone cadastrado.');
            $this->redirect('/m/marketing/ver/' . (int)$id);
        }

        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $fin = $this->service->computeFinancialSummary($project, $plataformas);
        $link = Env::appUrl('m/marketing/proposta/' . rawurlencode($project['token_aprovacao']));
        $fmt = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
        $tipoLbl = $project['tipo_cobranca'] === 'mensal' ? '/mês' : ' (único)';

        $msg = "Olá {$project['cliente_nome']}!\n\n"
            . "Sua proposta de *Marketing Digital — DevSolutio* (*{$project['titulo']}*) está pronta:\n\n"
            . "🏢 *Valores pagos à DevSolutio:* {$fmt($fin['devsolutio_fee'])}{$tipoLbl}"
            . ($fin['devsolutio_setup'] > 0 ? " + Setup {$fmt($fin['devsolutio_setup'])}" : "") . "\n"
            . "📣 *Verba paga diretamente às Plataformas:* {$fmt($fin['plataformas_total'])}\n"
            . "💰 *Investimento Total Previsto:* {$fmt($fin['investimento_total_primeiro_mes'])}\n\n"
            . "Acesse o link abaixo para ler todos os detalhes e autorizar online:\n{$link}";

        $phone = preg_replace('/\D/', '', (string)$project['cliente_telefone']);
        if (strlen($phone) <= 11 && strpos($phone, '55') !== 0) {
            $phone = '55' . $phone;
        }

        header('Location: https://wa.me/' . $phone . '?text=' . rawurlencode($msg));
        exit;
    }

    /**
     * Impressão A4 Timbrada (Times New Roman 12pt Justificado) da Proposta / Projeto de Marketing Digital.
     */
    public function imprimir(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $project = $this->repo->findById((int)$id);
        if (!$project) {
            http_response_code(404);
            exit('Projeto de marketing não encontrado.');
        }
        AuthMiddleware::assertClientOwnership((int)$project['cliente_id']);

        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $etapas = $this->repo->getMilestones((int)$project['id']);
        $body = \app\Services\DocumentPrintService::buildMarketingBody($project, $plataformas, $etapas);

        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Proposta / Projeto de Marketing Digital — ' . $project['titulo'],
            'Proposta #' . (int)$project['id'] . ' · Cliente: ' . ($project['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/m/marketing/pdf/' . (int)$project['id'],
            false,
            BASE_URL . '/m/marketing/ver/' . (int)$project['id']
        );
        exit;
    }

    public function pdf(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $project = $this->repo->findById((int)$id);
        if (!$project) {
            http_response_code(404);
            exit('Projeto de marketing não encontrado.');
        }
        AuthMiddleware::assertClientOwnership((int)$project['cliente_id']);

        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $etapas = $this->repo->getMilestones((int)$project['id']);
        $body = \app\Services\DocumentPrintService::buildMarketingBody($project, $plataformas, $etapas);

        \app\Services\DocumentPrintService::streamPdf(
            'Marketing_' . (int)$project['id'] . '.pdf',
            'Proposta / Projeto de Marketing Digital — ' . $project['titulo'],
            'Proposta #' . (int)$project['id'] . ' · Cliente: ' . ($project['cliente_nome'] ?? ''),
            $body
        );
    }

    public function imprimirPublica(string $token): void
    {
        $project = $this->repo->findByToken($token);
        if (!$project) {
            http_response_code(404);
            exit('Proposta não encontrada.');
        }
        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $etapas = $this->repo->getMilestones((int)$project['id']);
        $body = \app\Services\DocumentPrintService::buildMarketingBody($project, $plataformas, $etapas);

        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Proposta de Marketing Digital — ' . $project['titulo'],
            'Proposta #' . (int)$project['id'] . ' · Cliente: ' . ($project['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/m/marketing/pdfPublica/' . rawurlencode($token),
            false,
            BASE_URL . '/m/marketing/proposta/' . rawurlencode($token)
        );
        exit;
    }

    public function pdfPublica(string $token): void
    {
        $project = $this->repo->findByToken($token);
        if (!$project) {
            http_response_code(404);
            exit('Proposta não encontrada.');
        }
        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $etapas = $this->repo->getMilestones((int)$project['id']);
        $body = \app\Services\DocumentPrintService::buildMarketingBody($project, $plataformas, $etapas);

        \app\Services\DocumentPrintService::streamPdf(
            'Proposta_Marketing_' . (int)$project['id'] . '.pdf',
            'Proposta de Marketing Digital — ' . $project['titulo'],
            'Proposta #' . (int)$project['id'] . ' · Cliente: ' . ($project['cliente_nome'] ?? ''),
            $body
        );
    }

    /**
     * Página pública completa de leitura e autorização da proposta via token seguro (sem login obrigatório).
     */
    public function proposta(string $token): void
    {
        $project = $this->repo->findByToken($token);
        if (!$project) {
            http_response_code(404);
            $this->renderModuleView('proposta_publica', [
                'projeto'          => null,
                'plataformas'      => [],
                'resumoFinanceiro' => [],
                'etapas'           => [],
                'logs'             => [],
            ], false);
            return;
        }

        $plataformas = $this->repo->getPlatforms((int)$project['id']);
        $this->renderModuleView('proposta_publica', [
            'projeto'          => $project,
            'plataformas'      => $plataformas,
            'resumoFinanceiro' => $this->service->computeFinancialSummary($project, $plataformas),
            'etapas'           => $this->repo->getMilestones((int)$project['id']),
            'logs'             => $this->repo->getApprovalLogs((int)$project['id']),
            'projetoStatuses'  => MarketingService::PROJETO_STATUSES,
        ], false);
    }

    /**
     * Recebe decisão do cliente (via link público OU via portal logado) com aceite dos termos e auditoria completa.
     */
    public function decidirProposta(): void
    {
        $this->requirePost();

        $token = trim((string)($_POST['token'] ?? ''));
        $acao = trim((string)($_POST['acao'] ?? ''));
        $autorizadorNome = Security::sanitizeInput($_POST['autorizador_nome'] ?? ($_SESSION['user_name'] ?? ''));
        $observacao = Security::sanitizeInput($_POST['observacao'] ?? '');
        $aceiteTermos = !empty($_POST['aceite_termos']);
        $returnTo = (string)($_POST['return_to'] ?? 'public');

        if ($acao === 'aprovado' && !$aceiteTermos) {
            $msg = 'Marque a caixa de ciência e concordância antes de autorizar a proposta.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $msg], 422);
            }
            $this->flash('error', $msg);
            if ($returnTo === 'portal' && !empty($_POST['projeto_id'])) {
                $this->redirect('/m/marketing/ver/' . (int)$_POST['projeto_id']);
            }
            $this->redirect('/m/marketing/proposta/' . rawurlencode($token));
        }

        $res = $this->service->processProposalDecision(
            $token,
            $acao,
            $autorizadorNome !== '' ? $autorizadorNome : null,
            $observacao !== '' ? $observacao : null,
            AuthMiddleware::clientIp(),
            AuthMiddleware::userAgent()
        );

        if (!empty($res['ok']) && !empty($res['project_id'])) {
            $proj = $this->repo->findById((int)$res['project_id']);
            if ($proj) {
                \app\Services\AdminMirrorNotifier::notifyAdmin(
                    'Proposta de Marketing ' . strtoupper($acao) . ' — ' . $proj['titulo'],
                    'Decisão em Proposta de Marketing Digital',
                    [
                        'Projeto'     => '#' . (int)$proj['id'] . ' — ' . $proj['titulo'],
                        'Cliente'     => $proj['cliente_nome'] ?? '-',
                        'Decisão'     => strtoupper($acao),
                        'Autorizador' => $autorizadorNome ?: '-',
                        'Observação'  => $observacao ?: '-',
                    ],
                    Env::appUrl('m/marketing/ver/' . (int)$proj['id']),
                    $acao === 'aprovado'
                );
            }
        }

        if ($this->isAjax()) {
            $this->json([
                'success' => $res['ok'],
                'message' => $res['message'],
                'status'  => $res['status'] ?? null,
            ], $res['ok'] ? 200 : 409);
        }

        $this->flash($res['ok'] ? 'success' : 'error', $res['message']);
        if ($returnTo === 'portal' && !empty($res['project_id'])) {
            $this->redirect('/m/marketing/ver/' . (int)$res['project_id']);
        }
        $this->redirect('/m/marketing/proposta/' . rawurlencode($token));
    }

    /**
     * Endpoint JSON AJAX: Atualiza status de uma etapa na timeline sem recarregar a página.
     */
    public function apiAtualizarEtapa(string $etapaId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $this->requirePost();

        $milestone = $this->repo->findMilestoneById((int)$etapaId);
        if (!$milestone) {
            $this->json(['success' => false, 'message' => 'Etapa não encontrada.'], 404);
        }

        $project = $this->repo->findById((int)$milestone['projeto_id']);
        if (!$project) {
            $this->json(['success' => false, 'message' => 'Projeto não encontrado.'], 404);
        }

        AuthMiddleware::assertClientOwnership((int)$project['cliente_id']);

        $body = $this->jsonInput();
        $status = (string)($body['status'] ?? $_POST['status'] ?? '');
        $waitingClient = (bool)($body['aguardando_cliente'] ?? $_POST['aguardando_cliente'] ?? false);

        if (AuthMiddleware::isCliente()) {
            if ($milestone['status'] !== 'em_aprovacao' || $status !== 'concluido') {
                $this->json(['success' => false, 'message' => 'Clientes só podem aprovar etapas que estejam Em Aprovação.'], 403);
            }
            $waitingClient = false;
        }

        try {
            $result = $this->service->updateMilestone((int)$etapaId, $status, $waitingClient);
            $this->json([
                'success'      => true,
                'message'      => 'Etapa atualizada com sucesso.',
                'milestone'    => $result['milestone'],
                'status_label' => MarketingService::ETAPA_STATUSES[$status] ?? $status,
                'progress'     => $result['progress'],
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function apiAdicionarEtapa(string $projetoId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $project = $this->repo->findById((int)$projetoId);
        if (!$project) {
            $this->json(['success' => false, 'message' => 'Projeto não encontrado.'], 404);
        }

        $titulo = Security::sanitizeInput($_POST['titulo'] ?? '');
        $descricao = Security::sanitizeInput($_POST['descricao'] ?? '');
        $prazo = Security::sanitizeInput($_POST['prazo'] ?? '');

        if ($titulo === '') {
            $this->json(['success' => false, 'message' => 'Informe o título da etapa.'], 422);
        }

        $existing = $this->repo->getMilestones((int)$projetoId);
        $etapaId = $this->repo->addMilestone((int)$projetoId, [
            'ordem'              => count($existing) + 1,
            'titulo'             => $titulo,
            'descricao'          => $descricao,
            'status'             => 'briefing',
            'prazo'              => $prazo ?: null,
            'aguardando_cliente' => 0,
        ]);

        $this->json([
            'success'   => true,
            'message'   => 'Etapa adicionada ao cronograma.',
            'milestone' => $this->repo->findMilestoneById($etapaId),
        ], 201);
    }

    public function apiAdicionarComentario(string $projetoId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $this->requirePost();

        $project = $this->repo->findById((int)$projetoId);
        if (!$project) {
            $this->json(['success' => false, 'message' => 'Projeto não encontrado.'], 404);
        }
        AuthMiddleware::assertClientOwnership((int)$project['cliente_id']);

        $mensagem = Security::sanitizeInput($_POST['mensagem'] ?? '');
        $etapaId = !empty($_POST['etapa_id']) ? (int)$_POST['etapa_id'] : null;

        if ($mensagem === '') {
            $this->json(['success' => false, 'message' => 'Digite uma mensagem para comentar.'], 422);
        }

        $commentId = $this->repo->addComment((int)$projetoId, $etapaId, (int)AuthMiddleware::userId(), $mensagem);

        $this->json([
            'success' => true,
            'message' => 'Comentário publicado.',
            'comment' => [
                'id'           => $commentId,
                'autor_nome'   => $_SESSION['user_name'] ?? 'Usuário',
                'autor_perfil' => AuthMiddleware::role(),
                'mensagem'     => $mensagem,
                'created_at'   => date('d/m/Y H:i'),
            ],
        ], 201);
    }

    public function apiUploadAnexo(string $projetoId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $this->requirePost();

        $project = $this->repo->findById((int)$projetoId);
        if (!$project) {
            $this->json(['success' => false, 'message' => 'Projeto não encontrado.'], 404);
        }
        AuthMiddleware::assertClientOwnership((int)$project['cliente_id']);

        if (empty($_FILES['anexo'])) {
            $this->json(['success' => false, 'message' => 'Selecione um arquivo para envio.'], 422);
        }

        $etapaId = !empty($_POST['etapa_id']) ? (int)$_POST['etapa_id'] : null;
        $res = $this->service->uploadAttachment((int)$projetoId, $etapaId, (int)AuthMiddleware::userId(), $_FILES['anexo']);

        if (!$res['ok']) {
            $this->json(['success' => false, 'message' => $res['error'] ?? 'Falha no upload.'], 422);
        }

        $att = $res['attachment'];
        $att['download_url'] = BASE_URL . '/m/marketing/baixarAnexo/' . $att['id'];
        $att['autor_nome'] = $_SESSION['user_name'] ?? 'Usuário';

        $this->json([
            'success'    => true,
            'message'    => 'Anexo enviado com segurança.',
            'attachment' => $att,
        ], 201);
    }

    /**
     * Endpoint JSON AJAX (e fallback POST): Salva a redação viva do projeto de Marketing e gera nova versão no histórico.
     */
    public function apiSalvarDocumento(string $projetoId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $project = $this->repo->findById((int)$projetoId);
        if (!$project) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Projeto de marketing não encontrado.'], 404);
            }
            $this->flash('error', 'Projeto de marketing não encontrado.');
            $this->redirect('/m/marketing');
        }

        $body = $this->jsonInput();
        $conteudo = trim(str_replace("\0", '', (string)($body['documento_projeto'] ?? $_POST['documento_projeto'] ?? '')));
        $resumo = trim(str_replace("\0", '', (string)($body['resumo_alteracao'] ?? $_POST['resumo_alteracao'] ?? '')));

        if ($conteudo === '') {
            $msg = 'Escreva o conteúdo da redação do projeto antes de salvar.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $msg], 422);
            }
            $this->flash('error', $msg);
            $this->redirect('/m/marketing/ver/' . (int)$projetoId);
        }

        try {
            $rev = $this->service->saveProjectDocument((int)$projetoId, (int)AuthMiddleware::userId(), $conteudo, $resumo);
            $rev['autor_nome'] = $_SESSION['user_name'] ?? 'DevSolutio';

            if ($this->isAjax()) {
                $this->json([
                    'success'  => true,
                    'message'  => 'Redação do projeto salva com sucesso (v' . $rev['versao'] . ')!',
                    'revision' => $rev,
                ]);
            }

            $this->flash('success', 'Redação do projeto salva com sucesso (v' . $rev['versao'] . ')!');
            $this->redirect('/m/marketing/ver/' . (int)$projetoId);
        } catch (\Throwable $e) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            $this->flash('error', $e->getMessage());
            $this->redirect('/m/marketing/ver/' . (int)$projetoId);
        }
    }

    public function baixarAnexo(string $anexoId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_CLIENTE]);
        $att = $this->repo->findAttachmentById((int)$anexoId);
        if (!$att) {
            http_response_code(404);
            exit('Anexo não encontrado.');
        }
        AuthMiddleware::assertClientOwnership((int)$att['cliente_id']);

        StorageGuard::streamFile($att['caminho_storage'], $att['nome_original'], true);
    }

    private function extractProjectPayload(): array
    {
        $valorDevSolutio = Security::parseMoney($_POST['valor_devsolutio'] ?? ($_POST['valor'] ?? '0'));
        $valorSetup = Security::parseMoney($_POST['valor_setup'] ?? '0');

        return [
            'cliente_id'           => (int)($_POST['cliente_id'] ?? 0),
            'responsavel_id'       => !empty($_POST['responsavel_id']) ? (int)$_POST['responsavel_id'] : AuthMiddleware::userId(),
            'titulo'               => Security::sanitizeInput($_POST['titulo'] ?? ''),
            'objetivos'            => Security::sanitizeInput($_POST['objetivos'] ?? ''),
            'escopo'               => Security::sanitizeInput($_POST['escopo'] ?? ''),
            'documento_projeto'    => trim(str_replace("\0", '', (string)($_POST['documento_projeto'] ?? ''))),
            'entregaveis'          => Security::sanitizeInput($_POST['entregaveis'] ?? ''),
            'cronograma'           => Security::sanitizeInput($_POST['cronograma'] ?? ''),
            'condicoes_comerciais' => Security::sanitizeInput($_POST['condicoes_comerciais'] ?? ''),
            'prazo_contrato_meses' => max(1, min(60, (int)($_POST['prazo_contrato_meses'] ?? 3))),
            'tipo_cobranca'        => in_array($_POST['tipo_cobranca'] ?? '', ['mensal', 'unico'], true) ? $_POST['tipo_cobranca'] : 'mensal',
            'valor_setup'          => max(0.0, $valorSetup),
            'valor_devsolutio'     => max(0.0, $valorDevSolutio),
            'dia_vencimento'       => max(1, min(28, (int)($_POST['dia_vencimento'] ?? 10))),
            'data_inicio'          => Security::sanitizeInput($_POST['data_inicio'] ?? ''),
            'data_previsao_fim'    => Security::sanitizeInput($_POST['data_previsao_fim'] ?? ''),
        ];
    }

    private function extractPlatformsPayload(): array
    {
        $nomes = $_POST['plat_nome'] ?? [];
        $tipos = $_POST['plat_tipo'] ?? [];
        $valores = $_POST['plat_valor'] ?? [];
        $formas = $_POST['plat_forma_pagamento'] ?? [];
        $obs = $_POST['plat_observacao'] ?? [];

        $platforms = [];
        if (is_array($nomes)) {
            foreach ($nomes as $idx => $nome) {
                $platforms[] = [
                    'plataforma'      => Security::sanitizeInput((string)$nome),
                    'tipo_cobranca'   => Security::sanitizeInput((string)($tipos[$idx] ?? 'mensal')),
                    'valor'           => Security::parseMoney($valores[$idx] ?? '0'),
                    'forma_pagamento' => Security::sanitizeInput((string)($formas[$idx] ?? '')),
                    'observacao'      => Security::sanitizeInput((string)($obs[$idx] ?? '')),
                ];
            }
        }
        return $platforms;
    }

    private function extractMilestonesPayload(): array
    {
        $milestones = [];
        $titulos = $_POST['etapa_titulo'] ?? [];
        $prazos = $_POST['etapa_prazo'] ?? [];
        $descs = $_POST['etapa_descricao'] ?? [];
        if (is_array($titulos)) {
            foreach ($titulos as $idx => $t) {
                $milestones[] = [
                    'titulo'    => Security::sanitizeInput((string)$t),
                    'prazo'     => Security::sanitizeInput((string)($prazos[$idx] ?? '')),
                    'descricao' => Security::sanitizeInput((string)($descs[$idx] ?? '')),
                ];
            }
        }
        return $milestones;
    }
}
