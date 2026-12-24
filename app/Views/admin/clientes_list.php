<?php require_once APP_PATH . '/Views/layout/header.php'; ?>
<?php $csrf = \app\Helpers\Security::esc($csrf_token ?? \app\Helpers\Security::generateCsrfToken()); ?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Gestão de Clientes</h2>
        <p class="text-xs text-gray-500 mt-1">Cadastro fiscal completo (NFS-e/NF-e), subcontas de funcionários (CNPJ), ativação/inativação, reset de senha e exclusão segura.</p>
    </div>
    <button type="button" onclick="window.openQuickClientModal(null, true)" class="px-4 py-2.5 bg-corpBlue-600 hover:bg-corpBlue-700 text-white rounded-lg text-sm font-bold shadow transition-colors">
        <i class="fas fa-user-plus mr-1"></i> + Novo Cliente
    </button>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente / Razão Social</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">CPF / CNPJ</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Contato</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($clientes)): ?>
                    <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">Nenhum cliente cadastrado ainda.</td></tr>
                <?php else: foreach ($clientes as $c):
                    $ativo = !isset($c['ativo']) || (int)$c['ativo'] === 1;
                    $tipo = strtoupper((string)($c['tipo_pessoa'] ?? (strlen(preg_replace('/\D+/', '', (string)$c['cpf_cnpj'])) > 11 ? 'PJ' : 'PF')));
                    $subs = (int)($c['total_subcontas'] ?? 0);
                ?>
                <tr class="hover:bg-gray-50 <?= $ativo ? '' : 'opacity-65 bg-gray-50/70' ?>">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded <?= $tipo === 'PJ' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' ?>"><?= $tipo ?></span>
                            <span class="font-semibold text-gray-900"><?= htmlspecialchars((string)$c['nome']) ?></span>
                        </div>
                        <?php if (!empty($c['nome_fantasia'])): ?>
                            <div class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars((string)$c['nome_fantasia']) ?></div>
                        <?php endif; ?>
                        <?php if ($subs > 0): ?>
                            <div class="text-[11px] text-indigo-600 mt-0.5"><i class="fas fa-users mr-1"></i> <?= $subs ?> funcionário(s) / subconta(s)</div>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-xs text-gray-600 font-mono whitespace-nowrap">
                        <?= htmlspecialchars((string)$c['cpf_cnpj']) ?>
                    </td>
                    <td class="px-5 py-4 text-xs text-gray-600">
                        <div><?= htmlspecialchars((string)($c['email'] ?? '')) ?></div>
                        <?php if (!empty($c['telefone'])): ?>
                            <div class="text-gray-400 mt-0.5"><?= htmlspecialchars((string)$c['telefone']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 whitespace-nowrap">
                        <?php if ($ativo): ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800">Ativo</span>
                        <?php else: ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Inativo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-right whitespace-nowrap space-x-1.5">
                        <a href="<?= BASE_URL ?>/admin/editarCliente/<?= (int)$c['id'] ?>" class="inline-flex items-center px-2.5 py-1.5 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                            <i class="fas fa-edit mr-1"></i> Editar
                        </a>

                        <form action="<?= BASE_URL ?>/admin/toggleClienteAtivo/<?= (int)$c['id'] ?>" method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded text-xs font-semibold <?= $ativo ? 'bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                                <i class="fas <?= $ativo ? 'fa-user-slash' : 'fa-user-check' ?> mr-1"></i> <?= $ativo ? 'Inativar' : 'Ativar' ?>
                            </button>
                        </form>

                        <form action="<?= BASE_URL ?>/admin/resetarSenhaCliente/<?= (int)$c['id'] ?>" method="POST" class="inline" data-confirm="Resetar a senha deste cliente para o CPF/CNPJ (apenas números) e solicitar troca no próximo acesso?">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="return_to" value="list">
                            <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold" title="Resetar senha para CPF/CNPJ">
                                <i class="fas fa-key mr-1"></i> Resetar Senha
                            </button>
                        </form>

                        <form action="<?= BASE_URL ?>/admin/excluirCliente/<?= (int)$c['id'] ?>" method="POST" class="inline" data-confirm="Tem certeza que deseja EXCLUIR este cliente? O acesso será encerrado permanentemente, preservando o histórico financeiro e de OS (exclusão segura).">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded bg-red-50 text-red-700 hover:bg-red-100 text-xs font-semibold" title="Excluir (Soft Delete)">
                                <i class="fas fa-trash-alt mr-1"></i> Excluir
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
