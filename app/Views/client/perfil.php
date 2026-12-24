<?php require_once APP_PATH . '/Views/layout/header.php'; ?>
<?php
use app\Helpers\Security;

$perfil = $perfil ?? [];
$informacoesCliente = $informacoesCliente ?? '';
$csrf = Security::esc($csrf_token ?? Security::generateCsrfToken());
$isPJ = strtoupper((string)($perfil['tipo_pessoa'] ?? '')) === 'PJ' || strlen(preg_replace('/\D+/', '', (string)($perfil['cpf_cnpj'] ?? ''))) > 11;
$isSubaccount = \Config\AuthMiddleware::isSubaccount();
$enderecoPartes = array_filter([
    $perfil['logradouro'] ?? '',
    !empty($perfil['numero']) ? 'nº ' . $perfil['numero'] : '',
    $perfil['complemento'] ?? '',
    $perfil['bairro'] ?? '',
    trim(($perfil['cidade'] ?? '') . (!empty($perfil['estado']) ? ' - ' . strtoupper((string)$perfil['estado']) : '')),
    !empty($perfil['cep']) ? 'CEP ' . $perfil['cep'] : '',
]);
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Meu Perfil</h2>
            <p class="text-sm text-gray-500">Seus dados fiscais, informações compartilhadas pela DevSolutio e segurança de acesso.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($isPJ && !$isSubaccount): ?>
            <a href="<?= BASE_URL ?>/client/equipe" class="px-4 py-2 bg-purple-600 text-white rounded-lg text-sm font-medium shadow hover:bg-purple-700 transition-colors">
                <i class="fas fa-users-cog mr-1"></i> Funcionários da Empresa (CNPJ)
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/client/chamados" class="px-4 py-2 bg-corpBlue-600 text-white rounded-lg text-sm font-medium shadow hover:bg-corpBlue-700 transition-colors">
                <i class="fas fa-ticket-alt mr-1"></i> Meus Chamados (<?= (int)($totalChamados ?? 0) ?>)
            </a>
        </div>
    </div>

    <!-- Informações Pertinentes ao Cliente (Uso Externo definido pela DevSolutio) -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl shadow-sm p-5 sm:p-6 min-w-0">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div class="flex items-start sm:items-center gap-3 min-w-0">
                <div class="w-10 h-10 shrink-0 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-sm">
                    <i class="fas fa-key"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base sm:text-lg font-bold text-blue-950 leading-snug">Informações, Senhas e Controles de Acesso</h3>
                    <p class="text-xs text-blue-700">Dados confidenciais compartilhados, credenciais de acesso, orientações e avisos da equipe DevSolutio.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="<?= BASE_URL ?>/client/imprimirInformacoes" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                    <i class="fas fa-print mr-1.5"></i> Imprimir (A4)
                </a>
                <a href="<?= BASE_URL ?>/client/pdfInformacoes" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                    <i class="fas fa-file-pdf mr-1.5"></i> Baixar em PDF
                </a>
            </div>
        </div>

        <?php if ($informacoesCliente !== ''): ?>
            <div class="bg-white border border-blue-100 rounded-lg p-4 sm:p-5 text-sm text-gray-800 leading-relaxed shadow-sm rich-content max-w-full overflow-x-auto"><?= Security::renderRichHtml($informacoesCliente) ?></div>
        <?php else: ?>
            <div class="bg-white/80 border border-dashed border-blue-200 rounded-lg p-5 text-sm text-gray-500 text-center">
                <i class="fas fa-info-circle text-blue-400 mr-1"></i>
                Nenhuma informação ou controle de acesso foi registrado pela DevSolutio no seu perfil até o momento.
            </div>
        <?php endif; ?>
    </div>

    <!-- Dados Cadastrais / Fiscais -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-base font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-id-card text-corpBlue-600"></i>
            Dados Cadastrais e Fiscais (Nota Fiscal)
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100 md:col-span-2">
                <span class="block text-xs font-semibold uppercase text-gray-400">Nome / Razão Social</span>
                <span class="font-semibold text-gray-900 mt-1 block"><?= Security::esc($perfil['nome'] ?? ($_SESSION['user_name'] ?? '-')) ?></span>
                <?php if (!empty($perfil['nome_fantasia'])): ?>
                    <span class="text-xs text-gray-500">Fantasia: <?= Security::esc($perfil['nome_fantasia']) ?></span>
                <?php endif; ?>
            </div>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">CPF / CNPJ (<?= $isPJ ? 'PJ' : 'PF' ?>)</span>
                <span class="font-mono font-medium text-gray-800 mt-1 block"><?= Security::esc($perfil['cpf_cnpj'] ?? '-') ?></span>
            </div>
            <?php if ($isPJ): ?>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Inscrição Estadual (IE)</span>
                <span class="text-gray-800 mt-1 block"><?= !empty($perfil['ie_isento']) ? 'Isento' : Security::esc($perfil['inscricao_estadual'] ?: 'Não informada') ?></span>
            </div>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Inscrição Municipal (IM)</span>
                <span class="text-gray-800 mt-1 block"><?= !empty($perfil['im_isento']) ? 'Isento' : Security::esc($perfil['inscricao_municipal'] ?: 'Não informada') ?></span>
            </div>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Regime Tributário</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc($perfil['regime_tributario'] ?: 'Não informado') ?></span>
            </div>
            <?php endif; ?>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">E-mail Principal</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc($perfil['email'] ?: 'Não informado') ?></span>
            </div>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">E-mail Financeiro</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc($perfil['email_financeiro'] ?: 'Mesmo do principal') ?></span>
            </div>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Telefone / WhatsApp</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc($perfil['telefone'] ?: 'Não informado') ?></span>
            </div>
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100 md:col-span-3">
                <span class="block text-xs font-semibold uppercase text-gray-400">Endereço Fiscal</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc(!empty($enderecoPartes) ? implode(', ', $enderecoPartes) : 'Não informado') ?></span>
            </div>
        </div>
    </div>

    <!-- Alteração de Senha (Primeiro Acesso / Segurança) -->
    <div id="trocar-senha" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-base font-bold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fas fa-lock text-amber-600"></i> Alterar Minha Senha de Acesso
        </h3>
        <p class="text-xs text-gray-500 mb-4">Recomendado no primeiro acesso caso ainda esteja usando o CPF/CNPJ como senha inicial.</p>
        <form action="<?= BASE_URL ?>/client/alterarSenha" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Senha Atual *</label>
                <input type="password" name="senha_atual" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Nova Senha (mín. 6 caracteres) *</label>
                <input type="password" name="nova_senha" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="flex gap-2 items-end">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Confirmar Nova Senha *</label>
                    <input type="password" name="confirmar_senha" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <button type="submit" class="px-4 py-2 bg-corpBlue-600 hover:bg-corpBlue-700 text-white rounded-lg text-xs font-bold shadow h-[38px]">
                    Salvar
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
