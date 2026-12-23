<?php require_once APP_PATH . '/Views/layout/header.php'; ?>
<?php
use app\Helpers\Security;

$perfil = $perfil ?? [];
$informacoesCliente = $informacoesCliente ?? '';
$enderecoPartes = array_filter([
    $perfil['logradouro'] ?? '',
    !empty($perfil['numero']) ? 'nº ' . $perfil['numero'] : '',
    $perfil['complemento'] ?? '',
    $perfil['bairro'] ?? '',
    trim(($perfil['cidade'] ?? '') . (!empty($perfil['estado']) ? ' - ' . strtoupper($perfil['estado']) : '')),
    !empty($perfil['cep']) ? 'CEP ' . $perfil['cep'] : '',
]);
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Meu Perfil</h2>
            <p class="text-sm text-gray-500">Seus dados cadastrais e informações importantes compartilhadas pela DevSolutio.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/client/chamados" class="px-4 py-2 bg-corpBlue-600 text-white rounded-lg text-sm font-medium shadow hover:bg-corpBlue-700 transition-colors">
                <i class="fas fa-ticket-alt mr-1"></i> Meus Chamados (<?= (int)($totalChamados ?? 0) ?>)
            </a>
            <a href="<?= BASE_URL ?>/m/marketing" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium shadow hover:bg-indigo-700 transition-colors">
                <i class="fas fa-bullhorn mr-1"></i> Projetos Marketing
            </a>
        </div>
    </div>

    <!-- Informações Pertinentes ao Cliente (definidas pela DevSolutio) -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl shadow-sm p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-sm">
                <i class="fas fa-key"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-blue-950">Informações, Senhas e Controles de Acesso</h3>
                <p class="text-xs text-blue-700">Dados confidenciais compartilhados, credenciais de acesso, orientações e avisos da equipe DevSolutio.</p>
            </div>
        </div>

        <?php if ($informacoesCliente !== ''): ?>
            <div class="bg-white border border-blue-100 rounded-lg p-5 text-sm text-gray-800 leading-relaxed shadow-sm rich-content"><?= Security::renderRichHtml($informacoesCliente) ?></div>
        <?php else: ?>
            <div class="bg-white/80 border border-dashed border-blue-200 rounded-lg p-5 text-sm text-gray-500 text-center">
                <i class="fas fa-info-circle text-blue-400 mr-1"></i>
                Nenhuma informação ou controle de acesso foi registrado pela DevSolutio no seu perfil até o momento.
            </div>
        <?php endif; ?>
    </div>

    <!-- Dados Cadastrais do Cliente -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-base font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-id-card text-corpBlue-600"></i>
            Dados Cadastrais
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Nome / Razão Social</span>
                <span class="font-semibold text-gray-900 mt-1 block"><?= Security::esc($perfil['nome'] ?? ($_SESSION['user_name'] ?? '-')) ?></span>
            </div>

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">CPF / CNPJ</span>
                <span class="font-mono font-medium text-gray-800 mt-1 block"><?= Security::esc($perfil['cpf_cnpj'] ?? '-') ?></span>
            </div>

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Responsável</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc(!empty($perfil['responsavel_nome']) ? $perfil['responsavel_nome'] : 'Não informado') ?></span>
            </div>

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">E-mail</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc(!empty($perfil['email']) ? $perfil['email'] : 'Não informado') ?></span>
            </div>

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Telefone / WhatsApp</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc(!empty($perfil['telefone']) ? $perfil['telefone'] : 'Não informado') ?></span>
            </div>

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-100">
                <span class="block text-xs font-semibold uppercase text-gray-400">Endereço</span>
                <span class="text-gray-800 mt-1 block"><?= Security::esc(!empty($enderecoPartes) ? implode(', ', $enderecoPartes) : 'Não informado') ?></span>
            </div>
        </div>

        <p class="text-xs text-gray-400 mt-4">
            <i class="fas fa-shield-alt mr-1"></i>
            Para atualizar seus dados cadastrais, abra um chamado ou entre em contato com a equipe DevSolutio.
        </p>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
