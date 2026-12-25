<?php
namespace app\Controllers;

use app\Models\UserModel;
use app\Helpers\Security;

class AuthController extends Controller {

    public function index() {
        // Se já estiver logado, redireciona para o dashboard correto
        if (isset($_SESSION['user_id'])) {
            $this->redirectDashboard($_SESSION['user_type']);
        }
        
        $this->view('auth/login', [
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function login() {
        $this->requirePost();
        \Config\SchemaMigrator::ensureIfNeeded();

        if (\Config\AuthMiddleware::isLoginRateLimited()) {
            $this->view('auth/login', [
                'csrf_token' => Security::generateCsrfToken(),
                'error' => 'Muitas tentativas de login. Aguarde alguns minutos e tente novamente.'
            ]);
            return;
        }

        $identificador = trim((string)($_POST['cpf_cnpj'] ?? ''));
        $senha = (string)($_POST['senha'] ?? '');

        $userModel = new UserModel();
        $user = $userModel->findByLoginIdentifier($identificador);

        if ($user && password_verify($senha, (string)$user['senha'])) {
            if (array_key_exists('ativo', $user) && (int)$user['ativo'] === 0) {
                $this->view('auth/login', [
                    'csrf_token' => Security::generateCsrfToken(),
                    'error' => 'Esta conta encontra-se inativa. Entre em contato com o suporte DevSolutio.'
                ]);
                return;
            }

            // Se for subconta de CNPJ, valida se a empresa matriz está ativa
            $parentId = (int)($user['parent_client_id'] ?? 0);
            if ($parentId > 0) {
                $parent = $userModel->getUserById($parentId);
                if (!$parent || !empty($parent['deleted_at']) || (isset($parent['ativo']) && (int)$parent['ativo'] === 0)) {
                    $this->view('auth/login', [
                        'csrf_token' => Security::generateCsrfToken(),
                        'error' => 'A conta principal desta empresa encontra-se inativa. Contate a DevSolutio.'
                    ]);
                    return;
                }
            }

            \Config\AuthMiddleware::clearFailedLogins();

            // Rehash transparente para Argon2id se a senha ainda usar algoritmo antigo
            if (Security::passwordNeedsRehash($user['senha'])) {
                $userModel->updatePasswordHash($user['id'], Security::hashPassword($senha));
            }

            // Prevenção de Fixation de Sessão e rotação de CSRF
            session_regenerate_id(true);
            Security::rotateCsrfToken();

            $docDigits = \app\Helpers\DocumentValidator::onlyDigits((string)($user['cpf_cnpj'] ?? ''));
            $isDefaultPass = ($docDigits !== '' && $senha === $docDigits);

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['nome'];
            $_SESSION['user_type'] = $user['perfil'];
            $_SESSION['parent_client_id'] = $parentId > 0 ? $parentId : null;
            $subPerms = json_decode((string)($user['subconta_permissoes'] ?? '[]'), true);
            $_SESSION['subconta_permissoes'] = is_array($subPerms) ? $subPerms : [];
            $_SESSION['forcar_troca_senha'] = !empty($user['forcar_troca_senha']) || $isDefaultPass;

            $this->redirectDashboard($user['perfil']);
        } else {
            \Config\AuthMiddleware::recordFailedLogin();
            $this->view('auth/login', [
                'csrf_token' => Security::generateCsrfToken(),
                'error' => 'CPF/CNPJ, e-mail ou senha incorretos.'
            ]);
        }
    }

    public function register() {
        $this->requirePost();
        \Config\SchemaMigrator::ensureIfNeeded();

        $cpfCnpjRaw = Security::sanitizeInput($_POST['reg_cpf_cnpj'] ?? '');
        $tipoPessoa = strtoupper(Security::sanitizeInput($_POST['reg_tipo_pessoa'] ?? ''));
        if (!in_array($tipoPessoa, ['PF', 'PJ'], true)) {
            $tipoPessoa = \app\Helpers\DocumentValidator::detectTipoPessoa($cpfCnpjRaw);
        }

        $dados = [
            'tipo_pessoa'         => $tipoPessoa,
            'cpf_cnpj'            => \app\Helpers\DocumentValidator::formatCpfCnpj($cpfCnpjRaw),
            'nome'                => Security::sanitizeInput($_POST['reg_nome'] ?? ''),
            'nome_fantasia'       => Security::sanitizeInput($_POST['reg_nome_fantasia'] ?? ''),
            'responsavel_nome'    => Security::sanitizeInput($_POST['reg_responsavel_nome'] ?? ''),
            'inscricao_estadual'  => Security::sanitizeInput($_POST['reg_ie'] ?? ''),
            'ie_isento'           => !empty($_POST['reg_ie_isento']) ? 1 : 0,
            'inscricao_municipal' => Security::sanitizeInput($_POST['reg_im'] ?? ''),
            'im_isento'           => !empty($_POST['reg_im_isento']) ? 1 : 0,
            'regime_tributario'   => Security::sanitizeInput($_POST['reg_regime_tributario'] ?? ''),
            'email'               => Security::sanitizeInput($_POST['reg_email'] ?? ''),
            'email_financeiro'    => Security::sanitizeInput($_POST['reg_email_financeiro'] ?? ''),
            'telefone'            => Security::sanitizeInput($_POST['reg_telefone'] ?? ''),
            'cep'                 => Security::sanitizeInput($_POST['reg_cep'] ?? ''),
            'logradouro'          => Security::sanitizeInput($_POST['reg_logradouro'] ?? ''),
            'numero'              => Security::sanitizeInput($_POST['reg_numero'] ?? ''),
            'complemento'         => Security::sanitizeInput($_POST['reg_complemento'] ?? ''),
            'bairro'              => Security::sanitizeInput($_POST['reg_bairro'] ?? ''),
            'cidade'              => Security::sanitizeInput($_POST['reg_cidade'] ?? ''),
            'estado'              => strtoupper(Security::sanitizeInput($_POST['reg_estado'] ?? '')),
            'forcar_troca_senha'  => 0,
        ];

        $senha = (string)($_POST['reg_senha'] ?? '');

        $renderError = function (string $msg) use ($dados) {
            $this->view('auth/login', [
                'csrf_token' => Security::generateCsrfToken(),
                'error'      => $msg,
                'activeTab'  => 'register',
                'oldReg'     => $dados,
            ]);
        };

        if ($dados['cpf_cnpj'] === '' || $dados['nome'] === '' || $dados['email'] === '' || $senha === '' || $dados['cep'] === '' || $dados['logradouro'] === '' || $dados['cidade'] === '' || $dados['estado'] === '') {
            $renderError('Preencha todos os campos obrigatórios (incluindo dados fiscais e endereço completo para Nota Fiscal).');
            return;
        }

        if (!\app\Helpers\DocumentValidator::isValidCpfOrCnpj($cpfCnpjRaw)) {
            $renderError('O CPF ou CNPJ informado é inválido. Verifique os dígitos e tente novamente.');
            return;
        }

        if (strlen($senha) < 6) {
            $renderError('A senha deve ter pelo menos 6 caracteres.');
            return;
        }

        if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
            $renderError('Informe um e-mail principal válido.');
            return;
        }

        if ($dados['email_financeiro'] !== '' && !filter_var($dados['email_financeiro'], FILTER_VALIDATE_EMAIL)) {
            $renderError('O e-mail financeiro informado é inválido.');
            return;
        }

        $dados['senha_hash'] = Security::hashPassword($senha);
        $userModel = new UserModel();

        if ($userModel->getUserByCpfCnpj($dados['cpf_cnpj']) || $userModel->getUserByEmail($dados['email'])) {
            $renderError('Este CPF/CNPJ ou e-mail já está cadastrado no sistema.');
            return;
        }

        $newId = $userModel->createUser($dados);
        if ($newId) {
            // Espelhamento automático para cristiammatos@icloud.com
            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Novo Cliente Cadastrado (Autocadastro Portal)',
                [
                    'Tipo'             => $dados['tipo_pessoa'],
                    'Nome / Razão'     => $dados['nome'] . ($dados['nome_fantasia'] ? ' (' . $dados['nome_fantasia'] . ')' : ''),
                    'CPF / CNPJ'       => $dados['cpf_cnpj'],
                    'E-mail'           => $dados['email'] . ($dados['email_financeiro'] ? ' | Fin: ' . $dados['email_financeiro'] : ''),
                    'Telefone'         => $dados['telefone'] ?: '-',
                    'Cidade / UF'      => $dados['cidade'] . '/' . $dados['estado'] . ' (CEP ' . $dados['cep'] . ')',
                    'Regime / IE / IM' => ($dados['regime_tributario'] ?: '-') . ' | IE: ' . ($dados['ie_isento'] ? 'Isento' : ($dados['inscricao_estadual'] ?: '-')) . ' | IM: ' . ($dados['im_isento'] ? 'Isento' : ($dados['inscricao_municipal'] ?: '-')),
                ],
                \Config\Env::appUrl('admin/editarCliente/' . (int)$newId),
                'Ver Cadastro do Cliente'
            );

            $user = $userModel->getUserById($newId);
            session_regenerate_id(true);
            Security::rotateCsrfToken();
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['nome'];
            $_SESSION['user_type'] = $user['perfil'];
            $_SESSION['parent_client_id'] = null;
            $_SESSION['subconta_permissoes'] = [];
            $_SESSION['forcar_troca_senha'] = false;

            $this->redirectDashboard($user['perfil']);
        } else {
            $renderError('Erro ao realizar cadastro. Tente novamente.');
        }
    }

    public function logout() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->requirePost();
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool)($params['secure'] ?? false),
                (bool)($params['httponly'] ?? true)
            );
        }
        session_destroy();
        $this->redirect('/auth');
    }

    // ==================== Budget Approval via Link ====================
    public function autorizarOrcamento($token = '') {
        $orcamentoModel = new \app\Models\OrcamentoModel();
        $budget = $orcamentoModel->getBudgetByToken($token);

        if (!$budget) {
            $this->view('auth/erro', [
                'titulo' => 'Link Inválido',
                'mensagem' => 'O link de autorização do orçamento é inválido ou expirou.'
            ]);
            return;
        }

        // Atualiza o status caso a validade tenha vencido desde a última visita.
        if ($budget['status'] === 'pendente' && !empty($budget['data_validade']) && $budget['data_validade'] < date('Y-m-d')) {
            $orcamentoModel->checkExpiredBudgets();
            $budget = $orcamentoModel->getBudgetByToken($token);
        }

        $this->view('auth/autorizar_orcamento', [
            'budget' => $budget,
            'items' => $orcamentoModel->getBudgetItems($budget['id']),
            'csrf_token' => Security::generateCsrfToken()
        ]);
    }

    public function imprimirOrcamento($token = '') {
        $orcamentoModel = new \app\Models\OrcamentoModel();
        $budget = $orcamentoModel->getBudgetByToken($token);
        if (!$budget) {
            http_response_code(404);
            exit('Orçamento não encontrado.');
        }
        $items = $orcamentoModel->getBudgetItems($budget['id']);
        $body = \app\Services\DocumentPrintService::buildOrcamentoBody($budget, $items);
        echo \app\Services\DocumentPrintService::renderDocumentHtml(
            'Proposta Comercial / Orçamento #' . (int)$budget['id'],
            'Emitido em ' . date('d/m/Y', strtotime((string)$budget['created_at'])) . ' · Cliente: ' . ($budget['cliente_nome'] ?? ''),
            $body,
            BASE_URL . '/auth/pdfOrcamento/' . rawurlencode($token),
            false,
            BASE_URL . '/auth/autorizarOrcamento/' . rawurlencode($token)
        );
        exit;
    }

    public function pdfOrcamento($token = '') {
        $orcamentoModel = new \app\Models\OrcamentoModel();
        $budget = $orcamentoModel->getBudgetByToken($token);
        if (!$budget) {
            http_response_code(404);
            exit('Orçamento não encontrado.');
        }
        $items = $orcamentoModel->getBudgetItems($budget['id']);
        $body = \app\Services\DocumentPrintService::buildOrcamentoBody($budget, $items);
        \app\Services\DocumentPrintService::streamPdf(
            'Orcamento_' . (int)$budget['id'] . '.pdf',
            'Proposta Comercial / Orçamento #' . (int)$budget['id'],
            'Emitido em ' . date('d/m/Y', strtotime((string)$budget['created_at'])) . ' · Cliente: ' . ($budget['cliente_nome'] ?? ''),
            $body
        );
    }

    public function aprovarOrcamento() {
        $this->decidirPorToken(\app\Models\OrcamentoModel::DECISION_APPROVE);
    }

    public function rejeitarOrcamento() {
        $this->decidirPorToken(\app\Models\OrcamentoModel::DECISION_REJECT);
    }

    private function decidirPorToken($decision) {
        $this->requirePost();

        $token = (string)($_POST['token'] ?? '');
        $modoPagamento = ($_POST['modo_pagamento'] ?? 'depois') === 'agora' ? 'agora' : 'depois';
        $orcamentoModel = new \app\Models\OrcamentoModel();
        $budget = $orcamentoModel->getBudgetByToken($token);

        if (!$budget) {
            $resultado = ['ok' => false, 'code' => 'not_found', 'message' => 'O link de autorização do orçamento é inválido.', 'budget' => null];
        } else {
            $motivo = $decision === \app\Models\OrcamentoModel::DECISION_REJECT
                ? Security::sanitizeInput($_POST['motivo'] ?? '')
                : null;
            $resultado = $orcamentoModel->decide($budget['id'], $decision, $budget['cliente_id'], $motivo);
        }

        $mpId = null;
        if (!empty($resultado['ok']) && $budget) {
            $aprovado = $decision === \app\Models\OrcamentoModel::DECISION_APPROVE;
            if ($aprovado && (float)$budget['valor_total'] > 0) {
                try {
                    $cob = (new \Modules\Pagamentos\Services\PagamentoService())->criarCobranca([
                        'cliente_id'  => (int)$budget['cliente_id'],
                        'origem_tipo' => 'orcamento',
                        'origem_id'   => (int)$budget['id'],
                        'descricao'   => 'Orçamento #' . (int)$budget['id'] . ' — ' . ($budget['titulo'] ?? 'Serviço'),
                        'valor'       => (float)$budget['valor_total'],
                        'vencimento'  => date('Y-m-d', strtotime('+5 days')),
                    ]);
                    $mpId = (int)$cob['id'];
                    $pdo = \Config\Database::connection();
                    $upd = $pdo->prepare("UPDATE budgets SET mp_pagamento_id = :mp, pagar_depois = :pd WHERE id = :id");
                    $upd->bindValue(':mp', $mpId, \PDO::PARAM_INT);
                    $upd->bindValue(':pd', $modoPagamento === 'depois' ? 1 : 0, \PDO::PARAM_INT);
                    $upd->bindValue(':id', (int)$budget['id'], \PDO::PARAM_INT);
                    $upd->execute();
                } catch (\Throwable $e) {
                    error_log('[AuthController][decidirPorToken] ' . $e->getMessage());
                }
            }

            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'Orçamento #' . (int)$budget['id'] . ' ' . ($aprovado ? 'APROVADO' : 'REJEITADO') . ' via Link Público',
                [
                    'Orçamento'  => '#' . (int)$budget['id'] . ' — ' . ($budget['titulo'] ?? ''),
                    'Cliente'    => $budget['cliente_nome'] ?? '-',
                    'Decisão'    => $aprovado ? 'APROVADO' : 'REJEITADO',
                    'Valor'      => 'R$ ' . number_format((float)$budget['valor_total'], 2, ',', '.'),
                    'Pagamento'  => $aprovado ? ($modoPagamento === 'agora' ? 'Pagar Agora (Portal/Mercado Pago)' : 'Pagar Depois') : '-',
                ],
                \Config\Env::appUrl('admin/editarOrcamento/' . (int)$budget['id']),
                'Abrir Orçamento',
                $aprovado
            );
        }

        if ($this->isAjax()) {
            $this->respondBudgetDecision($resultado);
        }

        if ($resultado['ok']) {
            $aprovado = $decision === \app\Models\OrcamentoModel::DECISION_APPROVE;
            if ($aprovado && $modoPagamento === 'agora' && $mpId) {
                if (isset($_SESSION['user_id']) && ($_SESSION['user_type'] ?? '') === 'cliente') {
                    header('Location: ' . BASE_URL . '/m/pagamentos/pagar/' . $mpId);
                    exit;
                }
                $this->view('auth/sucesso', [
                    'titulo' => 'Orçamento Aprovado — Pagar Agora',
                    'mensagem' => 'O orçamento #' . $budget['id'] . ' foi aprovado e sua cobrança #' . $mpId . ' já está pronta! Acesse o Portal do Cliente (com seu CPF/CNPJ) para pagar via Pix ou Cartão de Crédito.',
                    'tipo' => 'sucesso'
                ]);
                return;
            }
            $this->view('auth/sucesso', [
                'titulo' => $aprovado ? 'Orçamento Aprovado' : 'Orçamento Rejeitado',
                'mensagem' => $aprovado
                    ? 'O orçamento #' . $budget['id'] . ' foi aprovado com opção "Pagar Depois"! A pendência financeira ficou registrada e nossa equipe entrará em contato.'
                    : 'O orçamento #' . $budget['id'] . ' foi rejeitado. O responsável será notificado.',
                'tipo' => $aprovado ? 'sucesso' : 'rejeicao'
            ]);
            return;
        }

        $this->view('auth/erro', [
            'titulo' => $decision === \app\Models\OrcamentoModel::DECISION_APPROVE ? 'Não foi possível aprovar' : 'Não foi possível rejeitar',
            'mensagem' => $resultado['message']
        ]);
    }

    /**
     * Endpoint JSON para preenchimento automático de dados cadastrais por CNPJ.
     * Acessível no autocadastro (/auth) e em todos os formulários internos do sistema.
     */
    public function consultarCnpj($cnpj = '') {
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');

        // Rate limit simples por sessão (máx. 30 consultas por minuto)
        $now = time();
        $hits = array_values(array_filter(
            (array)($_SESSION['_cnpj_lookup_hits'] ?? []),
            static fn($ts) => is_int($ts) && ($now - $ts) < 60
        ));
        if (count($hits) >= 30) {
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'message' => 'Muitas consultas de CNPJ em sequência. Aguarde alguns segundos.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $hits[] = $now;
        $_SESSION['_cnpj_lookup_hits'] = $hits;

        $cnpjInput = trim((string)$cnpj);
        if ($cnpjInput === '') {
            $cnpjInput = trim((string)($_GET['cnpj'] ?? ''));
        }

        $service = new \app\Services\CnpjLookupService();
        $res = $service->consultar($cnpjInput);

        http_response_code($res['status']);
        echo json_encode([
            'success' => $res['ok'],
            'message' => $res['message'],
            'data'    => $res['data'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function redirectDashboard($type) {
        switch ($type) {
            case 'superadmin':
            case 'admin':
                $this->redirect('/admin');
                break;
            case 'engenheiro':
            case 'tecnico':
                $this->redirect('/tech');
                break;
            default: // cliente
                $this->redirect('/client');
                break;
        }
    }
}
