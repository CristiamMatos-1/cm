<?php require_once APP_PATH . '/Views/layout/header.php'; ?>
<?php
use app\Helpers\Security;
$csrf = Security::esc($csrf_token ?? Security::generateCsrfToken());
$subcontas = $subcontas ?? [];
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Funcionários da Empresa (Subcontas CNPJ)</h2>
            <p class="text-sm text-gray-500">Cadastre colaboradores da sua empresa com acesso próprio ao portal e permissões configuráveis.</p>
        </div>
        <a href="<?= BASE_URL ?>/client/perfil" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-arrow-left mr-1"></i> Voltar ao Perfil</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-bold text-indigo-900 uppercase mb-4"><i class="fas fa-user-plus mr-1"></i> Novo Funcionário</h3>
        <form action="<?= BASE_URL ?>/client/salvarSubconta" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Nome Completo *</label>
                    <input type="text" name="sub_nome" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">CPF (opcional)</label>
                    <input type="text" name="sub_cpf" placeholder="000.000.000-00" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">E-mail de Login *</label>
                    <input type="email" name="sub_email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Senha Inicial *</label>
                    <input type="password" name="sub_senha" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>
            <div>
                <span class="block text-xs font-semibold text-gray-700 mb-2">Permissões no Portal:</span>
                <div class="flex flex-wrap gap-4 text-xs text-gray-700">
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="sub_permissoes[]" value="abrir_chamados" checked> Abrir e acompanhar Chamados</label>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="sub_permissoes[]" value="ver_os" checked> Acompanhar Ordens de Serviço (OS)</label>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="sub_permissoes[]" value="aprovar_orcamentos"> Aprovar Orçamentos</label>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="sub_permissoes[]" value="ver_financeiro"> Contratos, Notas Fiscais e Pagamentos</label>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="sub_permissoes[]" value="gerenciar_patrimonio"> Gerenciar Patrimônio</label>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="sub_permissoes[]" value="ver_projetos"> Marketing e Eng. de Software</label>
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 bg-corpBlue-600 hover:bg-corpBlue-700 text-white rounded-lg text-xs font-bold shadow">
                    <i class="fas fa-save mr-1"></i> Cadastrar Funcionário
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nome</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Login</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Permissões</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($subcontas)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Nenhum funcionário cadastrado ainda.</td></tr>
                <?php else: foreach ($subcontas as $sub):
                    $perms = json_decode((string)($sub['subconta_permissoes'] ?? '[]'), true) ?: [];
                    $ativo = (int)($sub['ativo'] ?? 1) === 1;
                ?>
                <tr>
                    <td class="px-5 py-3 font-semibold text-gray-900"><?= Security::esc($sub['nome']) ?></td>
                    <td class="px-5 py-3 text-xs text-gray-600"><?= Security::esc($sub['email']) ?> <span class="text-gray-400 font-mono">(<?= Security::esc($sub['cpf_cnpj']) ?>)</span></td>
                    <td class="px-5 py-3 text-xs text-gray-600"><?= Security::esc(implode(', ', $perms)) ?></td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $ativo ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' ?>"><?= $ativo ? 'Ativo' : 'Inativo' ?></span></td>
                    <td class="px-5 py-3 text-right space-x-1 text-xs">
                        <form action="<?= BASE_URL ?>/client/toggleSubconta/<?= (int)$sub['id'] ?>" method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="px-2.5 py-1 rounded bg-amber-50 text-amber-800 font-semibold"><?= $ativo ? 'Inativar' : 'Ativar' ?></button>
                        </form>
                        <form action="<?= BASE_URL ?>/client/excluirSubconta/<?= (int)$sub['id'] ?>" method="POST" class="inline" data-confirm="Remover este funcionário?">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="px-2.5 py-1 rounded bg-red-50 text-red-700 font-semibold">Remover</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
