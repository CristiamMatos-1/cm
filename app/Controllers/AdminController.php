<?php
namespace app\Controllers;

use app\Models\ChamadoModel;
use app\Models\FinanceiroModel;
use app\Models\UserModel;
use app\Models\ConfigModel;
use app\Models\OrcamentoModel;
use app\Models\DashboardModel;
use app\Models\AvulsoServiceModel;
use app\Models\ReportModel;
use app\Models\ContabilModel;
use app\Models\ProjetoModel;
use app\Helpers\Security;
use app\Helpers\UploadHelper;

class AdminController extends Controller {

    private const PERFIS_FUNCIONARIO = ['superadmin', 'admin', 'engenheiro', 'tecnico'];
    private const PERMISSOES_VALIDAS = ['abrir_chamado_admin', 'criar_orcamento', 'acesso_financeiro', 'gerar_relatorios', 'acesso_interno_cliente'];

    private function sanitizePermissoes($permissoes) {
        if (!is_array($permissoes)) {
            return json_encode([]);
        }
        return json_encode(array_values(array_intersect(self::PERMISSOES_VALIDAS, $permissoes)));
    }

    public function __construct() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/auth');
            exit;
        }

        if ($_SESSION['user_type'] === 'cliente') {
            $this->redirect('/client');
            exit;
        }

        // Técnicos e Engenheiros só acessam rotas administrativas permitidas pelo perfil/permissões granulares.
        if (in_array($_SESSION['user_type'], ['tecnico', 'engenheiro'], true)) {
            $url = isset($_GET['url']) ? trim((string)$_GET['url'], '/') : '';
            $parts = explode('/', strtolower($url));
            $action = $parts[1] ?? 'index';

            $userModel = new UserModel();
            $user = $userModel->getUserById($_SESSION['user_id']);
            $perms = json_decode($user['permissoes'] ?? '[]', true) ?: [];

            $staffItsmDefaultRoutes = [
                'chamados', 'novochamado', 'salvarchamado', 'editarchamado', 'salvaredicaochamado',
                'adicionarcomentariochamado', 'ativoscliente', 'imprimirchamado', 'pdfchamado',
                'enviaremailchamado', 'criarclienterapido',
            ];

            $routesByPermission = [
                'acesso_financeiro' => ['contabil', 'novolancamentocontabil', 'alterarstatuslancamento', 'darbaixarecebivel'],
                'criar_orcamento' => [
                    'orcamentos', 'novoorcamento', 'salvarorcamento', 'editarorcamento', 'salvaredicaoorcamento',
                    'aprovarorcamento', 'rejeitarorcamento', 'reativarorcamento',
                    'adicionaritemorcamento', 'removeritemorcamento',
                    'imprimirorcamento', 'imprimirorcamentonovo', 'pdforcamento', 'enviaremailorcamento', 'enviarwhatsapporcamento'
                ],
                'gerar_relatorios' => ['relatorios'],
                'abrir_chamado_admin' => $staffItsmDefaultRoutes,
                'acesso_interno_cliente' => ['clientes', 'editarcliente', 'salvaredicaocliente', 'imprimirinformacoescliente', 'pdfinformacoescliente', 'buscardocumento'],
            ];

            $engineerDefaultRoutes = [
                'clientes', 'editarcliente', 'salvaredicaocliente', 'imprimirinformacoescliente', 'pdfinformacoescliente', 'buscardocumento',
                'projetos', 'novoprojeto', 'salvarprojeto', 'editarprojeto', 'salvaredicaoprojeto', 'imprimirprojeto', 'pdfprojeto',
            ];

            $permitido = in_array($action, $staffItsmDefaultRoutes, true)
                || ($_SESSION['user_type'] === 'engenheiro' && in_array($action, $engineerDefaultRoutes, true));
            if (!$permitido) {
                foreach ($routesByPermission as $perm => $actions) {
                    if (in_array($perm, $perms, true) && in_array($action, $actions, true)) {
                        $permitido = true;
                        break;
                    }
                }
            }

            if (!$permitido) {
                $this->redirect('/tech');
                exit;
            }
        }
    }

    public function chamados() {
        $chamadoModel = new ChamadoModel();
        $filtroStatus = isset($_GET['status']) ? Security::sanitizeInput($_GET['status']) : '';
        $filtroPrioridade = isset($_GET['prioridade']) ? Security::sanitizeInput($_GET['prioridade']) : '';

        $this->view('admin/chamados_list', [
            'title'            => 'Chamados ITSM',
            'chamados'         => $chamadoModel->getAllChamados($filtroStatus !== '' ? $filtroStatus : null, $filtroPrioridade !== '' ? $filtroPrioridade : null),
            'filtroStatus'     => $filtroStatus,
            'filtroPrioridade' => $filtroPrioridade,
            'prioridades'      => ChamadoModel::PRIORIDADES,
            'podeExcluir'      => \Config\AuthMiddleware::isAdmin(),
            'csrf_token'       => Security::generateCsrfToken()
        ]);
    }

    public function novoChamado() {
        $userModel = new UserModel();
        $configModel = new ConfigModel();
        $chamadoModel = new ChamadoModel();

        $prefillCliente = !empty($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : 0;
        $ativos = $prefillCliente > 0 ? $configModel->getAssetsByClient($prefillCliente) : [];
        $ordens = $prefillCliente > 0 ? $chamadoModel->getOrdersByClient($prefillCliente) : [];

        $this->view('admin/novo_chamado', [
            'title'          => 'Abrir Novo Chamado ITSM',
            'clientes'       => $userModel->getAllClients(),
            'funcionarios'   => $userModel->getAllUsers(),
            'ativos'         => $ativos,
            'ordens'         => $ordens,
            'prefillCliente' => $prefillCliente,
            'categorias'     => ChamadoModel::CATEGORIAS,
            'prioridades'    => ChamadoModel::PRIORIDADES,
            'csrf_token'     => Security::generateCsrfToken()
        ]);
    }

    public function ativosCliente($clienteId) {
        $cid = (int)$clienteId;
        header('Content-Type: application/json; charset=utf-8');
        if ($cid <= 0) {
            echo json_encode(['assets' => [], 'ordens' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $configModel = new ConfigModel();
        $chamadoModel = new ChamadoModel();
        echo json_encode([
            'assets' => $configModel->getAssetsByClient($cid),
            'ordens' => $chamadoModel->getOrdersByClient($cid),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function salvarChamado() {
        $this->requirePost();

        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $tipoServico = Security::sanitizeInput($_POST['tipo_servico'] ?? '');
        $descricao = Security::sanitizeInput($_POST['descricao'] ?? '');
        $categoria = Security::sanitizeInput($_POST['categoria'] ?? 'Suporte Técnico');
        $prioridade = Security::sanitizeInput($_POST['prioridade'] ?? 'normal');
        if (!array_key_exists($prioridade, ChamadoModel::PRIORIDADES)) {
            $prioridade = 'normal';
        }
        $status = Security::sanitizeInput($_POST['status'] ?? 'aberto');
        $statusValidos = ['aberto', 'andamento', 'em_analise', 'em_execucao', 'esperando_peca', 'finalizado'];
        if (!in_array($status, $statusValidos, true)) {
            $status = 'aberto';
        }
        $atendimentoRaw = Security::sanitizeInput($_POST['atendimento'] ?? '');
        $atendimento = in_array($atendimentoRaw, ['remoto', 'presencial'], true) ? $atendimentoRaw : null;
        $solicitanteNome = Security::sanitizeInput($_POST['solicitante_nome'] ?? '');
        $assetId = !empty($_POST['asset_id']) ? (int)$_POST['asset_id'] : null;
        $osId = !empty($_POST['os_id']) ? (int)$_POST['os_id'] : null;
        $tecnicoId = !empty($_POST['tecnico_id']) ? (int)$_POST['tecnico_id'] : null;
        $programadorId = !empty($_POST['programador_id']) ? (int)$_POST['programador_id'] : null;
        $engenheiroId = !empty($_POST['engenheiro_id']) ? (int)$_POST['engenheiro_id'] : null;
        $notificarCliente = !empty($_POST['notificar_cliente']);

        if ($clienteId <= 0 || $tipoServico === '' || $descricao === '') {
            $this->flash('error', 'Selecione o cliente e informe o tipo de serviço e a descrição do chamado.');
            $this->redirect('/admin/novoChamado');
        }

        $userModel = new UserModel();
        $cliente = $userModel->getUserById($clienteId);
        if (!$cliente || $cliente['perfil'] !== 'cliente') {
            $this->flash('error', 'Cliente inválido.');
            $this->redirect('/admin/novoChamado');
        }

        if ($solicitanteNome === '') {
            $solicitanteNome = (string)($cliente['responsavel_nome'] ?: $cliente['nome']);
        }

        $chamadoModel = new ChamadoModel();
        $ticketId = $chamadoModel->createTicket([
            'cliente_id'             => $clienteId,
            'asset_id'               => $assetId,
            'os_id'                  => $osId,
            'aberto_por_user_id'     => (int)$_SESSION['user_id'],
            'solicitante_nome'       => $solicitanteNome,
            'categoria'              => $categoria,
            'prioridade'             => $prioridade,
            'tipo_servico'           => $tipoServico,
            'atendimento'            => $atendimento,
            'descricao'              => $descricao,
            'requisitos_solicitacao' => Security::sanitizeInput($_POST['requisitos_solicitacao'] ?? ''),
            'criterios_aceite'       => Security::sanitizeInput($_POST['criterios_aceite'] ?? ''),
            'status'                 => $status,
            'tecnico_id'             => $tecnicoId,
            'programador_id'         => $programadorId,
            'engenheiro_id'          => $engenheiroId,
        ]);

        if (!$ticketId) {
            $this->flash('error', 'Não foi possível registrar o chamado ITSM.');
            $this->redirect('/admin/novoChamado');
        }
        \app\Services\AuditLogService::registrar('itsm', 'abrir_chamado', 'tickets', (int)$ticketId, 'Chamado ITSM #' . (int)$ticketId . ' aberto: ' . $tipoServico, ['prioridade' => $prioridade, 'cliente_id' => $clienteId]);

        // Upload opcional de mídia / evidência
        if (!empty($_FILES['midia']['name']) && ($_FILES['midia']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $uploadResult = UploadHelper::processMediaUpload($_FILES['midia']);
            if (isset($uploadResult['success'])) {
                $chamadoModel->addMedia((int)$ticketId, (int)$_SESSION['user_id'], $uploadResult['success'], $uploadResult['type']);
            }
        }

        $autorNome = (string)($_SESSION['user_name'] ?? 'Equipe DevSolutio');
        $chamadoModel->addHistory(
            (int)$ticketId,
            (int)$_SESSION['user_id'],
            $autorNome,
            'abertura',
            'Chamado ITSM aberto internamente (' . $categoria . ' · Prioridade: ' . (ChamadoModel::PRIORIDADES[$prioridade] ?? $prioridade) . ' · Solicitante: ' . $solicitanteNome . ').',
            null,
            $status
        );

        \app\Services\AdminMirrorNotifier::notifyAdmin(
            'Novo Chamado ITSM #' . $ticketId . ' (Aberto pela Equipe) — ' . ($cliente['nome'] ?? ''),
            [
                'Chamado'     => '#' . $ticketId . ' — ' . $tipoServico,
                'Cliente'     => $cliente['nome'] ?? '-',
                'Solicitante' => $solicitanteNome,
                'Categoria'   => $categoria,
                'Prioridade'  => ChamadoModel::PRIORIDADES[$prioridade] ?? $prioridade,
                'Aberto por'  => $autorNome,
            ],
            \Config\Env::appUrl('admin/editarChamado/' . $ticketId),
            'Gerenciar Chamado'
        );

        if ($notificarCliente) {
            $linkCliente = \Config\Env::appUrl('client/verChamado/' . (int)$ticketId);
            \app\Services\AdminMirrorNotifier::notifyClient(
                (string)($cliente['nome'] ?? 'Cliente'),
                (string)($cliente['email'] ?? ''),
                (string)($cliente['telefone'] ?? ''),
                'Chamado #' . $ticketId . ' Aberto — DevSolutio',
                '<p>Um chamado de atendimento técnico <strong>#' . (int)$ticketId . ' (' . Security::esc($tipoServico) . ')</strong> foi registrado pela equipe DevSolutio para a sua conta.</p>'
                    . '<p><strong>Prioridade:</strong> ' . Security::esc(ChamadoModel::PRIORIDADES[$prioridade] ?? $prioridade) . ' &middot; <strong>Categoria:</strong> ' . Security::esc($categoria) . '</p>'
                    . '<p><a href="' . Security::esc($linkCliente) . '" style="display:inline-block;padding:10px 18px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Acompanhar Chamado no Portal</a></p>',
                "Olá " . ($cliente['nome'] ?? '') . "! Chamado #" . $ticketId . " (" . $tipoServico . ") registrado na DevSolutio. Acompanhe no portal: " . $linkCliente
            );
        }

        $this->flash('success', 'Chamado ITSM #' . (int)$ticketId . ' aberto com sucesso!');
        $this->redirect('/admin/editarChamado/' . (int)$ticketId);
    }

    public function editarChamado($id) {
        $chamadoModel = new ChamadoModel();
        $userModel = new UserModel();
        $configModel = new ConfigModel();

        $chamado = $chamadoModel->getById($id);
        
        if (!$chamado) {
            $this->flash('error', 'Chamado não encontrado.');
            $this->redirect('/admin/chamados');
            return;
        }

        $clienteId = (int)($chamado['cliente_id'] ?? 0);

        $this->view('admin/editar_chamado', [
            'title'        => 'Chamado ITSM #' . (int)$id,
            'chamado'      => $chamado,
            'funcionarios' => $userModel->getAllUsers(),
            'ativos'       => $clienteId > 0 ? $configModel->getAssetsByClient($clienteId) : [],
            'ordens'       => $clienteId > 0 ? $chamadoModel->getOrdersByClient($clienteId) : [],
            'historico'    => $chamadoModel->getHistory((int)$id),
            'midias'       => $chamadoModel->getMediaByTicket((int)$id),
            'categorias'   => ChamadoModel::CATEGORIAS,
            'prioridades'  => ChamadoModel::PRIORIDADES,
            'podeExcluir'  => \Config\AuthMiddleware::isAdmin(),
            'csrf_token'   => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoChamado($id) {
        $this->requirePost();

        $chamadoModel = new ChamadoModel();
        $anterior = $chamadoModel->getById((int)$id);
        if (!$anterior) {
            $this->flash('error', 'Chamado não encontrado.');
            $this->redirect('/admin/chamados');
        }

        $prioridade = Security::sanitizeInput($_POST['prioridade'] ?? ($anterior['prioridade'] ?? 'normal'));
        if (!array_key_exists($prioridade, ChamadoModel::PRIORIDADES)) {
            $prioridade = 'normal';
        }
        $atendimentoRaw = Security::sanitizeInput($_POST['atendimento'] ?? ($anterior['atendimento'] ?? ''));
        $atendimento = in_array($atendimentoRaw, ['remoto', 'presencial'], true) ? $atendimentoRaw : null;

        $dados = [
            'tecnico_id'       => !empty($_POST['tecnico_id']) ? (int)$_POST['tecnico_id'] : null,
            'programador_id'   => !empty($_POST['programador_id']) ? (int)$_POST['programador_id'] : null,
            'engenheiro_id'    => !empty($_POST['engenheiro_id']) ? (int)$_POST['engenheiro_id'] : null,
            'status'           => Security::sanitizeInput($_POST['status'] ?? 'aberto'),
            'prioridade'       => $prioridade,
            'categoria'        => Security::sanitizeInput($_POST['categoria'] ?? ($anterior['categoria'] ?? 'Suporte Técnico')),
            'solicitante_nome' => Security::sanitizeInput($_POST['solicitante_nome'] ?? ($anterior['solicitante_nome'] ?? '')),
            'atendimento'      => $atendimento,
            'asset_id'         => !empty($_POST['asset_id']) ? (int)$_POST['asset_id'] : null,
            'os_id'            => !empty($_POST['os_id']) ? (int)$_POST['os_id'] : null,
            'relatorio_final'        => Security::sanitizeInput($_POST['relatorio_final'] ?? ''),
            'requisitos_solicitacao' => Security::sanitizeInput($_POST['requisitos_solicitacao'] ?? ($anterior['requisitos_solicitacao'] ?? '')),
            'criterios_aceite'       => Security::sanitizeInput($_POST['criterios_aceite'] ?? ($anterior['criterios_aceite'] ?? '')),
            'valor_pecas'            => Security::parseMoney($_POST['valor_pecas'] ?? '0'),
            'valor_mao_obra'         => Security::parseMoney($_POST['valor_mao_obra'] ?? '0'),
            'valor_servico'          => Security::parseMoney($_POST['valor_servico'] ?? '0'),
            'forma_pagamento'        => !empty($_POST['forma_pagamento']) ? Security::sanitizeInput($_POST['forma_pagamento']) : null,
            'autorizado_por'         => !empty($_POST['autorizado_por']) ? (int)$_POST['autorizado_por'] : null,
        ];

        if (!empty($dados['autorizado_por']) && $dados['status'] !== 'aberto' && $dados['status'] !== 'rejeitado') {
            $dados['data_autorizacao'] = date('Y-m-d H:i:s');
        }

        $chamadoModel->atualizarChamadoAdmin((int)$id, $dados);
        \app\Services\AuditLogService::registrar('itsm', 'atualizar_chamado', 'tickets', (int)$id, 'Chamado ITSM #' . (int)$id . ' atualizado (status: ' . $dados['status'] . ')', ['status_anterior' => $anterior['status'] ?? null, 'status_novo' => $dados['status']]);

        // Registra no histórico de atendimento
        $mudancas = [];
        if (($anterior['status'] ?? '') !== $dados['status']) {
            $mudancas[] = 'Status alterado de "' . ($anterior['status'] ?? '-') . '" para "' . $dados['status'] . '"';
        }
        if (($anterior['prioridade'] ?? 'media') !== $dados['prioridade']) {
            $mudancas[] = 'Prioridade alterada para "' . (ChamadoModel::PRIORIDADES[$dados['prioridade']] ?? $dados['prioridade']) . '"';
        }
        if ((int)($anterior['tecnico_id'] ?? 0) !== (int)($dados['tecnico_id'] ?? 0)) {
            $mudancas[] = 'Técnico responsável atualizado';
        }
        if (trim((string)($anterior['relatorio_final'] ?? '')) !== trim($dados['relatorio_final']) && $dados['relatorio_final'] !== '') {
            $mudancas[] = 'Relatório técnico atualizado';
        }
        $msgHist = !empty($mudancas) ? implode(' · ', $mudancas) : 'Dados do chamado atualizados.';
        $chamadoModel->addHistory(
            (int)$id,
            (int)($_SESSION['user_id'] ?? 0) ?: null,
            (string)($_SESSION['user_name'] ?? 'Equipe DevSolutio'),
            ($anterior['status'] ?? '') !== $dados['status'] ? 'status' : 'atualizacao',
            $msgHist,
            (string)($anterior['status'] ?? ''),
            $dados['status']
        );

        $this->flash('success', 'Chamado #' . (int)$id . ' atualizado com sucesso!');
        $this->redirect('/admin/editarChamado/' . (int)$id);
    }

    public function adicionarComentarioChamado($id) {
        $this->requirePost();

        $chamadoModel = new ChamadoModel();
        $chamado = $chamadoModel->getById((int)$id);
        if (!$chamado) {
            $this->flash('error', 'Chamado não encontrado.');
            $this->redirect('/admin/chamados');
        }

        $mensagem = trim(Security::sanitizeInput($_POST['mensagem'] ?? ''));
        if ($mensagem === '') {
            $this->flash('error', 'Escreva uma anotação ou atualização de atendimento para registrar no histórico.');
            $this->redirect('/admin/editarChamado/' . (int)$id . '#historico');
        }

        $chamadoModel->addHistory(
            (int)$id,
            (int)($_SESSION['user_id'] ?? 0) ?: null,
            (string)($_SESSION['user_name'] ?? 'Equipe DevSolutio'),
            'comentario',
            $mensagem,
            (string)($chamado['status'] ?? ''),
            (string)($chamado['status'] ?? '')
        );

        $this->flash('success', 'Registro adicionado ao histórico de atendimento.');
        $this->redirect('/admin/editarChamado/' . (int)$id . '#historico');
    }

    public function enviarEmailChamado($id) {
        $this->requirePost();

        $chamadoModel = new ChamadoModel();
        $chamado = $chamadoModel->getById($id);

        if ($chamado && !empty($chamado['cliente_email'])) {
            $link = \Config\Env::appUrl('client/verChamado/' . (int)$id);
            $mensagem = "<p>Um novo serviço/chamado foi registrado e atualizado para você.</p>";
            $mensagem .= "<p>Você pode visualizar o Escopo, Valores e <strong>Autorizar a Execução</strong> acessando o link abaixo:</p>";
            $mensagem .= "<p><a href='" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . "' style='display:inline-block; padding:10px 20px; background-color:#1e3a8a; color:#fff; text-decoration:none; border-radius:5px;'>Visualizar e Autorizar Serviço</a></p>";
            
            $enviado = \app\Helpers\MailHelper::enviarEmail($chamado['cliente_email'], $chamado['cliente_nome'], "Acompanhamento de Serviço #" . (int)$id, $mensagem);
            $this->flash($enviado ? 'success' : 'error', $enviado ? 'E-mail enviado ao cliente.' : 'Não foi possível enviar o e-mail.');
        } else {
            $this->flash('error', 'Chamado não encontrado ou cliente sem e-mail.');
        }

        $this->redirect('/admin/editarChamado/' . (int)$id);
    }

    public function excluirChamado($id) {
        $this->requirePost();
        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Apenas administradores podem excluir chamados.');
            $this->redirect('/admin/chamados');
        }
        $chamadoModel = new ChamadoModel();
        $chamadoModel->deleteTicket($id);
        $this->flash('success', 'Chamado excluído com sucesso.');
        $this->redirect('/admin/chamados');
    }

    public function clientes() {
        $userModel = new UserModel();

        $this->view('admin/clientes_list', [
            'title'      => 'Clientes',
            'clientes'   => $userModel->getAllClients(true),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function editarCliente($id) {
        $userModel = new UserModel();
        $cliente = $userModel->getUserById($id);

        if (!$cliente || $cliente['perfil'] !== 'cliente' || !empty($cliente['deleted_at'])) {
            $this->flash('error', 'Cliente não encontrado.');
            $this->redirect('/admin/clientes');
            return;
        }

        $canAccessInternal = \Config\AuthMiddleware::canAccessClientInternalNotes();
        if (!$canAccessInternal) {
            unset($cliente['observacoes_internas']);
        }

        $subcontas = $userModel->getSubaccountsByParent($id);

        $this->view('admin/editar_cliente', [
            'title'             => 'Editar Cliente',
            'cliente'           => $cliente,
            'subcontas'         => $subcontas,
            'canAccessInternal' => $canAccessInternal,
            'csrf_token'        => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoCliente($id) {
        $this->requirePost();

        $canAccessInternal = \Config\AuthMiddleware::canAccessClientInternalNotes();

        $dados = [
            'tipo_pessoa'         => strtoupper(Security::sanitizeInput($_POST['tipo_pessoa'] ?? 'PF')) === 'PJ' ? 'PJ' : 'PF',
            'nome'                => Security::sanitizeInput($_POST['nome'] ?? ''),
            'nome_fantasia'       => Security::sanitizeInput($_POST['nome_fantasia'] ?? ''),
            'inscricao_estadual'  => Security::sanitizeInput($_POST['inscricao_estadual'] ?? ''),
            'ie_isento'           => !empty($_POST['ie_isento']) ? 1 : 0,
            'inscricao_municipal' => Security::sanitizeInput($_POST['inscricao_municipal'] ?? ''),
            'im_isento'           => !empty($_POST['im_isento']) ? 1 : 0,
            'regime_tributario'   => Security::sanitizeInput($_POST['regime_tributario'] ?? ''),
            'email'               => Security::sanitizeInput($_POST['email'] ?? ''),
            'email_financeiro'    => Security::sanitizeInput($_POST['email_financeiro'] ?? ''),
            'telefone'            => Security::sanitizeInput($_POST['telefone'] ?? ''),
            'cep'                 => Security::sanitizeInput($_POST['cep'] ?? ''),
            'logradouro'          => Security::sanitizeInput($_POST['logradouro'] ?? ''),
            'numero'              => Security::sanitizeInput($_POST['numero'] ?? ''),
            'complemento'         => Security::sanitizeInput($_POST['complemento'] ?? ''),
            'bairro'              => Security::sanitizeInput($_POST['bairro'] ?? ''),
            'cidade'              => Security::sanitizeInput($_POST['cidade'] ?? ''),
            'estado'              => strtoupper(Security::sanitizeInput($_POST['estado'] ?? '')),
            'responsavel_nome'    => Security::sanitizeInput($_POST['responsavel_nome'] ?? ''),
            'informacoes_cliente' => Security::sanitizeRichHtml($_POST['informacoes_cliente'] ?? '')
        ];

        if ($canAccessInternal) {
            $dados['observacoes_internas'] = Security::sanitizeRichHtml($_POST['observacoes_internas'] ?? '');
        }

        $userModel = new UserModel();
        if ($userModel->updateClient($id, $dados, $canAccessInternal)) {
            $this->flash('success', 'Cadastro fiscal e anotações do cliente salvos com sucesso.');
        } else {
            $this->flash('error', 'Não foi possível atualizar os dados do cliente.');
        }

        $this->redirect('/admin/editarCliente/' . (int)$id);
    }

    /**
     * Ativa ou Inativa um cliente (sem perder histórico).
     */
    public function toggleClienteAtivo($id) {
        $this->requirePost();
        $userModel = new UserModel();
        $res = $userModel->toggleClientActive((int)$id);
        if ($res === null) {
            $this->flash('error', 'Cliente não encontrado.');
        } else {
            $this->flash('success', $res ? 'Cliente ativado com sucesso.' : 'Cliente inativado com sucesso (acesso bloqueado; histórico preservado).');
        }
        $this->redirect('/admin/clientes');
    }

    /**
     * Troca ou reseta a senha do cliente (em branco = volta para CPF/CNPJ apenas números + troca no 1º acesso).
     */
    public function resetarSenhaCliente($id) {
        $this->requirePost();
        $novaSenha = trim((string)($_POST['nova_senha'] ?? ''));
        $forcarTroca = isset($_POST['forcar_troca']) ? !empty($_POST['forcar_troca']) : true;

        if ($novaSenha !== '' && strlen($novaSenha) < 6) {
            $this->flash('error', 'A nova senha personalizada deve ter pelo menos 6 caracteres.');
            $this->redirect('/admin/editarCliente/' . (int)$id);
            return;
        }

        $userModel = new UserModel();
        $cliente = $userModel->getUserById((int)$id);
        if ($userModel->resetClientPassword((int)$id, $novaSenha !== '' ? $novaSenha : null, $forcarTroca)) {
            $msg = $novaSenha !== ''
                ? 'Senha do cliente atualizada com sucesso.'
                : 'Senha resetada para o CPF/CNPJ (apenas números). O cliente receberá aviso para trocar a senha no primeiro acesso.';
            $this->flash('success', $msg);

            if ($cliente) {
                \app\Services\AdminMirrorNotifier::notifyAdmin(
                    'Senha de Cliente Resetada / Alterada',
                    [
                        'Cliente'      => $cliente['nome'] . ' (' . $cliente['cpf_cnpj'] . ')',
                        'Operador'     => (string)($_SESSION['user_name'] ?? 'Admin'),
                        'Tipo Reset'   => $novaSenha !== '' ? 'Senha personalizada definida pelo Admin' : 'Resetada para CPF/CNPJ (apenas números)',
                    ],
                    \Config\Env::appUrl('admin/editarCliente/' . (int)$id),
                    'Abrir Cliente'
                );
            }
        } else {
            $this->flash('error', 'Não foi possível resetar a senha deste cliente.');
        }

        $returnTo = ($_POST['return_to'] ?? '') === 'list' ? '/admin/clientes' : ('/admin/editarCliente/' . (int)$id);
        $this->redirect($returnTo);
    }

    /**
     * Exclusão lógica (Soft Delete) de cliente preservando todo o histórico financeiro/OS/contratos.
     */
    public function excluirCliente($id) {
        $this->requirePost();
        $userModel = new UserModel();
        $cliente = $userModel->getUserById((int)$id);
        if ($userModel->softDeleteClient((int)$id)) {
            $this->flash('success', 'Cliente excluído com segurança (histórico financeiro, OS e contratos preservados).');
            if ($cliente) {
                \app\Services\AdminMirrorNotifier::notifyAdmin(
                    'Cliente Excluído (Soft Delete)',
                    [
                        'Cliente'  => $cliente['nome'] . ' (' . $cliente['cpf_cnpj'] . ')',
                        'Operador' => (string)($_SESSION['user_name'] ?? 'Admin'),
                    ],
                    \Config\Env::appUrl('admin/clientes'),
                    'Ver Lista de Clientes'
                );
            }
        } else {
            $this->flash('error', 'Não foi possível excluir o cliente.');
        }
        $this->redirect('/admin/clientes');
    }

    /**
     * Endpoint de Cadastro Rápido Inline ("+ Novo Cliente") — aceita AJAX JSON e formulário padrão.
     * Cria cliente completo com dados fiscais e senha inicial = CPF/CNPJ (apenas números) com troca no 1º acesso.
     */
    public function criarClienteRapido() {
        $isAjax = $this->isAjax();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
                exit;
            }
            $this->redirect('/admin/clientes');
        }

        $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        if (!Security::validateCsrfToken($csrf)) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Token CSRF inválido. Recarregue a página.']);
                exit;
            }
            $this->flash('error', 'Token CSRF inválido.');
            $this->redirect('/admin/clientes');
        }

        $cpfCnpjRaw = Security::sanitizeInput($_POST['cpf_cnpj'] ?? '');
        $digits = \app\Helpers\DocumentValidator::onlyDigits($cpfCnpjRaw);
        $tipoPessoa = strtoupper(Security::sanitizeInput($_POST['tipo_pessoa'] ?? ''));
        if (!in_array($tipoPessoa, ['PF', 'PJ'], true)) {
            $tipoPessoa = \app\Helpers\DocumentValidator::detectTipoPessoa($cpfCnpjRaw);
        }

        $nome = Security::sanitizeInput($_POST['nome'] ?? '');
        $email = Security::sanitizeInput($_POST['email'] ?? '');

        $respondError = function (string $msg) use ($isAjax) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $this->flash('error', $msg);
            $this->redirect('/admin/clientes');
        };

        if ($nome === '' || $digits === '') {
            $respondError('Nome/Razão Social e CPF/CNPJ são obrigatórios.');
        }
        if (!\app\Helpers\DocumentValidator::isValidCpfOrCnpj($digits)) {
            $respondError('CPF ou CNPJ inválido. Verifique os números digitados.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $respondError('E-mail principal inválido.');
        }

        $userModel = new UserModel();
        if ($userModel->getUserByCpfCnpj($digits)) {
            $respondError('Já existe um cliente cadastrado com este CPF/CNPJ.');
        }
        if ($email !== '' && $userModel->getUserByEmail($email)) {
            $respondError('Já existe um usuário cadastrado com este e-mail.');
        }

        $senhaInicial = trim((string)($_POST['senha'] ?? ''));
        if ($senhaInicial === '') {
            $senhaInicial = $digits; // Padrão DevSolutio: CPF/CNPJ apenas números
        }

        $dados = [
            'tipo_pessoa'         => $tipoPessoa,
            'cpf_cnpj'            => \app\Helpers\DocumentValidator::formatCpfCnpj($digits),
            'nome'                => $nome,
            'nome_fantasia'       => Security::sanitizeInput($_POST['nome_fantasia'] ?? ''),
            'responsavel_nome'    => Security::sanitizeInput($_POST['responsavel_nome'] ?? ''),
            'inscricao_estadual'  => Security::sanitizeInput($_POST['inscricao_estadual'] ?? ''),
            'ie_isento'           => !empty($_POST['ie_isento']) ? 1 : 0,
            'inscricao_municipal' => Security::sanitizeInput($_POST['inscricao_municipal'] ?? ''),
            'im_isento'           => !empty($_POST['im_isento']) ? 1 : 0,
            'regime_tributario'   => Security::sanitizeInput($_POST['regime_tributario'] ?? ''),
            'email'               => $email !== '' ? $email : ($digits . '@cliente.devsolutio.com.br'),
            'email_financeiro'    => Security::sanitizeInput($_POST['email_financeiro'] ?? ''),
            'telefone'            => Security::sanitizeInput($_POST['telefone'] ?? ''),
            'cep'                 => Security::sanitizeInput($_POST['cep'] ?? ''),
            'logradouro'          => Security::sanitizeInput($_POST['logradouro'] ?? ''),
            'numero'              => Security::sanitizeInput($_POST['numero'] ?? ''),
            'complemento'         => Security::sanitizeInput($_POST['complemento'] ?? ''),
            'bairro'              => Security::sanitizeInput($_POST['bairro'] ?? ''),
            'cidade'              => Security::sanitizeInput($_POST['cidade'] ?? ''),
            'estado'              => strtoupper(Security::sanitizeInput($_POST['estado'] ?? '')),
            'senha_hash'          => Security::hashPassword($senhaInicial),
            'forcar_troca_senha'  => 1,
        ];

        $newId = $userModel->createUser($dados);
        if (!$newId) {
            $respondError('Erro interno ao gravar o cliente no banco de dados.');
        }

        \app\Services\AdminMirrorNotifier::notifyAdmin(
            'Novo Cliente Cadastrado (Painel Admin)',
            [
                'Tipo'         => $dados['tipo_pessoa'],
                'Nome / Razão' => $dados['nome'],
                'CPF / CNPJ'   => $dados['cpf_cnpj'],
                'E-mail'       => $dados['email'],
                'Telefone'     => $dados['telefone'] ?: '-',
                'Cidade / UF'  => trim($dados['cidade'] . '/' . $dados['estado'], '/'),
                'Cadastrado'   => (string)($_SESSION['user_name'] ?? 'Admin'),
            ],
            \Config\Env::appUrl('admin/editarCliente/' . (int)$newId),
            'Abrir Cliente'
        );

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Cliente cadastrado! Senha inicial: CPF/CNPJ (apenas números).',
                'cliente' => [
                    'id'       => (int)$newId,
                    'nome'     => $dados['nome'],
                    'cpf_cnpj' => $dados['cpf_cnpj'],
                    'email'    => $dados['email'],
                    'telefone' => $dados['telefone'],
                ],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $this->flash('success', 'Cliente cadastrado com sucesso! Senha inicial: CPF/CNPJ (apenas números).');
        $this->redirect('/admin/clientes');
    }

    /**
     * Cadastra funcionário/subconta vinculado a um cliente PJ (CNPJ).
     */
    public function salvarSubconta($clienteId) {
        $this->requirePost();
        $userModel = new UserModel();
        $parent = $userModel->getUserById((int)$clienteId);
        if (!$parent || $parent['perfil'] !== 'cliente') {
            $this->flash('error', 'Cliente matriz não encontrado.');
            $this->redirect('/admin/clientes');
            return;
        }

        $nome = Security::sanitizeInput($_POST['sub_nome'] ?? '');
        $cpfRaw = Security::sanitizeInput($_POST['sub_cpf'] ?? '');
        $cpfDigits = \app\Helpers\DocumentValidator::onlyDigits($cpfRaw);
        $email = Security::sanitizeInput($_POST['sub_email'] ?? '');
        $telefone = Security::sanitizeInput($_POST['sub_telefone'] ?? '');
        $senha = trim((string)($_POST['sub_senha'] ?? ''));
        $perms = array_values(array_intersect(
            (array)($_POST['sub_permissoes'] ?? ['abrir_chamados', 'ver_os']),
            ['abrir_chamados', 'ver_os', 'aprovar_orcamentos', 'ver_financeiro', 'gerenciar_patrimonio', 'ver_projetos']
        ));

        if ($nome === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Informe nome e e-mail válidos para o funcionário.');
            $this->redirect('/admin/editarCliente/' . (int)$clienteId);
            return;
        }
        if ($cpfDigits !== '' && !\app\Helpers\DocumentValidator::isValidCpf($cpfDigits)) {
            $this->flash('error', 'O CPF informado para o funcionário é inválido.');
            $this->redirect('/admin/editarCliente/' . (int)$clienteId);
            return;
        }
        if ($userModel->getUserByEmail($email) || ($cpfDigits !== '' && $userModel->getUserByCpfCnpj($cpfDigits))) {
            $this->flash('error', 'Já existe uma conta cadastrada com este e-mail ou CPF.');
            $this->redirect('/admin/editarCliente/' . (int)$clienteId);
            return;
        }

        $plainPass = $senha !== '' ? $senha : ($cpfDigits !== '' ? $cpfDigits : substr(bin2hex(random_bytes(4)), 0, 8));
        $subId = $userModel->createSubaccount((int)$clienteId, [
            'nome'               => $nome,
            'cpf_cnpj'           => $cpfDigits !== '' ? \app\Helpers\DocumentValidator::formatCpfCnpj($cpfDigits) : ('SUB-' . (int)$clienteId . '-' . rand(1000, 9999)),
            'email'              => $email,
            'telefone'           => $telefone,
            'senha_hash'         => Security::hashPassword($plainPass),
            'permissoes'         => $perms,
            'forcar_troca_senha' => 1,
        ]);

        if ($subId) {
            $this->flash('success', 'Subconta de funcionário criada! Login: ' . ($cpfDigits !== '' ? 'CPF ou e-mail' : $email) . ' · Senha inicial: ' . ($senha !== '' ? 'definida no formulário' : $plainPass));
        } else {
            $this->flash('error', 'Erro ao cadastrar subconta.');
        }

        $this->redirect('/admin/editarCliente/' . (int)$clienteId);
    }

    public function toggleSubconta($clienteId, $subId) {
        $this->requirePost();
        (new UserModel())->toggleSubaccountActive((int)$subId, (int)$clienteId);
        $this->flash('success', 'Status da subconta atualizado.');
        $this->redirect('/admin/editarCliente/' . (int)$clienteId);
    }

    public function excluirSubconta($clienteId, $subId) {
        $this->requirePost();
        (new UserModel())->deleteSubaccount((int)$subId, (int)$clienteId);
        $this->flash('success', 'Subconta removida com sucesso.');
        $this->redirect('/admin/editarCliente/' . (int)$clienteId);
    }

    public function excluirUsuario($id) {
        $this->requirePost();

        if ($id == $_SESSION['user_id']) {
            $this->flash('error', 'Você não pode excluir a si mesmo.');
            $this->redirect('/admin/usuarios');
        }

        $userModel = new UserModel();
        $alvo = $userModel->getUserById($id);
        if ($alvo && ($alvo['perfil'] ?? '') === 'superadmin' && !\Config\AuthMiddleware::isSuperAdmin()) {
            $this->flash('error', 'Apenas um Superadministrador pode excluir outra conta Superadministrador.');
            $this->redirect('/admin/usuarios');
        }
        $userModel->deleteUser($id);
        $this->flash('success', 'Usuário excluído com sucesso.');

        $this->redirect('/admin/usuarios');
    }

    // ==========================================
    // MÓDULO 8: RELATÓRIOS E IMPRESSÃO
    // ==========================================

    public function relatorios() {
        $reportModel = new ReportModel();
        
        $this->view('admin/relatorios', [
            'title'           => 'Relatórios e Qualidade (ISO/IEC)',
            'servicos'        => $reportModel->getServicosFinalizados(),
            'clientes'        => $reportModel->getBalancoClientes(),
            'quality_metrics' => \app\Services\QualityMetricsService::coletarIndicadores(),
            'audit_logs'      => \app\Services\AuditLogService::listarRecentes(20),
        ]);
    }

    // ==========================================
    // MÓDULO 7: ORÇAMENTOS E SERVIÇOS AVULSOS
    // ==========================================

    public function orcamentos() {
        $orcamentoModel = new OrcamentoModel();
        $orcamentoModel->checkExpiredBudgets();

        $this->view('admin/orcamentos_list', [
            'title' => 'Gestão de Orçamentos',
            'orcamentos' => $orcamentoModel->getAllBudgets(),
            'csrf_token' => Security::generateCsrfToken(),
            'podeExcluir' => \Config\AuthMiddleware::isAdmin()
        ]);
    }

    public function novoOrcamento() {
        $userModel = new UserModel();
        $chamadoModel = new ChamadoModel();
        $catalogo = [];
        try {
            $catalogo = (new \Modules\Vendas\Repositories\CatalogoRepository())->listAll(null, true);
        } catch (\Throwable $e) {
            error_log('Catalogo indisponivel em novoOrcamento: ' . $e->getMessage());
        }

        $this->view('admin/novo_orcamento', [
            'title' => 'Criar Novo Orçamento',
            'clientes' => $userModel->getAllClients(),
            'chamados_abertos' => $chamadoModel->getAllChamados(),
            'catalogo' => $catalogo,
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    private function parseValidade($value) {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $value : null;
    }

    public function salvarOrcamento() {
        $this->requirePost();

        $valor_pecas = Security::parseMoney($_POST['valor_pecas'] ?? '0');
        $valor_mao_obra = Security::parseMoney($_POST['valor_mao_obra'] ?? '0');

        // Itens detalhados enviados diretamente na criação (do catálogo ou manuais)
        $itemTipos = (array)($_POST['item_tipo'] ?? []);
        $itemDescs = (array)($_POST['item_descricao'] ?? []);
        $itemQtds  = (array)($_POST['item_quantidade'] ?? []);
        $itemVals  = (array)($_POST['item_valor_unitario'] ?? []);
        $itensCriar = [];
        foreach ($itemDescs as $idx => $descRaw) {
            $desc = Security::sanitizeInput((string)$descRaw);
            if ($desc === '') {
                continue;
            }
            $tipo = (string)($itemTipos[$idx] ?? 'servico');
            if (!in_array($tipo, OrcamentoModel::ITEM_TYPES, true)) {
                $tipo = 'servico';
            }
            $qtd = max(1, (int)($itemQtds[$idx] ?? 1));
            $val = max(0.0, (float)Security::parseMoney($itemVals[$idx] ?? '0'));
            $itensCriar[] = [
                'tipo' => $tipo,
                'descricao' => $desc,
                'quantidade' => $qtd,
                'valor_unitario' => $val,
            ];
        }

        if (!empty($itensCriar)) {
            $valor_pecas = 0.0;
            $valor_mao_obra = 0.0;
            $valor_total_calc = 0.0;
            foreach ($itensCriar as $ic) {
                $sub = round($ic['quantidade'] * $ic['valor_unitario'], 2);
                if ($ic['tipo'] === 'peca') {
                    $valor_pecas += $sub;
                } elseif ($ic['tipo'] === 'mao_obra') {
                    $valor_mao_obra += $sub;
                }
                $valor_total_calc += $sub;
            }
        } else {
            $valor_total_calc = $valor_pecas + $valor_mao_obra;
        }

        $dados = [
            'cliente_id'        => (int)($_POST['cliente_id'] ?? 0),
            'ticket_id'         => !empty($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : null,
            'titulo'            => Security::sanitizeInput($_POST['titulo'] ?? ''),
            'descricao'         => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'requisitos_escopo' => Security::sanitizeInput($_POST['requisitos_escopo'] ?? ''),
            'criterios_aceite'  => Security::sanitizeInput($_POST['criterios_aceite'] ?? ''),
            'valor_pecas'       => $valor_pecas,
            'valor_mao_obra'    => $valor_mao_obra,
            'valor_total'       => $valor_total_calc,
            'data_validade'     => $this->parseValidade($_POST['data_validade'] ?? '')
        ];

        if ($dados['cliente_id'] <= 0 || $dados['titulo'] === '' || $dados['descricao'] === '') {
            $this->flash('error', 'Preencha cliente, título e descrição para gerar o orçamento.');
            $this->redirect('/admin/novoOrcamento');
        }

        if ($dados['valor_pecas'] < 0 || $dados['valor_mao_obra'] < 0) {
            $this->flash('error', 'Os valores do orçamento não podem ser negativos.');
            $this->redirect('/admin/novoOrcamento');
        }

        if ($dados['data_validade'] !== null && $dados['data_validade'] < date('Y-m-d')) {
            $this->flash('error', 'A data de validade não pode estar no passado.');
            $this->redirect('/admin/novoOrcamento');
        }

        $userModel = new UserModel();
        $cliente = $userModel->getUserById($dados['cliente_id']);
        if (!$cliente || $cliente['perfil'] !== 'cliente') {
            $this->flash('error', 'Cliente inválido.');
            $this->redirect('/admin/novoOrcamento');
        }

        try {
            $orcamentoModel = new OrcamentoModel();
            $id = $orcamentoModel->createBudget($dados);
            if ($id) {
                \app\Services\AuditLogService::registrar('orcamentos', 'criar_orcamento', 'budgets', (int)$id, 'Orçamento #' . (int)$id . ' criado: ' . $dados['titulo'], ['valor_total' => $dados['valor_total'], 'cliente_id' => $dados['cliente_id']]);
            }
            if ($id && !empty($itensCriar)) {
                foreach ($itensCriar as $ic) {
                    $orcamentoModel->addBudgetItem(
                        (int)$id,
                        $ic['tipo'],
                        $ic['descricao'],
                        $ic['quantidade'],
                        $ic['valor_unitario']
                    );
                }
            }
        } catch (\Throwable $e) {
            error_log('Erro ao criar orçamento: ' . $e->getMessage());
            $id = false;
        }

        if ($id) {
            $budgetNovo = $orcamentoModel->getBudgetById($id);
            $linkOrc = $budgetNovo ? \Config\Env::appUrl('auth/autorizarOrcamento/' . rawurlencode((string)$budgetNovo['token_autorizacao'])) : '';
            $valorFinal = (float)($budgetNovo['valor_total'] ?? $dados['valor_total']);
            $valorFmt = 'R$ ' . number_format($valorFinal, 2, ',', '.');
            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Novo Orçamento Criado #' . $id . ' — ' . ($cliente['nome'] ?? ''),
                [
                    'Orçamento' => '#' . $id . ' — ' . $dados['titulo'],
                    'Cliente'   => $cliente['nome'] ?? '-',
                    'Valor'     => $valorFmt,
                    'Validade'  => $dados['data_validade'] ?: '-',
                ],
                \Config\Env::appUrl('admin/editarOrcamento/' . $id),
                'Abrir Orçamento'
            );
            if ($linkOrc !== '') {
                \app\Services\AdminMirrorNotifier::notifyClient(
                    (string)($cliente['nome'] ?? 'Cliente'),
                    (string)($cliente['email'] ?? ''),
                    (string)($cliente['telefone'] ?? ''),
                    'Orçamento #' . $id . ' — ' . $dados['titulo'] . ' | DevSolutio',
                    '<p>Seu orçamento <strong>#' . $id . ' (' . Security::esc($dados['titulo']) . ')</strong> no valor de <strong>' . $valorFmt . '</strong> está pronto para revisão e aprovação.</p>'
                        . '<p><a href="' . Security::esc($linkOrc) . '" style="display:inline-block;padding:10px 18px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Visualizar e Aprovar Orçamento</a></p>',
                    "Olá " . ($cliente['nome'] ?? '') . "! Seu orçamento #" . $id . " (*" . $dados['titulo'] . "* - " . $valorFmt . ") está pronto na DevSolutio. Revise e aprove online: " . $linkOrc
                );
            }
            $this->flash('success', 'Orçamento #' . $id . ' criado com sucesso.');
            $this->redirect('/admin/editarOrcamento/' . $id);
        }

        $this->flash('error', 'Não foi possível criar o orçamento. Tente novamente.');
        $this->redirect('/admin/novoOrcamento');
    }

    public function editarOrcamento($id) {
        $orcamentoModel = new OrcamentoModel();
        $chamadoModel = new ChamadoModel();
        
        $orcamento = $orcamentoModel->getBudgetById($id);
        
        if (!$orcamento) {
            $this->flash('error', 'Orçamento não encontrado.');
            $this->redirect('/admin/orcamentos');
            return;
        }

        $catalogo = [];
        try {
            $catalogo = (new \Modules\Vendas\Repositories\CatalogoRepository())->listAll(null, true);
        } catch (\Throwable $e) {
            error_log('Catalogo indisponivel em editarOrcamento: ' . $e->getMessage());
        }

        $this->view('admin/editar_orcamento', [
            'title' => 'Orçamento #' . (int)$id,
            'orcamento' => $orcamento,
            'itens' => $orcamentoModel->getBudgetItems($id),
            'editavel' => $orcamentoModel->isEditable($orcamento),
            'chamados_abertos' => $chamadoModel->getAllChamados(),
            'catalogo' => $catalogo,
            'csrf_token' => Security::generateCsrfToken(),
            'podeExcluir' => \Config\AuthMiddleware::isAdmin()
        ]);
    }

    public function salvarEdicaoOrcamento($id) {
        $this->requirePost();

        $orcamentoModel = new OrcamentoModel();
        $orcamento = $orcamentoModel->getBudgetById($id);

        if (!$orcamento) {
            $this->flash('error', 'Orçamento não encontrado.');
            $this->redirect('/admin/orcamentos');
        }

        if (!$orcamentoModel->isEditable($orcamento)) {
            $this->flash('warning', 'Este orçamento já foi ' . $orcamento['status'] . ' e não pode mais ser alterado.');
            $this->redirect('/admin/editarOrcamento/' . (int)$id);
        }

        $dados = [
            'titulo'            => Security::sanitizeInput($_POST['titulo'] ?? ''),
            'descricao'         => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'requisitos_escopo' => Security::sanitizeInput($_POST['requisitos_escopo'] ?? ''),
            'criterios_aceite'  => Security::sanitizeInput($_POST['criterios_aceite'] ?? ''),
            'ticket_id'         => !empty($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : null,
            'data_validade'     => $this->parseValidade($_POST['data_validade'] ?? '')
        ];

        if ($dados['titulo'] === '' || $dados['descricao'] === '') {
            $this->flash('error', 'Título e descrição são obrigatórios.');
            $this->redirect('/admin/editarOrcamento/' . (int)$id);
        }

        if ($dados['data_validade'] !== null && $dados['data_validade'] < date('Y-m-d')) {
            $this->flash('error', 'A data de validade não pode estar no passado.');
            $this->redirect('/admin/editarOrcamento/' . (int)$id);
        }

        // Com itens detalhados, os totais são sempre derivados dos itens.
        if (count($orcamentoModel->getBudgetItems($id)) === 0) {
            $valor_pecas = Security::parseMoney($_POST['valor_pecas'] ?? '0');
            $valor_mao_obra = Security::parseMoney($_POST['valor_mao_obra'] ?? '0');

            if ($valor_pecas < 0 || $valor_mao_obra < 0) {
                $this->flash('error', 'Os valores do orçamento não podem ser negativos.');
                $this->redirect('/admin/editarOrcamento/' . (int)$id);
            }

            $dados['valor_pecas'] = $valor_pecas;
            $dados['valor_mao_obra'] = $valor_mao_obra;
            $dados['valor_total'] = $valor_pecas + $valor_mao_obra;
        }

        try {
            $orcamentoModel->updateBudget($id, $dados);
            \app\Services\AuditLogService::registrar('orcamentos', 'atualizar_orcamento', 'budgets', (int)$id, 'Orçamento #' . (int)$id . ' atualizado: ' . $dados['titulo']);
            $this->flash('success', 'Orçamento atualizado com sucesso.');
        } catch (\Throwable $e) {
            error_log('Erro ao atualizar orçamento #' . (int)$id . ': ' . $e->getMessage());
            $this->flash('error', 'Não foi possível salvar as alterações.');
        }

        $this->redirect('/admin/editarOrcamento/' . (int)$id);
    }

    public function imprimirOrcamento($id) {
        return $this->imprimirOrcamentoNovo($id);
    }

    public function enviarEmailOrcamento($id) {
        $this->requirePost();

        $orcamentoModel = new OrcamentoModel();
        $orcamento = $orcamentoModel->getBudgetById($id);

        if (!$orcamento) {
            $this->flash('error', 'Orçamento não encontrado.');
            $this->redirect('/admin/orcamentos');
        }

        if (empty($orcamento['cliente_email'])) {
            $this->flash('error', 'O cliente não possui e-mail cadastrado.');
            $this->redirect('/admin/editarOrcamento/' . (int)$id);
        }

        $link = \Config\Env::appUrl('auth/autorizarOrcamento/' . rawurlencode($orcamento['token_autorizacao']));
        $mensagem = "<p>Uma nova proposta comercial / orçamento foi registrada para você.</p>";
        $mensagem .= "<p>Você pode visualizar o Escopo, Valores e <strong>Aprovar ou Rejeitar</strong> o orçamento acessando o link abaixo:</p>";
        $mensagem .= "<p><a href='" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . "' style='display:inline-block; padding:10px 20px; background-color:#1e3a8a; color:#fff; text-decoration:none; border-radius:5px;'>Visualizar e Responder Orçamento</a></p>";

        $enviado = \app\Helpers\MailHelper::enviarEmail($orcamento['cliente_email'], $orcamento['cliente_nome'], "Proposta Comercial / Orçamento #" . (int)$id, $mensagem);
        $this->flash($enviado ? 'success' : 'error', $enviado ? 'E-mail enviado ao cliente.' : 'Não foi possível enviar o e-mail.');

        $this->redirect('/admin/editarOrcamento/' . (int)$id);
    }

    public function excluirOrcamento($id) {
        $this->requirePost();

        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Apenas administradores podem excluir orçamentos.');
            $this->redirect('/admin/orcamentos');
        }

        $orcamentoModel = new OrcamentoModel();
        $orcamento = $orcamentoModel->getBudgetById($id);

        if (!$orcamento) {
            $this->flash('error', 'Orçamento não encontrado.');
        } elseif ($orcamento['status'] === 'aprovado') {
            $this->flash('error', 'Orçamentos aprovados não podem ser excluídos.');
        } elseif ($orcamentoModel->deleteBudget($id)) {
            $this->flash('success', 'Orçamento excluído com sucesso.');
        } else {
            $this->flash('error', 'Não foi possível excluir o orçamento.');
        }

        $this->redirect('/admin/orcamentos');
    }

    // ==========================================
    // DECISÃO DE ORÇAMENTO (APROVAR / REJEITAR)
    // ==========================================

    public function aprovarOrcamento($id) {
        $this->decidirOrcamento($id, OrcamentoModel::DECISION_APPROVE);
    }

    public function rejeitarOrcamento($id) {
        $this->decidirOrcamento($id, OrcamentoModel::DECISION_REJECT);
    }

    private function decidirOrcamento($id, $decision) {
        $this->requirePost();

        $motivo = $decision === OrcamentoModel::DECISION_REJECT
            ? Security::sanitizeInput($_POST['motivo'] ?? '')
            : null;

        $orcamentoModel = new OrcamentoModel();
        $resultado = $orcamentoModel->decide($id, $decision, $_SESSION['user_id'], $motivo);

        if ($this->isAjax()) {
            $this->respondBudgetDecision($resultado);
        }

        $this->flashBudgetDecision($resultado);
        $this->redirect('/admin/orcamentos');
    }

    public function reativarOrcamento($id) {
        $this->requirePost();

        $orcamentoModel = new OrcamentoModel();
        if ($orcamentoModel->reactivateBudget($id)) {
            $this->flash('success', 'Orçamento reativado por mais 30 dias.');
        } else {
            $this->flash('warning', 'Apenas orçamentos expirados podem ser reativados.');
        }

        $this->redirect('/admin/editarOrcamento/' . (int)$id);
    }

    public function servicoAvulso() {
        $userModel = new UserModel();
        $this->view('admin/servico_avulso', [
            'title' => 'Abertura de Serviço Avulso',
            'clientes' => $userModel->getAllClients(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarServicoAvulso() {
        $this->requirePost();

        $dados = [
            'cliente_id' => $_POST['cliente_id'] ?? null,
            'tipo_servico' => 'Servico Avulso',
            'descricao' => Security::sanitizeInput($_POST['descricao'] ?? '')
        ];

        if ($dados['cliente_id'] && $dados['descricao']) {
            $chamadoModel = new ChamadoModel();
            $chamadoModel->createTicket($dados);
        }

        $this->redirect('/admin/chamados');
    }

    // ==========================================
    // MÓDULO 6: GESTÃO DE USUÁRIOS E PERMISSÕES
    // ==========================================

    public function usuarios() {
        $userModel = new UserModel();
        $this->view('admin/usuarios_list', [
            'title' => 'Gestão de Usuários',
            'usuarios' => $userModel->getAllUsers(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function novoUsuario() {
        $this->view('admin/novo_usuario', [
            'title' => 'Criar Novo Usuário',
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarUsuario() {
        $this->requirePost();

        $dados = [
            'nome' => Security::sanitizeInput($_POST['nome'] ?? ''),
            'cpf_cnpj' => Security::sanitizeInput($_POST['cpf_cnpj'] ?? ''),
            'email' => Security::sanitizeInput($_POST['email'] ?? ''),
            'telefone' => Security::sanitizeInput($_POST['telefone'] ?? ''),
            'perfil' => $_POST['perfil'] ?? 'tecnico'
        ];

        if (!in_array($dados['perfil'], self::PERFIS_FUNCIONARIO, true)) {
            $this->flash('error', 'Perfil inválido.');
            $this->redirect('/admin/novoUsuario');
        }

        if ($dados['perfil'] === 'superadmin' && !\Config\AuthMiddleware::isSuperAdmin()) {
            $this->flash('error', 'Apenas um Superadministrador pode criar usuários com perfil Superadministrador.');
            $this->redirect('/admin/novoUsuario');
        }

        $senha = $_POST['senha'] ?? '';
        if (strlen($senha) < 8) {
            $this->flash('error', 'A senha deve ter pelo menos 8 caracteres.');
            $this->redirect('/admin/novoUsuario');
        }
        $dados['senha_hash'] = Security::hashPassword($senha);

        $dados['permissoes'] = $this->sanitizePermissoes($_POST['permissoes'] ?? []);

        $userModel = new UserModel();
        
        // Verifica se o CPF já existe ANTES de tentar cadastrar
        if ($userModel->getUserByCpfCnpj($dados['cpf_cnpj'])) {
            $this->flash('error', 'Este CPF ou CNPJ já está cadastrado para outro usuário.');
            $this->redirect('/admin/novoUsuario');
        }

        // Verifica se o E-mail já existe ANTES de tentar cadastrar
        if (!empty($dados['email']) && $userModel->getUserByEmail($dados['email'])) {
            $this->flash('error', 'Este e-mail já está cadastrado no sistema.');
            $this->redirect('/admin/novoUsuario');
        }
        
        if (!$userModel->createUserByAdmin($dados)) {
            $this->flash('error', 'Não foi possível salvar o usuário. Verifique os dados e tente novamente.');
            $this->redirect('/admin/novoUsuario');
        }

        $this->flash('success', 'Usuário criado com sucesso.');
        $this->redirect('/admin/usuarios');
    }

    public function editarUsuario($id) {
        $userModel = new UserModel();
        $usuario = $userModel->getUserById($id);

        // Se o usuário não existir ou for cliente (cliente tem edição própria)
        if (!$usuario || $usuario['perfil'] === 'cliente') {
            $this->redirect('/admin/usuarios');
            return;
        }

        if ($usuario['perfil'] === 'superadmin' && !\Config\AuthMiddleware::isSuperAdmin()) {
            $this->flash('error', 'Apenas um Superadministrador pode editar contas Superadministrador.');
            $this->redirect('/admin/usuarios');
            return;
        }

        $this->view('admin/editar_usuario', [
            'title' => 'Editar Funcionário',
            'usuario' => $usuario,
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoUsuario($id) {
        $this->requirePost();

        $dados = [
            'nome' => Security::sanitizeInput($_POST['nome'] ?? ''),
            'email' => Security::sanitizeInput($_POST['email'] ?? ''),
            'telefone' => Security::sanitizeInput($_POST['telefone'] ?? ''),
            'cep' => Security::sanitizeInput($_POST['cep'] ?? ''),
            'logradouro' => Security::sanitizeInput($_POST['logradouro'] ?? ''),
            'numero' => Security::sanitizeInput($_POST['numero'] ?? ''),
            'complemento' => Security::sanitizeInput($_POST['complemento'] ?? ''),
            'bairro' => Security::sanitizeInput($_POST['bairro'] ?? ''),
            'cidade' => Security::sanitizeInput($_POST['cidade'] ?? ''),
            'estado' => Security::sanitizeInput($_POST['estado'] ?? ''),
            'perfil' => $_POST['perfil'] ?? 'tecnico'
        ];

        if (!in_array($dados['perfil'], self::PERFIS_FUNCIONARIO, true)) {
            $this->flash('error', 'Perfil inválido.');
            $this->redirect('/admin/editarUsuario/' . (int)$id);
        }

        $userModel = new UserModel();
        $usuarioAtual = $userModel->getUserById($id);

        if (!$usuarioAtual) {
            $this->redirect('/admin/usuarios');
        }

        if (($usuarioAtual['perfil'] === 'superadmin' || $dados['perfil'] === 'superadmin') && !\Config\AuthMiddleware::isSuperAdmin()) {
            $this->flash('error', 'Apenas um Superadministrador pode gerenciar o perfil Superadministrador.');
            $this->redirect('/admin/usuarios');
        }

        // Evita que o administrador/superadmin logado se rebaixe e perca o acesso.
        if ((int)$id === (int)$_SESSION['user_id'] && $dados['perfil'] !== $_SESSION['user_type'] && in_array($_SESSION['user_type'], ['admin', 'superadmin'], true)) {
            $this->flash('error', 'Você não pode remover seu próprio nível de acesso administrativo.');
            $this->redirect('/admin/editarUsuario/' . (int)$id);
        }

        // Se preencheu a senha, gera o hash novo. Se não preencheu, ignora e mantém a atual.
        if (!empty($_POST['senha'])) {
            if (strlen($_POST['senha']) < 8) {
                $this->flash('error', 'A senha deve ter pelo menos 8 caracteres.');
                $this->redirect('/admin/editarUsuario/' . (int)$id);
            }
            $dados['senha_hash'] = Security::hashPassword($_POST['senha']);
        } else {
            $dados['senha_hash'] = null;
        }

        $dados['permissoes'] = $this->sanitizePermissoes($_POST['permissoes'] ?? []);

        // Verifica duplicidade de E-mail se estiver mudando o e-mail
        if (!empty($dados['email']) && $dados['email'] !== $usuarioAtual['email']) {
            if ($userModel->getUserByEmail($dados['email'])) {
                $this->flash('error', 'Este e-mail já está cadastrado no sistema.');
                $this->redirect('/admin/editarUsuario/' . (int)$id);
            }
        }

        $userModel->updateUsuario($id, $dados);
        $this->flash('success', 'Usuário atualizado com sucesso.');

        $this->redirect('/admin/usuarios');
    }

    public function index() {
        $chamadoModel = new ChamadoModel();
        $totalChamados = $chamadoModel->countAll();

        $this->view('dashboard/admin', [
            'title' => 'Visão Geral - Admin',
            'totalChamados' => $totalChamados
        ]);
    }

    // ==========================================
    // MÓDULO FINANCEIRO (CONTRATOS E NOTAS)
    // ==========================================

    public function financeiro() {
        $financeiroModel = new FinanceiroModel();
        $recService = new \app\Services\ReceivablesService();
        $recData = $recService->listarRecebiveis(['status' => 'pendente']);
        
        $this->view('admin/financeiro_list', [
            'title' => 'Gestão de Contratos e Notas',
            'contratos' => $financeiroModel->getAllContratos(),
            'notas' => $financeiroModel->getAllNotas(),
            'recebiveisResumo' => $recData['resumo'] ?? [],
        ]);
    }

    public function novoContrato() {
        $userModel = new UserModel();
        $clientes = $userModel->getAllClients();

        $this->view('admin/novo_contrato', [
            'title' => 'Criar Novo Contrato',
            'clientes' => $clientes,
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarContrato() {
        $this->requirePost();

        $dados = [
            'cliente_id'           => (int)($_POST['cliente_id'] ?? 0),
            'objeto_contrato'      => Security::sanitizeInput($_POST['objeto_contrato'] ?? ''),
            'valor_mensal'         => Security::parseMoney($_POST['valor_mensal'] ?? '0'),
            'dia_vencimento'       => max(1, min(28, (int)($_POST['dia_vencimento'] ?? 10))),
            'auto_cobrar'          => !empty($_POST['auto_cobrar']) ? 1 : 0,
            'data_inicio'          => $_POST['data_inicio'] ?? '',
            'data_validade'        => $_POST['data_validade'] ?? '',
            'prazo_renovacao_anos' => max(1, (int)($_POST['prazo_renovacao_anos'] ?? 1)),
            'conteudo_sla'         => Security::sanitizeInput($_POST['conteudo_sla'] ?? ''),
        ];

        if (!empty($dados['cliente_id']) && $dados['valor_mensal'] > 0) {
            $financeiroModel = new FinanceiroModel();
            $contratoId = $financeiroModel->createContrato($dados);
            if ($contratoId) {
                $cliente = (new UserModel())->getUserById($dados['cliente_id']);
                $linkPortal = \Config\Env::appUrl('client/contratos');
                $valorFmt = 'R$ ' . number_format((float)$dados['valor_mensal'], 2, ',', '.');
                \app\Services\AdminMirrorNotifier::notifyAdmin(
                    'Novo Contrato Criado #' . $contratoId . ' — ' . ($cliente['nome'] ?? ''),
                    [
                        'Contrato'       => '#' . $contratoId,
                        'Cliente'        => $cliente['nome'] ?? '-',
                        'Objeto'         => $dados['objeto_contrato'] ?: '-',
                        'Valor Mensal'   => $valorFmt,
                        'Vencimento'     => 'Dia ' . $dados['dia_vencimento'],
                        'Cobrança Auto'  => $dados['auto_cobrar'] ? 'Ativa' : 'Desativada',
                    ],
                    \Config\Env::appUrl('admin/editarContrato/' . $contratoId),
                    'Abrir Contrato'
                );
                if ($cliente) {
                    \app\Services\AdminMirrorNotifier::notifyClient(
                        (string)($cliente['nome'] ?? 'Cliente'),
                        (string)($cliente['email'] ?? ''),
                        (string)($cliente['telefone'] ?? ''),
                        'Contrato #' . $contratoId . ' Disponível no Portal — DevSolutio',
                        '<p>Seu contrato <strong>#' . $contratoId . '</strong> (' . Security::esc($dados['objeto_contrato'] ?: 'Prestação de Serviços') . ') foi registrado com mensalidade de <strong>' . $valorFmt . '</strong> (vencimento todo dia ' . $dados['dia_vencimento'] . ').</p>'
                            . '<p><a href="' . Security::esc($linkPortal) . '" style="display:inline-block;padding:10px 18px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Acessar Contrato no Portal</a></p>',
                        "Olá " . ($cliente['nome'] ?? '') . "! Seu contrato #" . $contratoId . " na DevSolutio (" . $valorFmt . "/mês, vencimento dia " . $dados['dia_vencimento'] . ") já está disponível no portal: " . $linkPortal
                    );
                }
                $this->flash('success', 'Contrato #' . $contratoId . ' criado e notificado com sucesso!');
            }
        }

        $this->redirect('/admin/financeiro');
    }

    public function editarContrato($id) {
        $financeiroModel = new FinanceiroModel();
        $contrato = $financeiroModel->getContratoById($id);

        if (!$contrato) {
            $this->redirect('/admin/financeiro');
            return;
        }

        $this->view('admin/editar_contrato', [
            'title' => 'Editar Contrato #' . $id,
            'contrato' => $contrato,
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoContrato($id) {
        $this->requirePost();

        $dados = [
            'objeto_contrato'      => Security::sanitizeInput($_POST['objeto_contrato'] ?? ''),
            'valor_mensal'         => Security::parseMoney($_POST['valor_mensal'] ?? '0'),
            'dia_vencimento'       => max(1, min(28, (int)($_POST['dia_vencimento'] ?? 10))),
            'auto_cobrar'          => !empty($_POST['auto_cobrar']) ? 1 : 0,
            'data_inicio'          => $_POST['data_inicio'] ?? '',
            'data_validade'        => $_POST['data_validade'] ?? '',
            'prazo_renovacao_anos' => max(1, (int)($_POST['prazo_renovacao_anos'] ?? 1)),
            'conteudo_sla'         => Security::sanitizeInput($_POST['conteudo_sla'] ?? ''),
            'status'               => $_POST['status'] ?? 'ativo',
        ];

        $financeiroModel = new FinanceiroModel();
        $financeiroModel->updateContrato($id, $dados);
        $this->flash('success', 'Contrato #' . (int)$id . ' atualizado com sucesso.');

        $this->redirect('/admin/financeiro');
    }

    public function novaNota() {
        $userModel = new UserModel();
        $financeiroModel = new FinanceiroModel();

        $this->view('admin/nova_nota', [
            'title' => 'Emitir/Anexar Nota Fiscal',
            'clientes' => $userModel->getAllClients(),
            'contratos' => $financeiroModel->getAllContratos(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarNota() {
        $this->requirePost();

        $dados = [
            'cliente_id'   => (int)($_POST['cliente_id'] ?? 0),
            'contrato_id'  => !empty($_POST['contrato_id']) ? (int)$_POST['contrato_id'] : null,
            'tipo_nf'      => Security::sanitizeInput($_POST['tipo_nf'] ?? 'NFS-e'),
            'numero_nf'    => Security::sanitizeInput($_POST['numero_nf'] ?? ''),
            'chave_acesso' => Security::sanitizeInput($_POST['chave_acesso'] ?? ''),
            'observacoes'  => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            'valor'        => Security::parseMoney($_POST['valor'] ?? '0'),
            'data_emissao' => $_POST['data_emissao'] ?? date('Y-m-d'),
            'arquivo_xml_url' => null,
        ];

        if (empty($dados['cliente_id']) || empty($dados['numero_nf']) || empty($_FILES['arquivo_nf']['name'])) {
            $this->flash('error', 'Preencha cliente, número da NF e selecione o arquivo PDF.');
            $this->redirect('/admin/novaNota');
            return;
        }

        $upload = UploadHelper::processInvoiceUpload($_FILES['arquivo_nf']);
        if (!isset($upload['success'])) {
            $this->flash('error', $upload['error'] ?? 'Falha no upload do arquivo principal da NF.');
            $this->redirect('/admin/novaNota');
            return;
        }
        $dados['arquivo_url'] = $upload['success'];

        if (!empty($_FILES['arquivo_xml']['name'])) {
            $uploadXml = UploadHelper::processInvoiceUpload($_FILES['arquivo_xml']);
            if (isset($uploadXml['success'])) {
                $dados['arquivo_xml_url'] = $uploadXml['success'];
            }
        }

        $financeiroModel = new FinanceiroModel();
        $nfId = $financeiroModel->createNotaFiscal($dados);
        if ($nfId) {
            $cliente = (new UserModel())->getUserById($dados['cliente_id']);
            $linkNotas = \Config\Env::appUrl('client/notas');
            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Nota Fiscal #' . $dados['numero_nf'] . ' Disponibilizada — ' . ($cliente['nome'] ?? ''),
                [
                    'Tipo / Número' => $dados['tipo_nf'] . ' #' . $dados['numero_nf'],
                    'Cliente'       => $cliente['nome'] ?? '-',
                    'Valor'         => 'R$ ' . number_format((float)$dados['valor'], 2, ',', '.'),
                    'Emissão'       => $dados['data_emissao'],
                    'XML Anexado'   => !empty($dados['arquivo_xml_url']) ? 'Sim' : 'Não',
                ],
                \Config\Env::appUrl('admin/financeiro'),
                'Ver Notas Fiscais'
            );
            if ($cliente) {
                \app\Services\AdminMirrorNotifier::notifyClient(
                    (string)($cliente['nome'] ?? 'Cliente'),
                    (string)($cliente['email'] ?? ''),
                    (string)($cliente['telefone'] ?? ''),
                    'Sua Nota Fiscal #' . $dados['numero_nf'] . ' está disponível — DevSolutio',
                    '<p>A sua <strong>' . Security::esc($dados['tipo_nf']) . ' #' . Security::esc($dados['numero_nf']) . '</strong> no valor de <strong>R$ ' . number_format((float)$dados['valor'], 2, ',', '.') . '</strong> já está disponível para download no Portal do Cliente.</p>'
                        . '<p><a href="' . Security::esc($linkNotas) . '" style="display:inline-block;padding:10px 18px;background:#059669;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Baixar Nota Fiscal (PDF/XML)</a></p>',
                    "Olá " . ($cliente['nome'] ?? '') . "! Sua " . $dados['tipo_nf'] . " #" . $dados['numero_nf'] . " (R$ " . number_format((float)$dados['valor'], 2, ',', '.') . ") já está disponível para download na DevSolutio: " . $linkNotas
                );
            }
            $this->flash('success', 'Nota Fiscal #' . $dados['numero_nf'] . ' anexada e notificada com sucesso!');
        }
        $this->redirect('/admin/financeiro');
    }

    public function editarNota($id) {
        $financeiroModel = new FinanceiroModel();
        $nota = $financeiroModel->getNotaById($id);

        if (!$nota) {
            $this->redirect('/admin/financeiro');
            return;
        }

        $this->view('admin/editar_nota', [
            'title' => 'Editar Nota Fiscal #' . $nota['numero_nf'],
            'nota' => $nota,
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoNota($id) {
        $this->requirePost();

        $dados = [
            'tipo_nf'      => Security::sanitizeInput($_POST['tipo_nf'] ?? 'NFS-e'),
            'numero_nf'    => Security::sanitizeInput($_POST['numero_nf'] ?? ''),
            'chave_acesso' => Security::sanitizeInput($_POST['chave_acesso'] ?? ''),
            'observacoes'  => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            'valor'        => Security::parseMoney($_POST['valor'] ?? '0'),
            'data_emissao' => $_POST['data_emissao'] ?? '',
        ];

        if (!empty($_FILES['arquivo_nf']['name'])) {
            $upload = UploadHelper::processInvoiceUpload($_FILES['arquivo_nf']);
            if (isset($upload['success'])) {
                $dados['arquivo_url'] = $upload['success'];
            }
        }
        if (!empty($_FILES['arquivo_xml']['name'])) {
            $uploadXml = UploadHelper::processInvoiceUpload($_FILES['arquivo_xml']);
            if (isset($uploadXml['success'])) {
                $dados['arquivo_xml_url'] = $uploadXml['success'];
            }
        }

        $financeiroModel = new FinanceiroModel();
        $financeiroModel->updateNotaFiscal($id, $dados);
        $this->flash('success', 'Nota Fiscal atualizada com sucesso.');

        $this->redirect('/admin/financeiro');
    }

    // ==========================================
    // MÓDULO FINANCEIRO CONTÁBIL
    // ==========================================

    public function contabil() {
        $contabilModel = new ContabilModel();
        $userModel = new UserModel();
        $recService = new \app\Services\ReceivablesService();
        $lateFeeService = new \app\Services\LateFeeService();

        // Garante automaticamente mensalidades de contratos que vencem nos próximos 10 dias (+ lembrete)
        $recService->garantirMensalidadesProximas(false);

        $filtros = [
            'status'     => isset($_GET['status']) ? Security::sanitizeInput($_GET['status']) : 'pendente',
            'origem'     => isset($_GET['origem']) ? Security::sanitizeInput($_GET['origem']) : '',
            'cliente_id' => !empty($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null,
            'busca'      => isset($_GET['busca']) ? trim((string)$_GET['busca']) : '',
        ];
        $recebiveisData = $recService->listarRecebiveis($filtros);

        $this->view('admin/contabil_list', [
            'title'            => 'Gestão Financeira — Valores a Receber, Juros e Balanço',
            'balanco'          => $contabilModel->getBalançoGeral(),
            'lancamentos'      => $contabilModel->getAllLancamentos(),
            'recebiveis'       => $recebiveisData['itens'],
            'recebiveisResumo' => $recebiveisData['resumo'],
            'filtros'          => $filtros,
            'clientes'         => $userModel->getAllClients(),
            'plataformasBaixa' => \app\Services\ReceivablesService::PLATAFORMAS_BAIXA,
            'lateFeeConfig'    => $lateFeeService->getConfig(),
            'isAdmin'          => \Config\AuthMiddleware::isAdmin(),
            'csrf_token'       => Security::generateCsrfToken()
        ]);
    }

    /**
     * Salva regras de antecedência de mensalidades (10 dias) e juros/multa legais por atraso — EXCLUSIVO ADMIN.
     */
    public function salvarConfigFinanceira() {
        $this->requirePost();
        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Apenas administradores podem alterar as regras de juros e cobrança.');
            $this->redirect('/admin/contabil');
            return;
        }

        try {
            $lateFeeService = new \app\Services\LateFeeService();
            $saved = $lateFeeService->saveConfig($_POST, (int)($_SESSION['user_id'] ?? 0));
            $this->flash('success', sprintf(
                'Regras financeiras salvas: mensalidades com %d dia(s) de antecedência, multa de %s%% e juros de %s%%/mês (%s%%/dia).',
                (int)$saved['dias_antecedencia_contrato'],
                number_format((float)$saved['multa_atraso_percentual'], 2, ',', '.'),
                number_format((float)$saved['juros_mora_mensal_percentual'], 2, ',', '.'),
                number_format((float)$saved['juros_mora_diario_percentual'], 4, ',', '.')
            ));
        } catch (\Throwable $e) {
            error_log('[AdminController::salvarConfigFinanceira] ' . $e->getMessage());
            $this->flash('error', 'Erro ao salvar regras financeiras: ' . $e->getMessage());
        }

        $this->redirect('/admin/contabil');
    }

    /**
     * Gera imediatamente as mensalidades de contratos dentro da janela de antecedência (padrão 10 dias) e envia lembretes.
     */
    public function gerarMensalidadesContratos() {
        $this->requirePost();
        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Apenas administradores podem executar esta rotina.');
            $this->redirect('/admin/contabil');
            return;
        }

        try {
            $recService = new \app\Services\ReceivablesService();
            $res = $recService->garantirMensalidadesProximas(true);
            $criadas = (int)($res['created_charges'] ?? 0);
            $enviadas = (int)($res['sent'] ?? 0);
            $this->flash('success', "Rotina de mensalidades executada: {$criadas} cobrança(s) gerada(s) e {$enviadas} lembrete(s) enviado(s) ao cliente.");
        } catch (\Throwable $e) {
            error_log('[AdminController::gerarMensalidadesContratos] ' . $e->getMessage());
            $this->flash('error', 'Erro ao gerar mensalidades: ' . $e->getMessage());
        }

        $this->redirect('/admin/contabil');
    }

    /**
     * Retira ou restaura juros/multa de um recebível em atraso para negociação — EXCLUSIVO ADMINISTRADOR.
     */
    public function alternarIsencaoJuros() {
        $this->requirePost();
        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Somente administradores podem retirar ou restaurar juros em negociação.');
            $this->redirect('/admin/contabil');
            return;
        }

        $entidade = trim((string)($_POST['entidade'] ?? ''));
        $entidadeId = (int)($_POST['entidade_id'] ?? 0);
        $acao = trim((string)($_POST['acao'] ?? 'retirar'));
        $isentar = $acao !== 'restaurar';
        $motivo = Security::sanitizeInput($_POST['motivo'] ?? '');
        $competencia = trim((string)($_POST['competencia'] ?? date('Y-m')));

        try {
            $recService = new \app\Services\ReceivablesService();
            $res = $recService->alternarIsencaoJuros(
                $entidade,
                $entidadeId,
                $isentar,
                (int)($_SESSION['user_id'] ?? 0),
                $motivo,
                $competencia
            );
            $this->flash('success', $res['mensagem'] ?? 'Juros atualizados com sucesso.');
        } catch (\Throwable $e) {
            error_log('[AdminController::alternarIsencaoJuros] ' . $e->getMessage());
            $this->flash('error', 'Não foi possível atualizar os juros: ' . $e->getMessage());
        }

        $this->redirect('/admin/contabil');
    }

    public function darBaixaRecebivel() {
        $this->requirePost();

        $entidade = trim((string)($_POST['entidade'] ?? ''));
        $entidadeId = (int)($_POST['entidade_id'] ?? 0);
        $plataforma = Security::sanitizeInput($_POST['plataforma'] ?? 'Outra Plataforma');
        $plataformaOutro = Security::sanitizeInput($_POST['plataforma_outro'] ?? '');
        if ($plataforma === 'Outra Plataforma' && $plataformaOutro !== '') {
            $plataforma = $plataformaOutro;
        }
        $dataPagamento = trim((string)($_POST['data_pagamento'] ?? date('Y-m-d')));
        $observacao = Security::sanitizeInput($_POST['observacao'] ?? '');
        $competencia = trim((string)($_POST['competencia'] ?? date('Y-m')));

        $redirectTo = '/admin/contabil';
        $returnTo = trim((string)($_POST['return_to'] ?? ''));
        if (in_array($returnTo, ['/admin/contabil', '/admin/financeiro', '/m/pagamentos'], true)) {
            $redirectTo = $returnTo;
        }

        try {
            $recService = new \app\Services\ReceivablesService();
            $res = $recService->darBaixaManual($entidade, $entidadeId, [
                'plataforma'     => $plataforma,
                'data_pagamento' => $dataPagamento,
                'observacao'     => $observacao,
                'competencia'    => $competencia,
                'baixado_por'    => (int)($_SESSION['user_id'] ?? 0),
            ]);
            $this->flash('success', $res['mensagem'] ?? 'Baixa registrada com sucesso.');
        } catch (\Throwable $e) {
            error_log('[AdminController::darBaixaRecebivel] ' . $e->getMessage());
            $this->flash('error', 'Não foi possível dar baixa: ' . $e->getMessage());
        }

        $this->redirect($redirectTo);
    }

    public function novoLancamentoContabil() {
        $this->requirePost();

        $dados = [
            'tipo' => $_POST['tipo'] ?? 'receita',
            'descricao' => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'valor' => Security::parseMoney($_POST['valor'] ?? '0'),
            'data_vencimento' => $_POST['data_vencimento'] ?? date('Y-m-d'),
            'status' => $_POST['status'] ?? 'pendente',
            'cliente_fornecedor_id' => !empty($_POST['cliente_fornecedor_id']) ? $_POST['cliente_fornecedor_id'] : null,
            'ticket_id' => !empty($_POST['ticket_id']) ? $_POST['ticket_id'] : null,
            'data_pagamento' => (($_POST['status'] ?? '') === 'pago') ? date('Y-m-d') : null
        ];

        $contabilModel = new ContabilModel();
        $contabilModel->criarLancamento($dados);

        $this->redirect('/admin/contabil');
    }

    public function alterarStatusLancamento($id) {
        $this->requirePost();
        
        $status = $_POST['status'] ?? 'pendente';
        if (!in_array($status, ['pendente', 'pago', 'cancelado'], true)) {
            $this->flash('error', 'Status financeiro inválido.');
            $this->redirect('/admin/contabil');
        }
        $data_pagamento = ($status === 'pago') ? date('Y-m-d') : null;

        \Config\Database::transaction(function () use ($id, $status, $data_pagamento) {
            $contabilModel = new ContabilModel();
            $contabilModel->atualizarStatus((int)$id, $status, $data_pagamento);
        });

        $this->flash('success', 'Status do lançamento atualizado.');
        $this->redirect('/admin/contabil');
    }

    // ==========================================
    // MÓDULO DE ENGENHARIA DE SOFTWARE
    // ==========================================

    public function projetos() {
        $projetoModel = new ProjetoModel();
        
        $this->view('admin/projetos_list', [
            'title' => 'Projetos de Software',
            'projetos' => $projetoModel->getAllProjetos()
        ]);
    }

    public function novoProjeto() {
        $userModel = new UserModel();
        
        $this->view('admin/novo_projeto', [
            'title' => 'Criar Novo Projeto',
            'clientes' => $userModel->getAllClients(),
            'funcionarios' => $userModel->getAllUsers(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarProjeto() {
        $this->requirePost();

        $dados = [
            'cliente_id'                     => $_POST['cliente_id'] ?? null,
            'engenheiro_id'                  => !empty($_POST['engenheiro_id']) ? $_POST['engenheiro_id'] : null,
            'nome_projeto'                   => Security::sanitizeInput($_POST['nome_projeto'] ?? ''),
            'descricao'                      => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'requisitos_partes_interessadas' => Security::sanitizeInput($_POST['requisitos_partes_interessadas'] ?? ''),
            'requisitos_sistema'             => Security::sanitizeInput($_POST['requisitos_sistema'] ?? ''),
            'criterios_aceite'               => Security::sanitizeInput($_POST['criterios_aceite'] ?? ''),
            'documentacao'                   => Security::sanitizeInput($_POST['documentacao'] ?? ''),
            'link_repositorio'               => Security::sanitizeInput($_POST['link_repositorio'] ?? ''),
            'link_producao'                  => Security::sanitizeInput($_POST['link_producao'] ?? ''),
            'status'                         => $_POST['status'] ?? 'planejamento',
            'data_inicio'                    => !empty($_POST['data_inicio']) ? $_POST['data_inicio'] : null,
            'data_previsao_fim'              => !empty($_POST['data_previsao_fim']) ? $_POST['data_previsao_fim'] : null
        ];

        if ($dados['cliente_id'] && $dados['nome_projeto']) {
            $projetoModel = new ProjetoModel();
            if ($projetoModel->criarProjeto($dados)) {
                \app\Services\AuditLogService::registrar('engenharia_software', 'criar_projeto', 'projetos_software', null, 'Novo projeto criado: ' . $dados['nome_projeto'], ['cliente_id' => $dados['cliente_id']]);
            }
        }

        $this->redirect('/admin/projetos');
    }

    public function editarProjeto($id) {
        $projetoModel = new ProjetoModel();
        $userModel = new UserModel();
        
        $projeto = $projetoModel->getProjetoById($id);

        if (!$projeto) {
            $this->redirect('/admin/projetos');
            return;
        }

        $this->view('admin/editar_projeto', [
            'title' => 'Editar Projeto #' . $id,
            'projeto' => $projeto,
            'funcionarios' => $userModel->getAllUsers(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoProjeto($id) {
        $this->requirePost();

        $dados = [
            'engenheiro_id'                  => !empty($_POST['engenheiro_id']) ? $_POST['engenheiro_id'] : null,
            'nome_projeto'                   => Security::sanitizeInput($_POST['nome_projeto'] ?? ''),
            'descricao'                      => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'requisitos_partes_interessadas' => Security::sanitizeInput($_POST['requisitos_partes_interessadas'] ?? ''),
            'requisitos_sistema'             => Security::sanitizeInput($_POST['requisitos_sistema'] ?? ''),
            'criterios_aceite'               => Security::sanitizeInput($_POST['criterios_aceite'] ?? ''),
            'documentacao'                   => Security::sanitizeInput($_POST['documentacao'] ?? ''),
            'link_repositorio'               => Security::sanitizeInput($_POST['link_repositorio'] ?? ''),
            'link_producao'                  => Security::sanitizeInput($_POST['link_producao'] ?? ''),
            'status'                         => $_POST['status'] ?? 'planejamento',
            'data_inicio'                    => !empty($_POST['data_inicio']) ? $_POST['data_inicio'] : null,
            'data_previsao_fim'              => !empty($_POST['data_previsao_fim']) ? $_POST['data_previsao_fim'] : null
        ];

        $projetoModel = new ProjetoModel();
        if ($projetoModel->atualizarProjeto($id, $dados)) {
            \app\Services\AuditLogService::registrar('engenharia_software', 'atualizar_projeto', 'projetos_software', (int)$id, 'Projeto #' . (int)$id . ' atualizado (' . $dados['status'] . '): ' . $dados['nome_projeto']);
        }

        $this->redirect('/admin/projetos');
    }

    // ==========================================
    // MÓDULO 5: CONFIGURAÇÕES E ATIVOS
    // ==========================================

    public function configuracoes() {
        $configModel = new ConfigModel();
        
        $this->view('admin/configuracoes', [
            'title' => 'Configurações Globais',
            'empresa' => $configModel->getCompanyInfo(),
            'fornecedores' => $configModel->getAllSuppliers(),
            'ativos' => $configModel->getAllAssets(),
            'letterhead' => \app\Services\DocumentPrintService::resolveLetterheadFile(),
            'letterhead_url' => \app\Services\DocumentPrintService::letterheadPublicUrl(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarPapelTimbrado() {
        $this->requirePost();

        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Apenas administradores podem alterar o papel timbrado.');
            $this->redirect('/admin/configuracoes');
        }

        if (empty($_FILES['papel_timbrado']['name']) || ($_FILES['papel_timbrado']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Selecione uma imagem PNG, JPG ou JPEG válida para o papel timbrado.');
            $this->redirect('/admin/configuracoes');
        }

        $file = $_FILES['papel_timbrado'];
        if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
            $this->flash('error', 'O arquivo do papel timbrado excede o limite de 10 MB.');
            $this->redirect('/admin/configuracoes');
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $imgInfo = @getimagesize($file['tmp_name']);
        if (!isset($allowed[$mime]) || $imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            $this->flash('error', 'Arquivo inválido. Envie apenas imagens PNG, JPG ou JPEG válidas.');
            $this->redirect('/admin/configuracoes');
        }

        $root = dirname(APP_PATH);
        $destDir = $root . '/uploads/letterhead';
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }
        $lhHtaccess = $destDir . '/.htaccess';
        if (!is_file($lhHtaccess)) {
            @file_put_contents($lhHtaccess, "Options -Indexes\n<FilesMatch \"\\.(php[0-9]?|phtml|phar|pl|py|cgi|sh|exe)$\">\n    Require all denied\n</FilesMatch>\n");
        }

        $newName = 'papel_timbrado_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $destAbs = $destDir . '/' . $newName;
        if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
            $this->flash('error', 'Não foi possível salvar o arquivo do papel timbrado no servidor.');
            $this->redirect('/admin/configuracoes');
        }

        $configModel = new ConfigModel();
        $anterior = $configModel->getLetterheadRelativePath();
        $novoRel = 'uploads/letterhead/' . $newName;

        if ($configModel->updateLetterhead($novoRel)) {
            if ($anterior && $anterior !== $novoRel && preg_match('#^uploads/letterhead/[A-Za-z0-9_\-\.]+$#', $anterior)) {
                $oldAbs = $root . '/' . $anterior;
                if (is_file($oldAbs)) {
                    @unlink($oldAbs);
                }
            }
            \app\Services\DocumentPrintService::clearLetterheadCache();
            $this->flash('success', 'Novo papel timbrado salvo! Todos os documentos impressos e PDFs do sistema já utilizarão esta imagem.');
        } else {
            @unlink($destAbs);
            $this->flash('error', 'Erro ao registrar o novo papel timbrado no banco de dados.');
        }

        $this->redirect('/admin/configuracoes#secao-papel-timbrado');
    }

    public function restaurarPapelTimbrado() {
        $this->requirePost();

        if (!\Config\AuthMiddleware::isAdmin()) {
            $this->flash('error', 'Apenas administradores podem restaurar o papel timbrado.');
            $this->redirect('/admin/configuracoes');
        }

        $configModel = new ConfigModel();
        $anterior = $configModel->getLetterheadRelativePath();
        $configModel->updateLetterhead(null);

        if ($anterior && preg_match('#^uploads/letterhead/[A-Za-z0-9_\-\.]+$#', $anterior)) {
            $oldAbs = dirname(APP_PATH) . '/' . $anterior;
            if (is_file($oldAbs)) {
                @unlink($oldAbs);
            }
        }

        \app\Services\DocumentPrintService::clearLetterheadCache();
        $this->flash('success', 'Papel timbrado restaurado para o modelo padrão oficial da DevSolutio.');
        $this->redirect('/admin/configuracoes#secao-papel-timbrado');
    }

    public function imprimirInformacoesCliente($id) {
        $userModel = new UserModel();
        $cliente = $userModel->getUserById((int)$id);
        if (!$cliente || $cliente['perfil'] !== 'cliente' || !empty($cliente['deleted_at'])) {
            http_response_code(404);
            exit('Cliente não encontrado.');
        }

        $isInternal = (($_GET['tipo'] ?? '') === 'internas');
        if ($isInternal && !\Config\AuthMiddleware::canAccessClientInternalNotes()) {
            http_response_code(403);
            exit('Sem permissão para visualizar observações internas.');
        }

        $htmlContent = $isInternal
            ? (string)($cliente['observacoes_internas'] ?? '')
            : (string)($cliente['informacoes_cliente'] ?? '');
        $title = $isInternal
            ? 'Observações Internas — ' . ($cliente['nome'] ?? '')
            : 'Informações, Senhas e Controles de Acesso — ' . ($cliente['nome'] ?? '');
        $subtitle = 'Cliente #' . (int)$cliente['id'] . ' · CPF/CNPJ: ' . ($cliente['cpf_cnpj'] ?? '-') . ' · Emissão: ' . date('d/m/Y H:i');
        $body = \app\Services\DocumentPrintService::buildInformacoesAcessoBody($cliente, $htmlContent, $isInternal);
        $pdfUrl = BASE_URL . '/admin/pdfInformacoesCliente/' . (int)$cliente['id'] . ($isInternal ? '?tipo=internas' : '');

        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            $title,
            $subtitle,
            $body,
            $pdfUrl,
            false,
            BASE_URL . '/admin/editarCliente/' . (int)$cliente['id']
        );
        exit;
    }

    public function pdfInformacoesCliente($id) {
        $userModel = new UserModel();
        $cliente = $userModel->getUserById((int)$id);
        if (!$cliente || $cliente['perfil'] !== 'cliente' || !empty($cliente['deleted_at'])) {
            http_response_code(404);
            exit('Cliente não encontrado.');
        }

        $isInternal = (($_GET['tipo'] ?? '') === 'internas');
        if ($isInternal && !\Config\AuthMiddleware::canAccessClientInternalNotes()) {
            http_response_code(403);
            exit('Sem permissão para exportar observações internas.');
        }

        $htmlContent = $isInternal
            ? (string)($cliente['observacoes_internas'] ?? '')
            : (string)($cliente['informacoes_cliente'] ?? '');
        $title = $isInternal
            ? 'Observações Internas — ' . ($cliente['nome'] ?? '')
            : 'Informações, Senhas e Controles de Acesso — ' . ($cliente['nome'] ?? '');
        $subtitle = 'Cliente #' . (int)$cliente['id'] . ' · CPF/CNPJ: ' . ($cliente['cpf_cnpj'] ?? '-') . ' · Emissão: ' . date('d/m/Y H:i');
        $body = \app\Services\DocumentPrintService::buildInformacoesAcessoBody($cliente, $htmlContent, $isInternal);
        $fname = ($isInternal ? 'Observacoes_Internas_' : 'Informacoes_Acessos_') . (int)$cliente['id'] . '.pdf';

        \app\Services\DocumentPrintService::streamPdf($fname, $title, $subtitle, $body);
    }

    public function empresa() {
        $this->redirect('/admin/configuracoes');
    }

    public function salvarEmpresa() {
        $this->requirePost();

        $dados = [
            'razao_social' => Security::sanitizeInput($_POST['razao_social'] ?? ''),
            'cnpj' => Security::sanitizeInput($_POST['cnpj'] ?? ''),
            'matriz_filial' => $_POST['matriz_filial'] ?? 'matriz',
            'telefone' => Security::sanitizeInput($_POST['telefone'] ?? ''),
            'email_contato' => Security::sanitizeInput($_POST['email_contato'] ?? ''),
            'endereco_completo' => Security::sanitizeInput($_POST['endereco_completo'] ?? '')
        ];

        if (!empty($_FILES['logo']['name']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $file = $_FILES['logo'];
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (isset($allowed[$mime]) && $file['size'] <= 5 * 1024 * 1024) {
                $newName = 'logo_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                $uploadPath = APP_PATH . '/../uploads/company/';
                if (!is_dir($uploadPath)) mkdir($uploadPath, 0755, true);

                if (move_uploaded_file($file['tmp_name'], $uploadPath . $newName)) {
                    $dados['logo_url'] = $newName;
                }
            }
        }

        $configModel = new ConfigModel();
        $configModel->updateCompany($dados);

        $this->flash('success', 'Dados da empresa atualizados.');
        $this->redirect('/admin/configuracoes');
    }

    public function salvarFornecedor() {
        $this->requirePost();
        
        $dados = [
            'nome' => Security::sanitizeInput($_POST['nome'] ?? ''),
            'cnpj' => Security::sanitizeInput($_POST['cnpj'] ?? ''),
            'telefone' => Security::sanitizeInput($_POST['telefone'] ?? ''),
            'email' => Security::sanitizeInput($_POST['email'] ?? '')
        ];

        $configModel = new ConfigModel();
        $configModel->createSupplier($dados);

        $this->redirect('/admin/configuracoes');
    }

    public function novoAtivo() {
        $userModel = new UserModel();
        $configModel = new ConfigModel();

        $this->view('admin/novo_ativo', [
            'title' => 'Cadastrar Equipamento',
            'clientes' => $userModel->getAllClients(),
            'fornecedores' => $configModel->getAllSuppliers(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarAtivo() {
        $this->requirePost();

        $dados = [
            'cliente_id'        => !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null,
            'fornecedor_id'     => !empty($_POST['fornecedor_id']) ? (int)$_POST['fornecedor_id'] : null,
            'nome_equipamento'  => Security::sanitizeInput($_POST['nome_equipamento'] ?? ''),
            'tag_patrimonio'    => Security::sanitizeInput($_POST['tag_patrimonio'] ?? ''),
            'categoria'         => Security::sanitizeInput($_POST['categoria'] ?? 'computador'),
            'marca'             => Security::sanitizeInput($_POST['marca'] ?? ''),
            'modelo'            => Security::sanitizeInput($_POST['modelo'] ?? ''),
            'numero_serie'      => Security::sanitizeInput($_POST['numero_serie'] ?? ''),
            'data_compra'       => !empty($_POST['data_compra']) ? $_POST['data_compra'] : null,
            'garantia_meses'    => max(0, (int)($_POST['garantia_meses'] ?? 12)),
            'localizacao_setor' => Security::sanitizeInput($_POST['localizacao_setor'] ?? ''),
            'observacoes'       => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            'status'            => in_array($_POST['status'] ?? 'ativo', ['ativo', 'manutencao', 'inativo', 'baixado'], true) ? $_POST['status'] : 'ativo',
        ];

        if (!empty($dados['nome_equipamento'])) {
            $configModel = new ConfigModel();
            $configModel->createAsset($dados);
            $this->flash('success', 'Equipamento cadastrado no patrimônio.');
        }

        $this->redirect('/admin/configuracoes');
    }

    public function editarAtivo($id) {
        $userModel = new UserModel();
        $configModel = new ConfigModel();
        $ativo = $configModel->getAssetById((int)$id);
        if (!$ativo) {
            $this->flash('error', 'Equipamento não encontrado.');
            $this->redirect('/admin/configuracoes');
        }

        $this->view('admin/novo_ativo', [
            'title'        => 'Editar Equipamento #' . (int)$id,
            'ativo'        => $ativo,
            'clientes'     => $userModel->getAllClients(),
            'fornecedores' => $configModel->getAllSuppliers(),
            'csrf_token'   => Security::generateCsrfToken(),
        ]);
    }

    public function salvarEdicaoAtivo($id) {
        $this->requirePost();
        $dados = [
            'cliente_id'        => !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null,
            'fornecedor_id'     => !empty($_POST['fornecedor_id']) ? (int)$_POST['fornecedor_id'] : null,
            'nome_equipamento'  => Security::sanitizeInput($_POST['nome_equipamento'] ?? ''),
            'tag_patrimonio'    => Security::sanitizeInput($_POST['tag_patrimonio'] ?? ''),
            'categoria'         => Security::sanitizeInput($_POST['categoria'] ?? 'computador'),
            'marca'             => Security::sanitizeInput($_POST['marca'] ?? ''),
            'modelo'            => Security::sanitizeInput($_POST['modelo'] ?? ''),
            'numero_serie'      => Security::sanitizeInput($_POST['numero_serie'] ?? ''),
            'data_compra'       => !empty($_POST['data_compra']) ? $_POST['data_compra'] : null,
            'garantia_meses'    => max(0, (int)($_POST['garantia_meses'] ?? 12)),
            'localizacao_setor' => Security::sanitizeInput($_POST['localizacao_setor'] ?? ''),
            'observacoes'       => Security::sanitizeInput($_POST['observacoes'] ?? ''),
            'status'            => in_array($_POST['status'] ?? 'ativo', ['ativo', 'manutencao', 'inativo', 'baixado'], true) ? $_POST['status'] : 'ativo',
        ];
        if (!empty($dados['nome_equipamento'])) {
            (new ConfigModel())->updateAsset((int)$id, $dados);
            $this->flash('success', 'Equipamento atualizado com sucesso.');
        }
        $this->redirect('/admin/configuracoes');
    }

    public function excluirAtivo($id) {
        $this->requirePost();
        (new ConfigModel())->deleteAsset((int)$id);
        $this->flash('success', 'Equipamento removido do patrimônio.');
        $this->redirect('/admin/configuracoes');
    }

    // ==================== Dashboard ====================
    public function dashboard() {
        $dashboardController = new DashboardController();
        return $dashboardController->index();
    }

    // ==================== Budget Items Management ====================
    public function adicionarItemOrcamento() {
        $this->requirePost();

        $budget_id = (int)($_POST['budget_id'] ?? 0);
        $tipo = $_POST['tipo'] ?? 'peca';
        $descricao = Security::sanitizeInput($_POST['descricao'] ?? '');
        $quantidade = max(1, (int)($_POST['quantidade'] ?? 1));
        $valor_unitario = Security::parseMoney($_POST['valor_unitario'] ?? '0');

        $orcamentoModel = new OrcamentoModel();
        $orcamento = $budget_id ? $orcamentoModel->getBudgetById($budget_id) : null;

        if (!$orcamento) {
            $this->flash('error', 'Orçamento não encontrado.');
            $this->redirect('/admin/orcamentos');
        }

        if (!$orcamentoModel->isEditable($orcamento)) {
            $this->flash('warning', 'Este orçamento já foi decidido e não aceita novos itens.');
        } elseif ($descricao === '' || $valor_unitario <= 0 || !in_array($tipo, OrcamentoModel::ITEM_TYPES, true)) {
            $this->flash('error', 'Informe descrição, tipo e um valor unitário maior que zero.');
        } elseif ($orcamentoModel->addBudgetItem($budget_id, $tipo, $descricao, $quantidade, $valor_unitario)) {
            $this->flash('success', 'Item adicionado ao orçamento.');
        } else {
            $this->flash('error', 'Não foi possível adicionar o item.');
        }

        $this->redirect('/admin/editarOrcamento/' . $budget_id);
    }

    public function removerItemOrcamento($item_id) {
        $this->requirePost();

        $orcamentoModel = new OrcamentoModel();
        $item = $orcamentoModel->getBudgetItemById($item_id);

        if (!$item) {
            $this->flash('error', 'Item não encontrado.');
            $this->redirect('/admin/orcamentos');
        }

        $orcamento = $orcamentoModel->getBudgetById($item['budget_id']);
        if (!$orcamentoModel->isEditable($orcamento)) {
            $this->flash('warning', 'Este orçamento já foi decidido e não pode ser alterado.');
        } elseif ($orcamentoModel->deleteBudgetItem($item_id)) {
            $this->flash('success', 'Item removido do orçamento.');
        } else {
            $this->flash('error', 'Não foi possível remover o item.');
        }

        $this->redirect('/admin/editarOrcamento/' . (int)$item['budget_id']);
    }

    // ==================== Universal A4 Print & PDF (Papel Timbrado DevSolutio) ====================
    public function imprimirOrcamentoNovo($id) {
        $orcamentoModel = new OrcamentoModel();
        $budget = $orcamentoModel->getBudgetById((int)$id);
        if (!$budget) {
            http_response_code(404);
            exit('Orçamento não encontrado.');
        }
        $budget_items = $orcamentoModel->getBudgetItems((int)$id);
        $body = \app\Services\DocumentPrintService::buildOrcamentoBody($budget, $budget_items);
        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Proposta Comercial / Orçamento #' . (int)$id,
            'Emitido em ' . date('d/m/Y', strtotime((string)$budget['created_at'])) . ' · Cliente: ' . ($budget['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/admin/pdfOrcamento/' . (int)$id,
            false,
            BASE_URL . '/admin/editarOrcamento/' . (int)$id
        );
        exit;
    }

    public function pdfOrcamento($id) {
        $orcamentoModel = new OrcamentoModel();
        $budget = $orcamentoModel->getBudgetById((int)$id);
        if (!$budget) {
            http_response_code(404);
            exit('Orçamento não encontrado.');
        }
        $budget_items = $orcamentoModel->getBudgetItems((int)$id);
        $body = \app\Services\DocumentPrintService::buildOrcamentoBody($budget, $budget_items);
        \app\Services\DocumentPrintService::streamPdf(
            'Orcamento_' . (int)$id . '.pdf',
            'Proposta Comercial / Orçamento #' . (int)$id,
            'Emitido em ' . date('d/m/Y', strtotime((string)$budget['created_at'])) . ' · Cliente: ' . ($budget['cliente_nome'] ?? ''),
            $body
        );
    }

    public function imprimirChamado($id) {
        $chamado = (new ChamadoModel())->getById((int)$id);
        if (!$chamado) {
            http_response_code(404);
            exit('Chamado não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildChamadoBody($chamado);
        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Relatório de Chamado #' . (int)$id,
            'Aberto em ' . date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) . ' · ' . ($chamado['tipo_servico'] ?? ''),
            $body,
            BASE_URL . '/admin/pdfChamado/' . (int)$id,
            false,
            BASE_URL . '/admin/editarChamado/' . (int)$id
        );
        exit;
    }

    public function pdfChamado($id) {
        $chamado = (new ChamadoModel())->getById((int)$id);
        if (!$chamado) {
            http_response_code(404);
            exit('Chamado não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildChamadoBody($chamado);
        \app\Services\DocumentPrintService::streamPdf(
            'Chamado_' . (int)$id . '.pdf',
            'Relatório de Chamado #' . (int)$id,
            'Aberto em ' . date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) . ' · ' . ($chamado['tipo_servico'] ?? ''),
            $body
        );
    }

    public function imprimirContrato($id) {
        $contrato = (new FinanceiroModel())->getContratoById((int)$id);
        if (!$contrato) {
            http_response_code(404);
            exit('Contrato não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildContratoBody($contrato);
        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Contrato de Prestação de Serviços #' . (int)$id,
            'Vigência: ' . date('d/m/Y', strtotime((string)$contrato['data_inicio'])) . ' a ' . date('d/m/Y', strtotime((string)$contrato['data_validade'])),
            $body,
            BASE_URL . '/admin/pdfContrato/' . (int)$id,
            false,
            BASE_URL . '/admin/editarContrato/' . (int)$id
        );
        exit;
    }

    public function pdfContrato($id) {
        $contrato = (new FinanceiroModel())->getContratoById((int)$id);
        if (!$contrato) {
            http_response_code(404);
            exit('Contrato não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildContratoBody($contrato);
        \app\Services\DocumentPrintService::streamPdf(
            'Contrato_' . (int)$id . '.pdf',
            'Contrato de Prestação de Serviços #' . (int)$id,
            'Vigência: ' . date('d/m/Y', strtotime((string)$contrato['data_inicio'])) . ' a ' . date('d/m/Y', strtotime((string)$contrato['data_validade'])),
            $body
        );
    }

    public function imprimirProjeto($id) {
        $projeto = (new ProjetoModel())->getProjetoById((int)$id);
        if (!$projeto) {
            http_response_code(404);
            exit('Projeto não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildProjetoBody($projeto);
        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Relatório / Laudo de Engenharia de Software — ' . ($projeto['nome_projeto'] ?? ''),
            'Projeto #' . (int)$id . ' · Cliente: ' . ($projeto['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/admin/pdfProjeto/' . (int)$id,
            false,
            BASE_URL . '/admin/editarProjeto/' . (int)$id
        );
        exit;
    }

    public function pdfProjeto($id) {
        $projeto = (new ProjetoModel())->getProjetoById((int)$id);
        if (!$projeto) {
            http_response_code(404);
            exit('Projeto não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildProjetoBody($projeto);
        \app\Services\DocumentPrintService::streamPdf(
            'Projeto_Software_' . (int)$id . '.pdf',
            'Relatório / Laudo de Engenharia de Software — ' . ($projeto['nome_projeto'] ?? ''),
            'Projeto #' . (int)$id . ' · Cliente: ' . ($projeto['cliente_nome'] ?? ''),
            $body
        );
    }

    public function imprimirServicoAvulso($id) {
        $servico = (new AvulsoServiceModel())->getServiceById((int)$id);
        if (!$servico) {
            http_response_code(404);
            exit('Serviço avulso não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildServicoAvulsoBody($servico);
        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Serviço Avulso #' . (int)$id,
            'Data: ' . date('d/m/Y', strtotime((string)$servico['data_servico'])) . ' · Cliente: ' . ($servico['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/admin/pdfServicoAvulso/' . (int)$id,
            false,
            BASE_URL . '/admin/servicosAvulsos'
        );
        exit;
    }

    public function pdfServicoAvulso($id) {
        $servico = (new AvulsoServiceModel())->getServiceById((int)$id);
        if (!$servico) {
            http_response_code(404);
            exit('Serviço avulso não encontrado.');
        }
        $body = \app\Services\DocumentPrintService::buildServicoAvulsoBody($servico);
        \app\Services\DocumentPrintService::streamPdf(
            'Servico_Avulso_' . (int)$id . '.pdf',
            'Serviço Avulso #' . (int)$id,
            'Data: ' . date('d/m/Y', strtotime((string)$servico['data_servico'])) . ' · Cliente: ' . ($servico['cliente_nome'] ?? ''),
            $body
        );
    }

    // ==================== Configurações de Mensagens Automáticas ====================
    public function mensagensAutomaticas() {
        $repo = new \Modules\AgenteNotificacoes\Repositories\NotificacaoRepository();
        $this->view('admin/mensagens_automaticas', [
            'title'      => 'Configurações de Mensagens Automáticas',
            'mensagens'  => $repo->listMessageTemplates(),
            'csrf_token' => Security::generateCsrfToken(),
        ]);
    }

    public function salvarMensagensAutomaticas() {
        $this->requirePost();
        $chave = Security::sanitizeInput($_POST['chave'] ?? '');
        $assunto = Security::sanitizeInput($_POST['assunto_email'] ?? '');
        $corpo = trim((string)($_POST['corpo_mensagem'] ?? ''));
        $ativo = !empty($_POST['ativo']) ? 1 : 0;
        $cooldown = max(1, min(720, (int)($_POST['cooldown_horas'] ?? 48)));

        if ($chave === '' || $corpo === '') {
            $this->flash('error', 'Informe a chave e o texto da mensagem automática.');
            $this->redirect('/admin/mensagensAutomaticas');
        }

        $repo = new \Modules\AgenteNotificacoes\Repositories\NotificacaoRepository();
        $repo->saveMessageTemplate(
            $chave,
            $assunto,
            $corpo,
            $ativo,
            $cooldown,
            !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null
        );

        $this->flash('success', 'Mensagem automática "' . $chave . '" atualizada com sucesso!');
        $this->redirect('/admin/mensagensAutomaticas');
    }

    // ==================== WhatsApp Approval ====================
    public function enviarWhatsAppOrcamento($id) {
        $orcamentoModel = new OrcamentoModel();
        $budget = $orcamentoModel->getBudgetById($id);

        if (!$budget || empty($budget['cliente_telefone'])) {
            $this->flash('error', 'Orçamento não encontrado ou cliente sem telefone.');
            $this->redirect('/admin/editarOrcamento/' . (int)$id);
            return;
        }

        $approval_link = \Config\Env::appUrl('auth/autorizarOrcamento/' . rawurlencode($budget['token_autorizacao']));

        $mensagem = "Olá " . $budget['cliente_nome'] . ",\n\n";
        $mensagem .= "Seu orçamento #" . (int)$id . " - *" . $budget['titulo'] . "* foi gerado.\n\n";
        $mensagem .= "💰 Valor Total: *R$ " . number_format($budget['valor_total'], 2, ',', '.') . "*\n";
        if (!empty($budget['data_validade'])) {
            $mensagem .= "📅 Válido até: *" . date('d/m/Y', strtotime($budget['data_validade'])) . "*\n\n";
        }
        $mensagem .= "Clique no link abaixo para visualizar, aprovar ou rejeitar o orçamento:\n";
        $mensagem .= $approval_link;

        $phone = preg_replace('/[^0-9]/', '', $budget['cliente_telefone']);
        if (strpos($phone, '55') !== 0) {
            $phone = '55' . $phone;
        }

        $this->redirectExternal("https://wa.me/{$phone}?text=" . rawurlencode($mensagem));
    }

    // ==================== Avulso Services ====================
    public function servicosAvulsos() {
        $avulsoModel = new AvulsoServiceModel();
        $this->view('admin/servicos_avulsos_list', [
            'title' => 'Serviços Avulsos',
            'servicos' => $avulsoModel->getAllServices(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function novoServicoAvulso() {
        $userModel = new UserModel();
        $this->view('admin/novo_servico_avulso', [
            'title' => 'Novo Serviço Avulso',
            'clientes' => $userModel->getAllClients(),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarServicoAvulsoNovo() {
        $this->requirePost();

        $valor = (float)Security::parseMoney($_POST['valor'] ?? '0');

        $dados = [
            'cliente_id' => (int)($_POST['cliente_id'] ?? 0),
            'descricao' => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'valor' => $valor,
            'data_servico' => $this->parseValidade($_POST['data_servico'] ?? '') ?? date('Y-m-d'),
            'status' => in_array($_POST['status'] ?? '', ['pendente', 'concluido', 'cancelado'], true) ? $_POST['status'] : 'pendente'
        ];

        if ($dados['cliente_id'] && $dados['descricao'] && $valor > 0) {
            $avulsoModel = new AvulsoServiceModel();
            $avId = $avulsoModel->createService($dados);
            $cliente = (new UserModel())->getUserById($dados['cliente_id']);
            $valorFmt = 'R$ ' . number_format($valor, 2, ',', '.');
            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Novo Serviço Avulso #' . $avId . ' — ' . ($cliente['nome'] ?? ''),
                [
                    'Protocolo' => '#' . $avId,
                    'Cliente'   => $cliente['nome'] ?? '-',
                    'Descrição' => $dados['descricao'],
                    'Valor'     => $valorFmt,
                    'Data'      => date('d/m/Y', strtotime($dados['data_servico'])),
                ],
                \Config\Env::appUrl('admin/servicosAvulsos'),
                'Abrir Serviços Avulsos'
            );
            if ($cliente) {
                $linkPortal = \Config\Env::appUrl('client/servicosAvulsos');
                \app\Services\AdminMirrorNotifier::notifyClient(
                    (string)($cliente['nome'] ?? 'Cliente'),
                    (string)($cliente['email'] ?? ''),
                    (string)($cliente['telefone'] ?? ''),
                    'Serviço Avulso #' . $avId . ' Registrado — DevSolutio',
                    '<p>Um novo serviço avulso (<strong>#' . (int)$avId . '</strong>) no valor de <strong>' . $valorFmt . '</strong> foi registrado em seu cadastro:</p>'
                        . '<p>' . nl2br(Security::esc($dados['descricao'])) . '</p>'
                        . '<p><a href="' . Security::esc($linkPortal) . '" style="display:inline-block;padding:10px 18px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Visualizar e Aprovar no Portal</a></p>',
                    "Olá " . ($cliente['nome'] ?? '') . "! Novo serviço avulso #" . $avId . " (" . $valorFmt . ") registrado na DevSolutio. Acompanhe no portal: " . $linkPortal
                );
            }
            $this->flash('success', 'Serviço avulso #' . $avId . ' cadastrado com sucesso!');
        } else {
            $this->flash('error', 'Preencha cliente, descrição e um valor maior que zero.');
        }

        $this->redirect('/admin/servicosAvulsos');
    }

    public function editarServicoAvulso($id) {
        $avulsoModel = new AvulsoServiceModel();
        $servico = $avulsoModel->getServiceById($id);

        if (!$servico) {
            $this->redirect('/admin/servicosAvulsos');
            return;
        }

        $this->view('admin/editar_servico_avulso', [
            'title' => 'Editar Serviço Avulso',
            'servico' => $servico,
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function salvarEdicaoServicoAvulso($id) {
        $this->requirePost();

        $valor = (float)Security::parseMoney($_POST['valor'] ?? '0');

        $dados = [
            'descricao' => Security::sanitizeInput($_POST['descricao'] ?? ''),
            'valor' => $valor,
            'data_servico' => $this->parseValidade($_POST['data_servico'] ?? '') ?? date('Y-m-d'),
            'status' => in_array($_POST['status'] ?? '', ['pendente', 'concluido', 'cancelado'], true) ? $_POST['status'] : 'pendente'
        ];

        $avulsoModel = new AvulsoServiceModel();
        $avulsoModel->updateService($id, $dados);
        $_SESSION['success'] = 'Serviço avulso atualizado com sucesso!';

        $this->redirect('/admin/servicosAvulsos');
    }

    public function excluirServicoAvulso($id) {
        $this->requirePost();
        $avulsoModel = new AvulsoServiceModel();
        $avulsoModel->deleteService($id);
        $_SESSION['success'] = 'Serviço avulso excluído com sucesso!';
        $this->redirect('/admin/servicosAvulsos');
    }

    /**
     * Consulta Global 360º por CPF / CNPJ (com ou sem pontuação) ou Nome/Razão Social.
     * Exibe todos os módulos vinculados ao documento pesquisado em uma única tela organizada.
     */
    public function buscarDocumento() {
        $termo = trim((string)($_GET['doc'] ?? $_GET['q'] ?? ''));
        $resultado = [
            'termo'        => $termo,
            'digits'       => preg_replace('/\D+/', '', $termo),
            'dossies'      => [],
            'fornecedores' => [],
            'total_itens'  => 0,
        ];

        if ($termo !== '') {
            $svc = new \app\Services\DocumentSearchService();
            $resultado = $svc->buscar($termo);
        }

        $this->view('admin/busca_documento', [
            'title'     => 'Consulta CPF / CNPJ',
            'termo'     => $termo,
            'resultado' => $resultado,
        ]);
    }
}
