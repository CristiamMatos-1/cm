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
            : $this->repo->listByClient((int)AuthMiddleware::userId());

        $this->renderModuleView('index', [
            'title'          => 'Projetos de Marketing Digital',
            'projetos'       => $projetos,
            'isAdmin'        => $isAdmin,
            'statusLabels'   => MarketingService::PROJETO_STATUSES,
        ]);
    }

    public function novo(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);

        $this->renderModuleView('form', [
            'title'        => 'Nova Proposta / Projeto de Marketing',
            'clientes'     => $this->repo->getClients(),
            'funcionarios' => $this->repo->getStaff(),
        ]);
    }

    public function salvar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN]);
        $this->requirePost();

        $dados = [
            'cliente_id'        => (int)($_POST['cliente_id'] ?? 0),
            'responsavel_id'    => !empty($_POST['responsavel_id']) ? (int)$_POST['responsavel_id'] : AuthMiddleware::userId(),
            'titulo'            => Security::sanitizeInput($_POST['titulo'] ?? ''),
            'escopo'            => Security::sanitizeInput($_POST['escopo'] ?? ''),
            'entregaveis'       => Security::sanitizeInput($_POST['entregaveis'] ?? ''),
            'cronograma'        => Security::sanitizeInput($_POST['cronograma'] ?? ''),
            'tipo_cobranca'     => in_array($_POST['tipo_cobranca'] ?? '', ['mensal', 'unico'], true) ? $_POST['tipo_cobranca'] : 'mensal',
            'valor'             => Security::parseMoney($_POST['valor'] ?? '0'),
            'dia_vencimento'    => max(1, min(28, (int)($_POST['dia_vencimento'] ?? 10))),
            'data_inicio'       => Security::sanitizeInput($_POST['data_inicio'] ?? ''),
            'data_previsao_fim' => Security::sanitizeInput($_POST['data_previsao_fim'] ?? ''),
        ];

        if ($dados['cliente_id'] <= 0 || $dados['titulo'] === '' || $dados['escopo'] === '' || $dados['entregaveis'] === '') {
            $this->flash('error', 'Preencha cliente, título, escopo e entregáveis.');
            $this->redirect('/m/marketing/novo');
        }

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

        $projectId = $this->service->createProposal($dados, $milestones);
        $this->flash('success', 'Proposta de Marketing #' . $projectId . ' criada com sucesso!');
        $this->redirect('/m/marketing/ver/' . $projectId);
    }

    /**
     * Painel detalhado com timeline interativa (AJAX) de etapas, comentários e anexos.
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
        $total = count($etapas);
        $done = count(array_filter($etapas, static fn($e) => $e['status'] === 'concluido'));

        $this->renderModuleView('ver', [
            'title'          => 'Marketing: ' . $project['titulo'],
            'projeto'        => $project,
            'etapas'         => $etapas,
            'comentarios'    => $this->repo->getComments((int)$project['id']),
            'anexos'         => $this->repo->getAttachments((int)$project['id']),
            'aprovacoesLog'  => $this->repo->getApprovalLogs((int)$project['id']),
            'progressPct'    => $total > 0 ? (int)round(($done / $total) * 100) : 0,
            'isAdmin'        => AuthMiddleware::isAdmin(),
            'etapaStatuses'  => MarketingService::ETAPA_STATUSES,
            'projetoStatuses'=> MarketingService::PROJETO_STATUSES,
            'approvalLink'   => Env::appUrl('m/marketing/proposta/' . rawurlencode($project['token_aprovacao'])),
        ]);
    }

    /**
     * Envia e-mail com o link público de aprovação da proposta ao cliente.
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

        $link = Env::appUrl('m/marketing/proposta/' . rawurlencode($project['token_aprovacao']));
        $tipoLabel = $project['tipo_cobranca'] === 'mensal' ? 'Mensal' : 'Valor Único';
        $valorFmt = 'R$ ' . number_format((float)$project['valor'], 2, ',', '.');

        $html = "<p>Sua proposta de <strong>Marketing Digital</strong> está pronta para avaliação:</p>"
            . "<p><strong>Projeto:</strong> " . Security::esc($project['titulo']) . "<br>"
            . "<strong>Investimento:</strong> {$valorFmt} ({$tipoLabel})</p>"
            . "<p style='margin:24px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 24px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Visualizar e Aprovar Proposta</a></p>";

        $ok = MailHelper::enviarEmail($project['cliente_email'], $project['cliente_nome'], 'Proposta de Marketing: ' . $project['titulo'], $html);
        $this->flash($ok ? 'success' : 'error', $ok ? 'Proposta enviada por e-mail ao cliente.' : 'Falha ao enviar e-mail. Verifique as configurações SMTP no .env.');
        $this->redirect('/m/marketing/ver/' . (int)$id);
    }

    /**
     * Página pública de aprovação/ajuste da proposta via token seguro (sem login obrigatório).
     */
    public function proposta(string $token): void
    {
        $project = $this->repo->findByToken($token);
        if (!$project) {
            http_response_code(404);
            $this->renderModuleView('proposta_publica', [
                'projeto' => null,
                'etapas'  => [],
                'logs'    => [],
            ], false);
            return;
        }

        $this->renderModuleView('proposta_publica', [
            'projeto'       => $project,
            'etapas'        => $this->repo->getMilestones((int)$project['id']),
            'logs'          => $this->repo->getApprovalLogs((int)$project['id']),
            'projetoStatuses' => MarketingService::PROJETO_STATUSES,
        ], false);
    }

    /**
     * Recebe decisão pública (aprovar ou solicitar ajuste) com gravação de IP, User-Agent e data/hora.
     */
    public function decidirProposta(): void
    {
        $this->requirePost();

        $token = trim((string)($_POST['token'] ?? ''));
        $acao = trim((string)($_POST['acao'] ?? ''));
        $observacao = Security::sanitizeInput($_POST['observacao'] ?? '');

        $res = $this->service->processProposalDecision(
            $token,
            $acao,
            $observacao !== '' ? $observacao : null,
            AuthMiddleware::clientIp(),
            AuthMiddleware::userAgent()
        );

        if ($this->isAjax()) {
            $this->json([
                'success' => $res['ok'],
                'message' => $res['message'],
                'status'  => $res['status'] ?? null,
            ], $res['ok'] ? 200 : 409);
        }

        $this->flash($res['ok'] ? 'success' : 'error', $res['message']);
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

        // Cliente só pode aprovar etapas que estejam "em_aprovacao" -> "concluido"
        if (AuthMiddleware::isCliente()) {
            if ($milestone['status'] !== 'em_aprovacao' || $status !== 'concluido') {
                $this->json(['success' => false, 'message' => 'Clientes só podem aprovar etapas que estejam Em Aprovação.'], 403);
            }
            $waitingClient = false;
        }

        try {
            $result = $this->service->updateMilestone((int)$etapaId, $status, $waitingClient);
            $this->json([
                'success'       => true,
                'message'       => 'Etapa atualizada com sucesso.',
                'milestone'     => $result['milestone'],
                'status_label'  => MarketingService::ETAPA_STATUSES[$status] ?? $status,
                'progress'      => $result['progress'],
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Endpoint JSON AJAX: Adiciona etapa nova ao cronograma do projeto (Admin).
     */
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

    /**
     * Endpoint JSON AJAX: Adiciona comentário na timeline sem recarregar a página.
     */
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

    /**
     * Endpoint JSON AJAX: Upload seguro de anexo (armazenado em /storage/uploads/marketing).
     */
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
     * Entrega autenticada de anexo em /storage/uploads com validação RBAC/ownership.
     */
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
}
