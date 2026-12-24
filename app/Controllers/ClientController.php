<?php
namespace app\Controllers;

use app\Helpers\DocumentValidator;
use app\Helpers\Security;
use app\Helpers\UploadHelper;
use app\Models\AvulsoServiceModel;
use app\Models\ChamadoModel;
use app\Models\ConfigModel;
use app\Models\FinanceiroModel;
use app\Models\OrcamentoModel;
use app\Models\ProjetoModel;
use app\Models\UserModel;
use app\Services\AdminMirrorNotifier;
use app\Services\DocumentPrintService;
use Config\AuthMiddleware;
use Config\Database;
use Config\Env;
use Modules\Pagamentos\Services\PagamentoService;
use PDO;

class ClientController extends Controller {

    public function __construct() {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'cliente') {
            $this->redirect('/auth');
            exit;
        }
    }

    private function ownerClientId(): int {
        return (int)AuthMiddleware::ownerClientId();
    }

    // ==========================================
    // DASHBOARD E PERFIL / TROCA DE SENHA
    // ==========================================

    public function index() {
        $clienteId = $this->ownerClientId();
        $chamadoModel = new ChamadoModel();
        $userModel = new UserModel();
        $financeiroModel = new FinanceiroModel();
        $orcamentoModel = new OrcamentoModel();
        $projetoModel = new ProjetoModel();
        $avulsoModel = new AvulsoServiceModel();

        $totalChamados = $chamadoModel->countByCliente($clienteId);
        $ultimosChamados = $chamadoModel->getLatestByCliente($clienteId);
        $clientePerfil = $userModel->getClientPublicProfile($clienteId);
        $contratos = $financeiroModel->getContratosByCliente($clienteId);
        $notas = $financeiroModel->getNotasByCliente($clienteId);
        $orcamentos = $orcamentoModel->getBudgetsByClient($clienteId);
        $projetos = $projetoModel->getProjetosByCliente($clienteId);
        $avulsos = $avulsoModel->getServicesByClient($clienteId);

        $contratosAtivos = 0;
        foreach ($contratos as $c) {
            if (($c['status'] ?? 'ativo') === 'ativo') {
                $contratosAtivos++;
            }
        }
        $orcamentosPendentes = 0;
        foreach ($orcamentos as $o) {
            if (($o['status'] ?? '') === 'pendente') {
                $orcamentosPendentes++;
            }
        }

        $valoresAbertosQtd = 0;
        $valoresAbertosTotal = 0.0;
        try {
            $recService = new \app\Services\ReceivablesService();
            $recClient = $recService->listarRecebiveis([
                'cliente_id'               => $clienteId,
                'status'                   => 'pendente',
                'apenas_aprovados_cliente' => true,
            ]);
            $valoresAbertosQtd = (int)($recClient['resumo']['qtd_pendente'] ?? 0);
            $valoresAbertosTotal = (float)($recClient['resumo']['total_pendente'] ?? 0);
        } catch (\Throwable $e) {
            error_log('[ClientController::index] receivables: ' . $e->getMessage());
        }

        $this->view('dashboard/client', [
            'title'               => 'Painel do Cliente',
            'totalChamados'       => $totalChamados,
            'contratosAtivos'     => $contratosAtivos,
            'orcamentosPendentes' => $orcamentosPendentes,
            'valoresAbertosQtd'   => $valoresAbertosQtd,
            'valoresAbertosTotal' => $valoresAbertosTotal,
            'totalNotas'          => count($notas),
            'totalProjetos'       => count($projetos),
            'totalAvulsos'        => count($avulsos),
            'ultimosChamados'     => $ultimosChamados,
            'clientePerfil'       => $clientePerfil,
            'informacoesCliente'  => trim((string)($clientePerfil['informacoes_cliente'] ?? '')),
        ]);
    }

    public function perfil() {
        $clienteId = $this->ownerClientId();
        $userModel = new UserModel();
        $chamadoModel = new ChamadoModel();

        $clientePerfil = $userModel->getClientPublicProfile($clienteId);

        $this->view('client/perfil', [
            'title'              => 'Meu Perfil',
            'perfil'             => $clientePerfil,
            'informacoesCliente' => trim((string)($clientePerfil['informacoes_cliente'] ?? '')),
            'totalChamados'      => $chamadoModel->countByCliente($clienteId),
            'csrf_token'         => Security::generateCsrfToken(),
        ]);
    }

    public function alterarSenha() {
        $this->requirePost();
        $userId = (int)$_SESSION['user_id'];
        $senhaAtual = (string)($_POST['senha_atual'] ?? '');
        $novaSenha = (string)($_POST['nova_senha'] ?? '');
        $confirmar = (string)($_POST['confirmar_senha'] ?? '');

        if (strlen($novaSenha) < 6) {
            $this->flash('error', 'A nova senha deve ter pelo menos 6 caracteres.');
            $this->redirect('/client/perfil');
        }
        if ($novaSenha !== $confirmar) {
            $this->flash('error', 'A confirmação de senha não confere.');
            $this->redirect('/client/perfil');
        }

        $userModel = new UserModel();
        $user = $userModel->getUserById($userId);
        if (!$user || !password_verify($senhaAtual, (string)($user['senha'] ?? ''))) {
            $this->flash('error', 'Senha atual incorreta.');
            $this->redirect('/client/perfil');
        }

        $userModel->markPasswordChanged($userId, Security::hashPassword($novaSenha));
        $_SESSION['forcar_troca_senha'] = false;

        $this->flash('success', 'Senha alterada com sucesso! Sua conta está protegida.');
        $this->redirect('/client/perfil');
    }

    // ==========================================
    // SUBCONTAS / FUNCIONÁRIOS (CLIENTES CNPJ)
    // ==========================================

    public function equipe() {
        if (AuthMiddleware::isSubaccount()) {
            $this->flash('error', 'Apenas o titular da conta CNPJ pode gerenciar funcionários.');
            $this->redirect('/client');
        }

        $clienteId = $this->ownerClientId();
        $userModel = new UserModel();
        $empresa = $userModel->getUserById($clienteId);
        $isPj = (($empresa['tipo_pessoa'] ?? '') === 'PJ')
            || strlen(DocumentValidator::onlyDigits((string)($empresa['cpf_cnpj'] ?? ''))) === 14;

        if (!$isPj) {
            $this->flash('warning', 'O gerenciamento de subcontas para funcionários está disponível para contas Pessoa Jurídica (CNPJ).');
            $this->redirect('/client/perfil');
        }

        $this->view('client/equipe', [
            'title'      => 'Equipe / Funcionários (CNPJ)',
            'empresa'    => $empresa,
            'subcontas'  => $userModel->getSubaccountsByParent($clienteId),
            'csrf_token' => Security::generateCsrfToken(),
        ]);
    }

    public function salvarSubconta() {
        $this->requirePost();
        if (AuthMiddleware::isSubaccount()) {
            $this->redirect('/client');
        }

        $clienteId = $this->ownerClientId();
        $nome = Security::sanitizeInput($_POST['sub_nome'] ?? ($_POST['nome'] ?? ''));
        $cpfRaw = Security::sanitizeInput($_POST['sub_cpf'] ?? ($_POST['cpf_cnpj'] ?? ''));
        $email = Security::sanitizeInput($_POST['sub_email'] ?? ($_POST['email'] ?? ''));
        $telefone = Security::sanitizeInput($_POST['sub_telefone'] ?? ($_POST['telefone'] ?? ''));
        $cargo = Security::sanitizeInput($_POST['cargo'] ?? '');
        $senha = (string)($_POST['sub_senha'] ?? ($_POST['senha'] ?? ''));

        if ($nome === '' || ($cpfRaw === '' && $email === '')) {
            $this->flash('error', 'Informe nome e CPF ou e-mail do funcionário.');
            $this->redirect('/client/equipe');
        }

        $cpfDigits = DocumentValidator::onlyDigits($cpfRaw);
        if ($cpfDigits !== '' && !DocumentValidator::isValidCpf($cpfDigits)) {
            $this->flash('error', 'O CPF informado para o funcionário é inválido.');
            $this->redirect('/client/equipe');
        }
        $cpfFormatted = $cpfDigits !== '' ? DocumentValidator::formatCpfCnpj($cpfDigits) : ('SUB-' . bin2hex(random_bytes(4)));
        if ($senha === '') {
            $senha = $cpfDigits !== '' ? $cpfDigits : '123456';
        }

        $userModel = new UserModel();
        if ($cpfDigits !== '' && $userModel->findByLoginIdentifier($cpfDigits)) {
            $this->flash('error', 'Já existe uma conta cadastrada com este CPF.');
            $this->redirect('/client/equipe');
        }
        if ($email !== '' && $userModel->getUserByEmail($email)) {
            $this->flash('error', 'Já existe uma conta cadastrada com este e-mail.');
            $this->redirect('/client/equipe');
        }

        $allowedPerms = ['abrir_chamados', 'ver_os', 'aprovar_orcamentos', 'ver_financeiro', 'gerenciar_patrimonio', 'ver_projetos'];
        $rawPerms = (array)($_POST['sub_permissoes'] ?? ($_POST['permissoes'] ?? []));
        $perms = [];
        foreach ($rawPerms as $p) {
            if (in_array($p, $allowedPerms, true)) {
                $perms[] = $p;
            }
        }
        if (empty($perms)) {
            $perms = ['abrir_chamados', 'ver_os'];
        }

        $subId = $userModel->createSubaccount($clienteId, [
            'nome'               => $nome,
            'cpf_cnpj'           => $cpfFormatted,
            'email'              => $email,
            'telefone'           => $telefone,
            'cargo'              => $cargo,
            'senha_hash'         => Security::hashPassword($senha),
            'permissoes'         => $perms,
            'forcar_troca_senha' => 1,
        ]);

        if ($subId) {
            AdminMirrorNotifier::notifyAdmin(
                'Nova Subconta de Funcionário Criada — ' . $nome,
                [
                    'Empresa Cliente ID' => '#' . $clienteId,
                    'Funcionário'        => $nome,
                    'CPF'                => $cpfFormatted,
                    'E-mail'             => $email ?: '-',
                    'Permissões'         => implode(', ', $perms),
                ],
                Env::appUrl('admin/editarCliente/' . $clienteId),
                'Ver Empresa'
            );
            $this->flash('success', 'Funcionário cadastrado com sucesso! Ele já pode acessar o portal.');
        } else {
            $this->flash('error', 'Não foi possível cadastrar o funcionário.');
        }

        $this->redirect('/client/equipe');
    }

    public function toggleSubconta($subId) {
        $this->requirePost();
        if (AuthMiddleware::isSubaccount()) {
            $this->redirect('/client');
        }
        (new UserModel())->toggleSubaccountActive((int)$subId, $this->ownerClientId());
        $this->flash('success', 'Status da subconta atualizado.');
        $this->redirect('/client/equipe');
    }

    public function excluirSubconta($subId) {
        $this->requirePost();
        if (AuthMiddleware::isSubaccount()) {
            $this->redirect('/client');
        }
        (new UserModel())->deleteSubaccount((int)$subId, $this->ownerClientId());
        $this->flash('success', 'Subconta removida com sucesso.');
        $this->redirect('/client/equipe');
    }

    // ==========================================
    // MÓDULO DE ORÇAMENTOS (APROVAÇÃO + PAGAMENTO / PAGAR DEPOIS + A4/PDF)
    // ==========================================

    public function orcamentos() {
        $orcamentoModel = new OrcamentoModel();
        $orcamentoModel->checkExpiredBudgets();

        $this->view('client/orcamentos_list', [
            'title'         => 'Meus Orçamentos',
            'orcamentos'    => $orcamentoModel->getBudgetsByClient($this->ownerClientId()),
            'podeAprovar'   => AuthMiddleware::hasClientPermission('aprovar_orcamentos'),
            'csrf_token'    => Security::generateCsrfToken(),
        ]);
    }

    public function responderOrcamento($id) {
        $this->requirePost();

        if (!AuthMiddleware::hasClientPermission('aprovar_orcamentos')) {
            $this->flash('error', 'Sua subconta não possui permissão para aprovar/recusar orçamentos.');
            $this->redirect('/client/orcamentos');
        }

        $acao = $_POST['acao'] ?? '';
        $modoPagamento = ($_POST['modo_pagamento'] ?? 'depois') === 'agora' ? 'agora' : 'depois';
        $orcamentoModel = new OrcamentoModel();
        $ownerId = $this->ownerClientId();

        if (!in_array($acao, [OrcamentoModel::DECISION_APPROVE, OrcamentoModel::DECISION_REJECT], true)) {
            $resultado = ['ok' => false, 'code' => 'invalid', 'message' => 'Ação inválida para o orçamento.', 'budget' => null];
        } else {
            $orcamento = $orcamentoModel->getBudgetById($id);
            if (!$orcamento || (int)$orcamento['cliente_id'] !== $ownerId) {
                $resultado = ['ok' => false, 'code' => 'not_found', 'message' => 'Orçamento não encontrado.', 'budget' => null];
            } else {
                $motivo = $acao === OrcamentoModel::DECISION_REJECT
                    ? Security::sanitizeInput($_POST['motivo'] ?? '')
                    : null;
                $resultado = $orcamentoModel->decide($id, $acao, (int)$_SESSION['user_id'], $motivo);
            }
        }

        $redirectUrl = null;
        if (!empty($resultado['ok'])) {
            $orcAtual = $orcamentoModel->getBudgetById($id);
            if ($orcAtual) {
                $mpId = null;
                if ($acao === OrcamentoModel::DECISION_APPROVE && (float)$orcAtual['valor_total'] > 0) {
                    try {
                        $pagService = new PagamentoService();
                        $cob = $pagService->criarCobranca([
                            'cliente_id'  => $ownerId,
                            'origem_tipo' => 'orcamento',
                            'origem_id'   => (int)$id,
                            'descricao'   => 'Orçamento #' . (int)$id . ' — ' . ($orcAtual['titulo'] ?? 'Serviço'),
                            'valor'       => (float)$orcAtual['valor_total'],
                            'vencimento'  => date('Y-m-d', strtotime('+5 days')),
                        ]);
                        $mpId = (int)$cob['id'];
                        $pdo = Database::connection();
                        $upd = $pdo->prepare("UPDATE budgets SET mp_pagamento_id = :mp, pagar_depois = :pd WHERE id = :id");
                        $upd->bindValue(':mp', $mpId, PDO::PARAM_INT);
                        $upd->bindValue(':pd', $modoPagamento === 'depois' ? 1 : 0, PDO::PARAM_INT);
                        $upd->bindValue(':id', (int)$id, PDO::PARAM_INT);
                        $upd->execute();

                        if ($modoPagamento === 'agora') {
                            $redirectUrl = BASE_URL . '/m/pagamentos/pagar/' . $mpId;
                        }
                    } catch (\Throwable $e) {
                        error_log('[ClientController][responderOrcamento] Erro ao gerar cobrança: ' . $e->getMessage());
                    }
                }

                AdminMirrorNotifier::notifyAdmin(
                    'Orçamento #' . (int)$id . ' ' . ($acao === 'aprovar' ? 'APROVADO' : 'RECUSADO') . ' pelo Cliente',
                    [
                        'Orçamento'      => '#' . (int)$id . ' — ' . ($orcAtual['titulo'] ?? ''),
                        'Cliente'        => $orcAtual['cliente_nome'] ?? ('Cliente #' . $ownerId),
                        'Decisão'        => strtoupper($acao),
                        'Valor Total'    => 'R$ ' . number_format((float)$orcAtual['valor_total'], 2, ',', '.'),
                        'Pagamento'      => $acao === 'aprovar' ? ($modoPagamento === 'agora' ? 'Ir para Checkout Mercado Pago' : 'Pagar Depois (pendente)') : '-',
                        'Cobrança MP ID' => $mpId ? '#' . $mpId : '-',
                    ],
                    Env::appUrl('admin/editarOrcamento/' . (int)$id),
                    'Abrir Orçamento',
                    $acao === 'aprovar'
                );
            }
        }

        if ($this->isAjax()) {
            if ($redirectUrl) {
                $resultado['redirect_url'] = $redirectUrl;
            }
            $this->respondBudgetDecision($resultado);
        }

        $this->flashBudgetDecision($resultado);
        if ($redirectUrl) {
            header('Location: ' . $redirectUrl);
            exit;
        }
        $this->redirect('/client/orcamentos');
    }

    public function imprimirOrcamento($id) {
        $orcModel = new OrcamentoModel();
        $budget = $orcModel->getBudgetById((int)$id);
        if (!$budget || (int)$budget['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Orçamento não encontrado.');
        }
        $items = $orcModel->getBudgetItems((int)$id);
        $body = DocumentPrintService::buildOrcamentoBody($budget, $items);
        echo DocumentPrintService::renderDocumentHtml(
            'Proposta Comercial / Orçamento #' . (int)$id,
            'Emitido em ' . date('d/m/Y', strtotime((string)$budget['created_at'])) . ' · Cliente: ' . ($budget['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/client/pdfOrcamento/' . (int)$id,
            false,
            BASE_URL . '/client/orcamentos'
        );
        exit;
    }

    public function pdfOrcamento($id) {
        $orcModel = new OrcamentoModel();
        $budget = $orcModel->getBudgetById((int)$id);
        if (!$budget || (int)$budget['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Orçamento não encontrado.');
        }
        $items = $orcModel->getBudgetItems((int)$id);
        $body = DocumentPrintService::buildOrcamentoBody($budget, $items);
        DocumentPrintService::streamPdf(
            'Orcamento_' . (int)$id . '.pdf',
            'Proposta Comercial / Orçamento #' . (int)$id,
            'Emitido em ' . date('d/m/Y', strtotime((string)$budget['created_at'])) . ' · Cliente: ' . ($budget['cliente_nome'] ?? ''),
            $body
        );
    }

    public function imprimirInformacoes() {
        $clienteId = $this->ownerClientId();
        $cliente = (new UserModel())->getClientPublicProfile($clienteId);
        if (!$cliente) {
            http_response_code(404);
            exit('Perfil não encontrado.');
        }
        $body = DocumentPrintService::buildInformacoesAcessoBody($cliente, (string)($cliente['informacoes_cliente'] ?? ''));
        echo DocumentPrintService::renderDocumentHtml(
            'Informações, Senhas e Controles de Acesso',
            'Cliente: ' . ($cliente['nome'] ?? '') . ' · Emitido em ' . date('d/m/Y H:i'),
            $body,
            BASE_URL . '/client/pdfInformacoes',
            false,
            BASE_URL . '/client/perfil'
        );
        exit;
    }

    public function pdfInformacoes() {
        $clienteId = $this->ownerClientId();
        $cliente = (new UserModel())->getClientPublicProfile($clienteId);
        if (!$cliente) {
            http_response_code(404);
            exit('Perfil não encontrado.');
        }
        $body = DocumentPrintService::buildInformacoesAcessoBody($cliente, (string)($cliente['informacoes_cliente'] ?? ''));
        DocumentPrintService::streamPdf(
            'Informacoes_Controles_Acesso_' . $clienteId . '.pdf',
            'Informações, Senhas e Controles de Acesso',
            'Cliente: ' . ($cliente['nome'] ?? '') . ' · Emitido em ' . date('d/m/Y H:i'),
            $body
        );
    }

    // ==========================================
    // MÓDULO DE CHAMADOS
    // ==========================================

    public function chamados() {
        $clienteId = $this->ownerClientId();
        $chamadoModel = new ChamadoModel();
        $userModel = new UserModel();
        $meusChamados = $chamadoModel->getLatestByCliente($clienteId, 50);
        $clientePerfil = $userModel->getClientPublicProfile($clienteId);

        $this->view('client/chamados_list', [
            'title'              => 'Meus Chamados',
            'chamados'           => $meusChamados,
            'informacoesCliente' => trim((string)($clientePerfil['informacoes_cliente'] ?? '')),
        ]);
    }

    public function verChamado($id) {
        $chamadoModel = new ChamadoModel();
        $chamado = $chamadoModel->getById($id);

        if (!$chamado || (int)$chamado['cliente_id'] !== $this->ownerClientId()) {
            $this->redirect('/client/chamados');
            return;
        }

        $this->view('client/ver_chamado', [
            'title'      => 'Detalhes do Chamado #' . $chamado['id'],
            'chamado'    => $chamado,
            'csrf_token' => Security::generateCsrfToken(),
        ]);
    }

    public function imprimirChamado($id) {
        $chamado = (new ChamadoModel())->getById((int)$id);
        if (!$chamado || (int)$chamado['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Chamado não encontrado.');
        }
        $body = DocumentPrintService::buildChamadoBody($chamado);
        echo DocumentPrintService::renderDocumentHtml(
            'Relatório de Chamado #' . (int)$id,
            'Aberto em ' . date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) . ' · ' . ($chamado['tipo_servico'] ?? ''),
            $body,
            BASE_URL . '/client/pdfChamado/' . (int)$id,
            false,
            BASE_URL . '/client/verChamado/' . (int)$id
        );
        exit;
    }

    public function pdfChamado($id) {
        $chamado = (new ChamadoModel())->getById((int)$id);
        if (!$chamado || (int)$chamado['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Chamado não encontrado.');
        }
        $body = DocumentPrintService::buildChamadoBody($chamado);
        DocumentPrintService::streamPdf(
            'Chamado_' . (int)$id . '.pdf',
            'Relatório de Chamado #' . (int)$id,
            'Aberto em ' . date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) . ' · ' . ($chamado['tipo_servico'] ?? ''),
            $body
        );
    }

    public function responderChamado($id) {
        $this->requirePost();

        $acao = $_POST['acao'] ?? '';
        $chamadoModel = new ChamadoModel();
        $chamado = $chamadoModel->getById($id);

        if ($chamado && (int)$chamado['cliente_id'] === $this->ownerClientId()) {
            if ($acao === 'aprovar' && in_array($chamado['status'], ['aberto', 'andamento', 'em_analise'], true)) {
                Database::transaction(function () use ($chamadoModel, $id, $chamado) {
                    $dados = [
                        'tecnico_id'       => $chamado['tecnico_id'] ?? null,
                        'programador_id'   => $chamado['programador_id'] ?? null,
                        'engenheiro_id'    => $chamado['engenheiro_id'] ?? null,
                        'status'           => 'em_execucao',
                        'relatorio_final'  => $chamado['relatorio_final'] ?? '',
                        'valor_pecas'      => $chamado['valor_pecas'] ?? 0,
                        'valor_mao_obra'   => $chamado['valor_mao_obra'] ?? 0,
                        'valor_servico'    => $chamado['valor_servico'] ?? 0,
                        'forma_pagamento'  => $chamado['forma_pagamento'] ?? null,
                        'autorizado_por'   => 'sistema_cliente',
                        'data_autorizacao' => date('Y-m-d H:i:s'),
                    ];
                    $chamadoModel->atualizarChamadoAdmin($id, $dados);
                });
                AdminMirrorNotifier::notifyAdmin(
                    'Serviço do Chamado #' . (int)$id . ' Autorizado pelo Cliente',
                    [
                        'Chamado' => '#' . (int)$id,
                        'Cliente' => $chamado['cliente_nome'] ?? '-',
                        'Valor'   => 'R$ ' . number_format((float)($chamado['valor_servico'] ?? 0), 2, ',', '.'),
                    ],
                    Env::appUrl('admin/editarChamado/' . (int)$id),
                    'Abrir Chamado',
                    true
                );
                $this->flash('success', 'Serviço autorizado com sucesso.');
            }
        }

        $this->redirect('/client/verChamado/' . (int)$id);
    }

    public function novoChamado() {
        $configModel = new ConfigModel();
        $this->view('client/novo_chamado', [
            'title'           => 'Abertura de Chamado',
            'ativos'          => $configModel->getAssetsByClient($this->ownerClientId()),
            'selectedAssetId' => (int)($_GET['asset_id'] ?? 0),
            'csrf_token'      => Security::generateCsrfToken(),
        ]);
    }

    public function salvarChamado() {
        $this->requirePost();

        $ownerId = $this->ownerClientId();
        $assetId = !empty($_POST['asset_id']) ? (int)$_POST['asset_id'] : null;
        if ($assetId !== null) {
            $asset = (new ConfigModel())->getAssetById($assetId);
            if (!$asset || (int)$asset['cliente_id'] !== $ownerId) {
                $assetId = null;
            }
        }

        $dados = [
            'cliente_id'        => $ownerId,
            'asset_id'          => $assetId,
            'aberto_por_user_id'=> (int)$_SESSION['user_id'],
            'solicitante_nome'  => (string)($_SESSION['user_name'] ?? ''),
            'tipo_servico'      => Security::sanitizeInput($_POST['tipo_servico'] ?? ''),
            'descricao'         => Security::sanitizeInput($_POST['descricao'] ?? ''),
        ];

        if (empty($dados['tipo_servico']) || empty($dados['descricao'])) {
            $this->flash('error', 'Informe o tipo de serviço e a descrição do problema.');
            $this->redirect('/client/novoChamado');
        }

        $chamadoModel = new ChamadoModel();
        $ticketId = $chamadoModel->createTicket($dados);

        if ($ticketId) {
            if (!empty($_FILES['midias']['name'][0])) {
                $uploadResult = UploadHelper::processTicketMedia($_FILES['midias']);
                if (!empty($uploadResult['success'])) {
                    foreach ($uploadResult['success'] as $media) {
                        $chamadoModel->addMedia($ticketId, (int)$_SESSION['user_id'], $media['url'], $media['tipo']);
                    }
                }
            }

            AdminMirrorNotifier::notifyAdmin(
                'Novo Chamado Aberto #' . $ticketId . ' — ' . ($_SESSION['user_name'] ?? 'Cliente'),
                [
                    'Chamado'       => '#' . $ticketId,
                    'Aberto Por'    => $_SESSION['user_name'] ?? '-',
                    'Tipo Serviço'  => $dados['tipo_servico'],
                    'Patrimônio ID' => $assetId ? '#' . $assetId : 'Não vinculado',
                    'Descrição'     => mb_substr($dados['descricao'], 0, 300),
                ],
                Env::appUrl('admin/editarChamado/' . (int)$ticketId),
                'Abrir Chamado'
            );

            $this->flash('success', 'Chamado #' . $ticketId . ' aberto com sucesso!');
            $this->redirect('/client/chamados');
        } else {
            $this->flash('error', 'Não foi possível abrir o chamado.');
            $this->redirect('/client/novoChamado');
        }
    }

    // ==========================================
    // ENGENHARIA DE SOFTWARE (PROJETOS E LAUDOS)
    // ==========================================

    public function projetos() {
        $projetoModel = new ProjetoModel();
        $this->view('client/projetos_list', [
            'title'    => 'Engenharia de Software — Projetos e Laudos',
            'projetos' => $projetoModel->getProjetosByCliente($this->ownerClientId()),
        ]);
    }

    public function imprimirProjeto($id) {
        $projeto = (new ProjetoModel())->getProjetoById((int)$id);
        if (!$projeto || (int)$projeto['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Projeto não encontrado.');
        }
        $body = DocumentPrintService::buildProjetoBody($projeto);
        echo DocumentPrintService::renderDocumentHtml(
            'Relatório / Laudo de Engenharia de Software — ' . ($projeto['nome_projeto'] ?? ''),
            'Projeto #' . (int)$id . ' · Cliente: ' . ($projeto['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/client/pdfProjeto/' . (int)$id,
            false,
            BASE_URL . '/client/projetos'
        );
        exit;
    }

    public function pdfProjeto($id) {
        $projeto = (new ProjetoModel())->getProjetoById((int)$id);
        if (!$projeto || (int)$projeto['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Projeto não encontrado.');
        }
        $body = DocumentPrintService::buildProjetoBody($projeto);
        DocumentPrintService::streamPdf(
            'Projeto_Software_' . (int)$id . '.pdf',
            'Relatório / Laudo de Engenharia de Software — ' . ($projeto['nome_projeto'] ?? ''),
            'Projeto #' . (int)$id . ' · Cliente: ' . ($projeto['cliente_nome'] ?? ''),
            $body
        );
    }

    // ==========================================
    // SERVIÇOS AVULSOS (APROVAR + PAGAR / PAGAR DEPOIS + A4/PDF)
    // ==========================================

    public function servicosAvulsos() {
        $avulsoModel = new AvulsoServiceModel();
        $this->view('client/servicos_avulsos_list', [
            'title'       => 'Serviços Avulsos',
            'servicos'    => $avulsoModel->getServicesByClient($this->ownerClientId()),
            'podeAprovar' => AuthMiddleware::hasClientPermission('aprovar_orcamentos'),
            'csrf_token'  => Security::generateCsrfToken(),
        ]);
    }

    public function aprovarAvulso($id) {
        $this->requirePost();
        if (!AuthMiddleware::hasClientPermission('aprovar_orcamentos')) {
            $this->flash('error', 'Sua subconta não possui permissão para aprovar serviços.');
            $this->redirect('/client/servicosAvulsos');
        }

        $ownerId = $this->ownerClientId();
        $avulsoModel = new AvulsoServiceModel();
        $servico = $avulsoModel->getServiceById((int)$id);
        if (!$servico || (int)$servico['cliente_id'] !== $ownerId) {
            $this->flash('error', 'Serviço avulso não encontrado.');
            $this->redirect('/client/servicosAvulsos');
        }

        $modoPagamento = ($_POST['modo_pagamento'] ?? 'depois') === 'agora' ? 'agora' : 'depois';
        $mpId = !empty($servico['mp_pagamento_id']) ? (int)$servico['mp_pagamento_id'] : null;

        if ($mpId === null && (float)$servico['valor'] > 0) {
            try {
                $cob = (new PagamentoService())->criarCobranca([
                    'cliente_id'  => $ownerId,
                    'origem_tipo' => 'avulso',
                    'origem_id'   => (int)$id,
                    'descricao'   => 'Serviço Avulso #' . (int)$id . ' — ' . mb_substr((string)$servico['descricao'], 0, 90),
                    'valor'       => (float)$servico['valor'],
                    'vencimento'  => date('Y-m-d', strtotime('+5 days')),
                ]);
                $mpId = (int)$cob['id'];
            } catch (\Throwable $e) {
                error_log('[ClientController][aprovarAvulso] ' . $e->getMessage());
            }
        }

        $pdo = Database::connection();
        $upd = $pdo->prepare("UPDATE avulso_services SET aprovado_em = COALESCE(aprovado_em, NOW()), pagar_depois = :pd, mp_pagamento_id = COALESCE(mp_pagamento_id, :mp) WHERE id = :id");
        $upd->bindValue(':pd', $modoPagamento === 'depois' ? 1 : 0, PDO::PARAM_INT);
        $upd->bindValue(':mp', $mpId, $mpId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $upd->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $upd->execute();

        AdminMirrorNotifier::notifyAdmin(
            'Serviço Avulso #' . (int)$id . ' Aprovado pelo Cliente',
            [
                'Serviço'   => '#' . (int)$id,
                'Cliente'   => $servico['cliente_nome'] ?? '-',
                'Descrição' => $servico['descricao'],
                'Valor'     => 'R$ ' . number_format((float)$servico['valor'], 2, ',', '.'),
                'Pagamento' => $modoPagamento === 'agora' ? 'Checkout Mercado Pago' : 'Pagar Depois',
            ],
            Env::appUrl('admin/servicosAvulsos'),
            'Ver Serviços Avulsos',
            true
        );

        if ($modoPagamento === 'agora' && $mpId) {
            $this->redirect('/m/pagamentos/pagar/' . $mpId);
        }

        $this->flash('success', 'Serviço avulso aprovado! A pendência financeira ficou disponível em Meus Pagamentos.');
        $this->redirect('/client/servicosAvulsos');
    }

    public function imprimirAvulso($id) {
        $servico = (new AvulsoServiceModel())->getServiceById((int)$id);
        if (!$servico || (int)$servico['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Serviço avulso não encontrado.');
        }
        $body = DocumentPrintService::buildServicoAvulsoBody($servico);
        echo DocumentPrintService::renderDocumentHtml(
            'Serviço Avulso #' . (int)$id,
            'Data: ' . date('d/m/Y', strtotime((string)$servico['data_servico'])) . ' · Cliente: ' . ($servico['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/client/pdfAvulso/' . (int)$id,
            false,
            BASE_URL . '/client/servicosAvulsos'
        );
        exit;
    }

    public function pdfAvulso($id) {
        $servico = (new AvulsoServiceModel())->getServiceById((int)$id);
        if (!$servico || (int)$servico['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Serviço avulso não encontrado.');
        }
        $body = DocumentPrintService::buildServicoAvulsoBody($servico);
        DocumentPrintService::streamPdf(
            'Servico_Avulso_' . (int)$id . '.pdf',
            'Serviço Avulso #' . (int)$id,
            'Data: ' . date('d/m/Y', strtotime((string)$servico['data_servico'])) . ' · Cliente: ' . ($servico['cliente_nome'] ?? ''),
            $body
        );
    }

    // ==========================================
    // MÓDULO FINANCEIRO (CONTRATOS, QUITAÇÃO MENSAL E NOTAS FISCAIS)
    // ==========================================

    public function contratos() {
        $ownerId = $this->ownerClientId();
        $financeiroModel = new FinanceiroModel();
        $contratos = $financeiroModel->getContratosByCliente($ownerId);
        $notas = $financeiroModel->getNotasByCliente($ownerId);

        // Status da mensalidade do mês atual para cada contrato
        $pdo = Database::connection();
        $comp = date('Y-m');
        $cobrancasMes = [];
        $stmt = $pdo->prepare("SELECT id, origem_id, status, vencimento FROM mp_pagamentos WHERE cliente_id = :cid AND origem_tipo = 'contrato' AND competencia = :comp");
        $stmt->bindValue(':cid', $ownerId, PDO::PARAM_INT);
        $stmt->bindValue(':comp', $comp);
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $cobrancasMes[(int)$row['origem_id']] = $row;
        }

        $this->view('client/contratos_list', [
            'title'        => 'Meus Contratos',
            'contratos'    => $contratos,
            'notas'        => $notas,
            'cobrancasMes' => $cobrancasMes,
            'competencia'  => $comp,
            'csrf_token'   => Security::generateCsrfToken(),
        ]);
    }

    public function pagarContrato($id) {
        $this->requirePost();
        $ownerId = $this->ownerClientId();
        $contrato = (new FinanceiroModel())->getContratoById((int)$id);
        if (!$contrato || (int)$contrato['cliente_id'] !== $ownerId) {
            $this->flash('error', 'Contrato não encontrado.');
            $this->redirect('/client/contratos');
        }

        try {
            $cob = (new PagamentoService())->obterOuCriarCobrancaContratoMes($contrato, date('Y-m'));
            $this->redirect('/m/pagamentos/pagar/' . (int)$cob['id']);
        } catch (\Throwable $e) {
            $this->flash('error', 'Erro ao abrir pagamento da mensalidade: ' . $e->getMessage());
            $this->redirect('/client/contratos');
        }
    }

    public function imprimirContrato($id) {
        $contrato = (new FinanceiroModel())->getContratoById((int)$id);
        if (!$contrato || (int)$contrato['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Contrato não encontrado.');
        }
        $body = DocumentPrintService::buildContratoBody($contrato);
        echo DocumentPrintService::renderDocumentHtml(
            'Contrato de Prestação de Serviços #' . (int)$id,
            'Vigência: ' . date('d/m/Y', strtotime((string)$contrato['data_inicio'])) . ' a ' . date('d/m/Y', strtotime((string)$contrato['data_validade'])),
            $body,
            BASE_URL . '/client/pdfContrato/' . (int)$id,
            false,
            BASE_URL . '/client/contratos'
        );
        exit;
    }

    public function pdfContrato($id) {
        $contrato = (new FinanceiroModel())->getContratoById((int)$id);
        if (!$contrato || (int)$contrato['cliente_id'] !== $this->ownerClientId()) {
            http_response_code(404);
            exit('Contrato não encontrado.');
        }
        $body = DocumentPrintService::buildContratoBody($contrato);
        DocumentPrintService::streamPdf(
            'Contrato_' . (int)$id . '.pdf',
            'Contrato de Prestação de Serviços #' . (int)$id,
            'Vigência: ' . date('d/m/Y', strtotime((string)$contrato['data_inicio'])) . ' a ' . date('d/m/Y', strtotime((string)$contrato['data_validade'])),
            $body
        );
    }

    public function notas() {
        $financeiroModel = new FinanceiroModel();
        $this->view('client/notas_list', [
            'title' => 'Minhas Notas Fiscais (PDF / XML)',
            'notas' => $financeiroModel->getNotasByCliente($this->ownerClientId()),
        ]);
    }

    // ==========================================
    // MÓDULO DE PATRIMÔNIO (CRUD COMPLETO DO CLIENTE)
    // ==========================================

    public function patrimonio() {
        $ownerId = $this->ownerClientId();
        $configModel = new ConfigModel();
        $ativos = $configModel->getAssetsByClient($ownerId);

        $editAtivo = null;
        if (!empty($_GET['editar'])) {
            $cand = $configModel->getAssetById((int)$_GET['editar']);
            if ($cand && (int)$cand['cliente_id'] === $ownerId) {
                $editAtivo = $cand;
            }
        }

        $this->view('client/patrimonio_list', [
            'title'      => 'Meu Patrimônio e Equipamentos',
            'ativos'     => $ativos,
            'editAtivo'  => $editAtivo,
            'csrf_token' => Security::generateCsrfToken(),
        ]);
    }

    public function salvarPatrimonio() {
        $this->requirePost();
        if (!AuthMiddleware::hasClientPermission('gerenciar_patrimonio')) {
            $this->flash('error', 'Sua subconta não possui permissão para cadastrar patrimônio.');
            $this->redirect('/client/patrimonio');
        }

        $dados = [
            'cliente_id'        => $this->ownerClientId(),
            'fornecedor_id'     => null,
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

        if ($dados['nome_equipamento'] === '') {
            $this->flash('error', 'Informe o nome/descrição do equipamento.');
            $this->redirect('/client/patrimonio');
        }

        (new ConfigModel())->createAsset($dados);
        $this->flash('success', 'Equipamento cadastrado no seu patrimônio com sucesso!');
        $this->redirect('/client/patrimonio');
    }

    public function atualizarPatrimonio($id) {
        $this->requirePost();
        $ownerId = $this->ownerClientId();
        $configModel = new ConfigModel();
        $existing = $configModel->getAssetById((int)$id);
        if (!$existing || (int)$existing['cliente_id'] !== $ownerId) {
            $this->flash('error', 'Equipamento não encontrado.');
            $this->redirect('/client/patrimonio');
        }

        $dados = [
            'cliente_id'        => $ownerId,
            'fornecedor_id'     => $existing['fornecedor_id'] ?? null,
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

        $configModel->updateAsset((int)$id, $dados);
        $this->flash('success', 'Equipamento atualizado com sucesso!');
        $this->redirect('/client/patrimonio');
    }

    public function excluirPatrimonio($id) {
        $this->requirePost();
        $ownerId = $this->ownerClientId();
        $configModel = new ConfigModel();
        $existing = $configModel->getAssetById((int)$id);
        if ($existing && (int)$existing['cliente_id'] === $ownerId) {
            $configModel->deleteAsset((int)$id);
            $this->flash('success', 'Equipamento removido do seu patrimônio.');
        }
        $this->redirect('/client/patrimonio');
    }
}
