<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Controllers;

use app\Helpers\MailHelper;
use app\Helpers\Security;
use Config\AuthMiddleware;
use Config\Env;
use Config\ModuleController;
use Config\StorageGuard;
use Modules\AssistenciaTecnica\Repositories\OrdemServicoRepository;
use Modules\AssistenciaTecnica\Services\OrdemServicoService;
use Modules\AssistenciaTecnica\Services\RelatorioPdfService;

class AssistenciaController extends ModuleController
{
    private OrdemServicoRepository $repo;
    private OrdemServicoService $service;
    private RelatorioPdfService $pdfService;

    public function __construct()
    {
        $this->moduleDir = dirname(__DIR__);
        $this->repo = new OrdemServicoRepository();
        $this->service = new OrdemServicoService($this->repo);
        $this->pdfService = new RelatorioPdfService();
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
            'statusLabels' => OrdemServicoService::STATUSES,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function ativosCliente(string $clienteId): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->jsonResponse(['ok' => true, 'ativos' => $this->repo->getAssetsByClient((int)$clienteId)]);
    }

    public function nova(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);

        $this->renderModuleView('nova', [
            'title'             => 'Abrir Ordem de Serviço — Computador / Notebook',
            'clientes'          => $this->repo->getClients(),
            'tecnicos'          => $this->repo->getTechnicians(),
            'checklistItems'    => OrdemServicoService::CHECKLIST_ITEMS,
            'selectedClienteId' => (int)($_GET['cliente_id'] ?? 0),
        ]);
    }

    public function salvar(): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        $checklist = [];
        $postedChecklist = $_POST['checklist'] ?? [];
        foreach (OrdemServicoService::CHECKLIST_ITEMS as $key => $label) {
            $checklist[$key] = is_array($postedChecklist) && in_array($key, $postedChecklist, true);
        }

        $usouPecas = !empty($_POST['usou_pecas']);
        $hardwareItems = [];
        $pecaDescs = $_POST['peca_descricao'] ?? [];
        $pecaQtds = $_POST['peca_quantidade'] ?? [];
        $pecaValores = $_POST['peca_valor'] ?? [];

        if ($usouPecas && is_array($pecaDescs)) {
            foreach ($pecaDescs as $idx => $desc) {
                $cleanDesc = Security::sanitizeInput((string)$desc);
                $qtd = max(1, (int)($pecaQtds[$idx] ?? 1));
                $val = max(0.0, Security::parseMoney($pecaValores[$idx] ?? '0'));
                if ($cleanDesc !== '') {
                    $hardwareItems[] = [
                        'descricao'      => $cleanDesc,
                        'quantidade'     => $qtd,
                        'valor_unitario' => $val,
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

        $res = $this->service->openOrder($dados, $_FILES['fotos'] ?? [], (int)AuthMiddleware::userId(), $hardwareItems);
        $osNova = $this->repo->findById((int)$res['id']);
        if ($osNova) {
            $linkOs = Env::appUrl('m/assistencia-tecnica/aprovar/' . rawurlencode((string)$osNova['token_aprovacao']));
            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Nova Ordem de Serviço — ' . $osNova['codigo_os'],
                'Ordem de Serviço Aberta',
                [
                    'Código OS'   => $osNova['codigo_os'],
                    'Cliente'     => $osNova['cliente_nome'] ?? '-',
                    'Equipamento' => $osNova['marca'] . ' ' . $osNova['modelo'],
                    'Defeito'     => $osNova['defeito_relatado'],
                    'Total'       => 'R$ ' . number_format((float)$osNova['valor_total'], 2, ',', '.'),
                ],
                Env::appUrl('m/assistencia-tecnica/ver/' . (int)$osNova['id'])
            );
            \app\Services\AdminMirrorNotifier::notifyClient(
                ['nome' => $osNova['cliente_nome'] ?? '', 'email' => $osNova['cliente_email'] ?? '', 'telefone' => $osNova['cliente_telefone'] ?? ''],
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

        $this->renderModuleView('ver', [
            'title'          => 'OS ' . $os['codigo_os'],
            'os'             => $os,
            'checklist'      => json_decode((string)($os['checklist_entrada'] ?? '{}'), true) ?: [],
            'checklistItems' => OrdemServicoService::CHECKLIST_ITEMS,
            'itens'          => $this->repo->getBudgetItems((int)$os['id']),
            'fotos'          => $this->repo->getPhotos((int)$os['id']),
            'logs'           => $this->repo->getApprovalLogs((int)$os['id']),
            'tecnicos'       => AuthMiddleware::isCliente() ? [] : $this->repo->getTechnicians(),
            'statusLabels'   => OrdemServicoService::STATUSES,
            'isStaff'        => !AuthMiddleware::isCliente(),
            'approvalLink'   => Env::appUrl('m/assistencia-tecnica/aprovar/' . rawurlencode($os['token_aprovacao'])),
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
            'Atualização de Ordem de Serviço',
            [
                'Código OS' => $os['codigo_os'],
                'Cliente'   => $os['cliente_nome'] ?? '-',
                'Status'    => OrdemServicoService::STATUSES[$status] ?? $status,
                'Orçamento' => $orcStatus,
            ],
            Env::appUrl('m/assistencia-tecnica/ver/' . (int)$id)
        );

        $this->flash('success', 'Ordem de Serviço, laudo técnico e valores atualizados com sucesso.');
        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$id);
    }

    public function adicionarItem(string $id): void
    {
        AuthMiddleware::requireRoles([AuthMiddleware::ROLE_ADMIN, AuthMiddleware::ROLE_TECNICO]);
        $this->requirePost();

        try {
            $this->service->addItem(
                (int)$id,
                (string)($_POST['tipo'] ?? 'peca'),
                Security::sanitizeInput($_POST['descricao'] ?? ''),
                (int)($_POST['quantidade'] ?? 1),
                Security::parseMoney($_POST['valor_unitario'] ?? '0')
            );
            $this->flash('success', 'Item adicionado ao orçamento da OS.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect('/m/assistencia-tecnica/ver/' . (int)$id);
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
     */
    public function aprovar(string $token): void
    {
        $os = $this->repo->findByToken($token);
        $this->renderModuleView('aprovar_publico', [
            'os'           => $os,
            'itens'        => $os ? $this->repo->getBudgetItems((int)$os['id']) : [],
            'statusLabels' => OrdemServicoService::STATUSES,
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
                    'Decisão de Orçamento de Ordem de Serviço',
                    [
                        'Código OS'  => $osAtual['codigo_os'],
                        'Cliente'    => $osAtual['cliente_nome'] ?? '-',
                        'Decisão'    => strtoupper($acao),
                        'Valor'      => 'R$ ' . number_format((float)$osAtual['valor_total'], 2, ',', '.'),
                        'Observação' => $obs ?: '-',
                    ],
                    Env::appUrl('m/assistencia-tecnica/ver/' . (int)$osAtual['id']),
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
