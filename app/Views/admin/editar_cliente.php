<?php require_once APP_PATH . '/Views/layout/header.php'; ?>
<?php
$csrf = \app\Helpers\Security::esc($csrf_token ?? '');
$tipo = strtoupper((string)($cliente['tipo_pessoa'] ?? (strlen(preg_replace('/\D+/', '', (string)($cliente['cpf_cnpj'] ?? ''))) > 11 ? 'PJ' : 'PF')));
$subcontas = $subcontas ?? [];
$ativo = !isset($cliente['ativo']) || (int)$cliente['ativo'] === 1;
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-2xl font-bold text-gray-800">Editar Cliente</h2>
                <span class="px-2 py-0.5 text-xs font-bold rounded-full <?= $ativo ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' ?>">
                    <?= $ativo ? 'Ativo' : 'Inativo' ?>
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Dados fiscais completos para NFS-e/NF-e, editores de uso externo/interno, senha e subcontas de funcionários.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/nova?cliente_id=<?= (int)$cliente['id'] ?>" class="bg-emerald-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold shadow hover:bg-emerald-700">
                <i class="fas fa-laptop-medical mr-1"></i> Abrir OS
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/nova?cliente_id=<?= (int)$cliente['id'] ?>" class="bg-indigo-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold shadow hover:bg-indigo-700">
                <i class="fas fa-shopping-cart mr-1"></i> Nova Venda
            </a>
            <a href="<?= BASE_URL ?>/admin/clientes" class="text-gray-500 hover:text-gray-700 text-sm px-2">
                <i class="fas fa-arrow-left mr-1"></i> Voltar
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form action="<?= BASE_URL ?>/admin/salvarEdicaoCliente/<?= (int)$cliente['id'] ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <h3 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide mb-4"><i class="fas fa-file-invoice mr-1"></i> Dados Fiscais e Cadastrais (NFS-e / NF-e)</h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tipo de Pessoa</label>
                    <select name="tipo_pessoa" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="PF" <?= $tipo === 'PF' ? 'selected' : '' ?>>Pessoa Física (CPF)</option>
                        <option value="PJ" <?= $tipo === 'PJ' ? 'selected' : '' ?>>Pessoa Jurídica (CNPJ)</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-gray-700">CPF/CNPJ (Leitura)</label>
                        <?php if (strlen(preg_replace('/\D+/', '', (string)($cliente['cpf_cnpj'] ?? ''))) === 14): ?>
                            <button type="button" id="btn-sync-cnpj-edit" onclick="window.atualizarDadosCnpjEdit()" class="text-[11px] font-bold text-corpBlue-600 hover:text-corpBlue-800 hover:underline cursor-pointer">
                                <i class="fas fa-sync-alt mr-0.5"></i> Buscar dados do CNPJ
                            </button>
                        <?php endif; ?>
                    </div>
                    <input type="text" id="edit_cliente_cpf_cnpj" value="<?= htmlspecialchars((string)($cliente['cpf_cnpj'] ?? '')) ?>" readonly class="w-full px-3 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg font-mono text-sm">
                    <p id="edit_cnpj_status" class="hidden"></p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Regime Tributário (PJ)</label>
                    <?php $reg = (string)($cliente['regime_tributario'] ?? ''); ?>
                    <select name="regime_tributario" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="">Não informado / PF</option>
                        <option value="MEI" <?= $reg === 'MEI' ? 'selected' : '' ?>>MEI</option>
                        <option value="Simples Nacional" <?= $reg === 'Simples Nacional' ? 'selected' : '' ?>>Simples Nacional</option>
                        <option value="Lucro Presumido" <?= $reg === 'Lucro Presumido' ? 'selected' : '' ?>>Lucro Presumido</option>
                        <option value="Lucro Real" <?= $reg === 'Lucro Real' ? 'selected' : '' ?>>Lucro Real</option>
                        <option value="Isento / Imune" <?= $reg === 'Isento / Imune' ? 'selected' : '' ?>>Isento / Imune</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nome Completo / Razão Social *</label>
                    <input type="text" name="nome" value="<?= htmlspecialchars((string)($cliente['nome'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nome Fantasia (PJ)</label>
                    <input type="text" name="nome_fantasia" value="<?= htmlspecialchars((string)($cliente['nome_fantasia'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Inscrição Estadual (IE)
                        <label class="ml-2 font-normal text-gray-500"><input type="checkbox" name="ie_isento" value="1" <?= !empty($cliente['ie_isento']) ? 'checked' : '' ?>> Isento</label>
                    </label>
                    <input type="text" name="inscricao_estadual" value="<?= htmlspecialchars((string)($cliente['inscricao_estadual'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Inscrição Municipal (IM)
                        <label class="ml-2 font-normal text-gray-500"><input type="checkbox" name="im_isento" value="1" <?= !empty($cliente['im_isento']) ? 'checked' : '' ?>> Isento</label>
                    </label>
                    <input type="text" name="inscricao_municipal" value="<?= htmlspecialchars((string)($cliente['inscricao_municipal'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Responsável (Empresas)</label>
                    <input type="text" name="responsavel_nome" value="<?= htmlspecialchars((string)($cliente['responsavel_nome'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">E-mail Principal</label>
                    <input type="email" name="email" value="<?= htmlspecialchars((string)($cliente['email'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">E-mail Financeiro (NF / Cobranças)</label>
                    <input type="email" name="email_financeiro" value="<?= htmlspecialchars((string)($cliente['email_financeiro'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Telefone / WhatsApp</label>
                    <input type="text" name="telefone" value="<?= htmlspecialchars((string)($cliente['telefone'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
            </div>

            <hr class="my-6 border-gray-200">
            <h3 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide mb-4"><i class="fas fa-map-marker-alt mr-1"></i> Endereço</h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">CEP</label>
                    <input type="text" name="cep" id="cep" value="<?= htmlspecialchars((string)($cliente['cep'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" onblur="buscarCep(this.value)">
                    <span id="cep-error" class="text-xs text-red-500 hidden mt-1">CEP não encontrado</span>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Logradouro</label>
                    <input type="text" name="logradouro" id="logradouro" value="<?= htmlspecialchars((string)($cliente['logradouro'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Número</label>
                    <input type="text" name="numero" value="<?= htmlspecialchars((string)($cliente['numero'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Complemento</label>
                    <input type="text" name="complemento" value="<?= htmlspecialchars((string)($cliente['complemento'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Bairro</label>
                    <input type="text" name="bairro" id="bairro" value="<?= htmlspecialchars((string)($cliente['bairro'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Cidade</label>
                    <input type="text" name="cidade" id="cidade" value="<?= htmlspecialchars((string)($cliente['cidade'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Estado (UF)</label>
                    <input type="text" name="estado" id="estado" maxlength="2" value="<?= htmlspecialchars((string)($cliente['estado'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm uppercase">
                </div>
            </div>

            <hr class="my-6 border-gray-200">
            <div class="mb-4">
                <h3 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide">Editores de Informações (Uso Externo vs. Uso Interno)</h3>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border-2 border-blue-300 bg-blue-50/70 p-5 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <label for="informacoes_cliente" class="text-sm font-bold text-blue-900 flex items-center gap-2">
                            <i class="fas fa-key text-blue-600 shrink-0"></i>
                            Uso Externo — Informações, Senhas e Controles de Acesso (Visível ao Cliente)
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="<?= BASE_URL ?>/admin/imprimirInformacoesCliente/<?= (int)$cliente['id'] ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                                <i class="fas fa-print mr-1"></i> Imprimir (A4)
                            </a>
                            <a href="<?= BASE_URL ?>/admin/pdfInformacoesCliente/<?= (int)$cliente['id'] ?>" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                                <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
                            </a>
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold uppercase rounded-full bg-blue-200 text-blue-900">Portal do Cliente</span>
                        </div>
                    </div>
                    <textarea id="informacoes_cliente" name="informacoes_cliente" rows="7"
                        data-rich-editor="1" data-rich-theme="blue" data-rich-access-table="1"
                        class="w-full px-3 py-2 text-sm bg-white border border-blue-300 rounded"><?= \app\Helpers\Security::esc($cliente['informacoes_cliente'] ?? '') ?></textarea>
                </div>

                <?php if (!empty($canAccessInternal)): ?>
                <div class="rounded-xl border-2 border-amber-300 bg-amber-50/70 p-5 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <label for="observacoes_internas" class="text-sm font-bold text-amber-900 flex items-center gap-2">
                            <i class="fas fa-lock text-amber-600 shrink-0"></i>
                            Uso Interno — Anotações Privadas DevSolutio (Apenas Admin &amp; Engenheiro)
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="<?= BASE_URL ?>/admin/imprimirInformacoesCliente/<?= (int)$cliente['id'] ?>?tipo=internas" target="_blank" class="px-2.5 py-1 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                                <i class="fas fa-print mr-1"></i> Imprimir (A4)
                            </a>
                            <a href="<?= BASE_URL ?>/admin/pdfInformacoesCliente/<?= (int)$cliente['id'] ?>?tipo=internas" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                                <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
                            </a>
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold uppercase rounded-full bg-amber-200 text-amber-900">Restrito</span>
                        </div>
                    </div>
                    <textarea id="observacoes_internas" name="observacoes_internas" rows="7"
                        data-rich-editor="1" data-rich-theme="amber" data-rich-access-table="1"
                        class="w-full px-3 py-2 text-sm bg-white border border-amber-300 rounded"><?= \app\Helpers\Security::esc($cliente['observacoes_internas'] ?? '') ?></textarea>
                </div>
                <?php endif; ?>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <a href="<?= BASE_URL ?>/admin/clientes" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50">Voltar</a>
                <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-bold">
                    <i class="fas fa-save mr-1"></i> Salvar Alterações
                </button>
            </div>
        </form>
    </div>

    <!-- Gestão de Senha e Status -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4"><i class="fas fa-key text-blue-600 mr-1"></i> Trocar / Resetar Senha do Cliente</h3>
        <form action="<?= BASE_URL ?>/admin/resetarSenhaCliente/<?= (int)$cliente['id'] ?>" method="POST" class="flex flex-col md:flex-row md:items-end gap-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="flex-1">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Nova Senha (deixe em branco para resetar para CPF/CNPJ apenas números)</label>
                <input type="password" name="nova_senha" minlength="6" placeholder="Opcional — em branco = CPF/CNPJ apenas números" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 pb-2">
                <input type="checkbox" name="forcar_troca" value="1" checked> Sugerir troca no próximo acesso
            </label>
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow whitespace-nowrap">
                <i class="fas fa-sync-alt mr-1"></i> Atualizar / Resetar Senha
            </button>
        </form>
    </div>

    <!-- Subcontas de Funcionários (CNPJ) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
        <div>
            <h3 class="text-sm font-bold text-indigo-900 uppercase tracking-wide"><i class="fas fa-users-cog text-indigo-600 mr-1"></i> Funcionários / Subcontas Vinculadas ao CNPJ</h3>
            <p class="text-xs text-gray-500 mt-1">Permite que colaboradores da empresa façam login com CPF ou e-mail próprio para abrir chamados, acompanhar OS e utilizar o portal com permissões configuráveis.</p>
        </div>

        <form action="<?= BASE_URL ?>/admin/salvarSubconta/<?= (int)$cliente['id'] ?>" method="POST" class="p-4 rounded-xl bg-indigo-50/50 border border-indigo-200 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Nome do Funcionário *</label>
                    <input type="text" name="sub_nome" required class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">CPF (opcional)</label>
                    <input type="text" name="sub_cpf" placeholder="000.000.000-00" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">E-mail de Login *</label>
                    <input type="email" name="sub_email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Senha Inicial (vazio = CPF)</label>
                    <input type="password" name="sub_senha" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap gap-3 text-xs text-gray-700">
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="sub_permissoes[]" value="abrir_chamados" checked> Abrir/Ver Chamados</label>
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="sub_permissoes[]" value="ver_os" checked> Acompanhar OS</label>
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="sub_permissoes[]" value="aprovar_orcamentos"> Aprovar Orçamentos</label>
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="sub_permissoes[]" value="ver_financeiro"> Contratos / NF / Pagamentos</label>
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="sub_permissoes[]" value="gerenciar_patrimonio"> Gerenciar Patrimônio</label>
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="sub_permissoes[]" value="ver_projetos"> Marketing / Eng. Software</label>
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow">
                    <i class="fas fa-user-plus mr-1"></i> Adicionar Funcionário
                </button>
            </div>
        </form>

        <?php if (!empty($subcontas)): ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left font-semibold text-gray-500 uppercase">Funcionário</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-500 uppercase">Login (CPF / E-mail)</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-500 uppercase">Permissões</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-2 text-right font-semibold text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($subcontas as $sub):
                        $subPerms = json_decode((string)($sub['subconta_permissoes'] ?? '[]'), true) ?: [];
                        $subAtivo = (int)($sub['ativo'] ?? 1) === 1;
                    ?>
                    <tr>
                        <td class="px-4 py-2.5 font-semibold text-gray-900"><?= htmlspecialchars((string)$sub['nome']) ?></td>
                        <td class="px-4 py-2.5 text-gray-600"><?= htmlspecialchars((string)$sub['email']) ?> <span class="text-gray-400 font-mono">(<?= htmlspecialchars((string)$sub['cpf_cnpj']) ?>)</span></td>
                        <td class="px-4 py-2.5 text-gray-600"><?= htmlspecialchars(implode(', ', $subPerms)) ?></td>
                        <td class="px-4 py-2.5">
                            <span class="px-2 py-0.5 rounded-full font-bold <?= $subAtivo ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' ?>">
                                <?= $subAtivo ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-right space-x-1">
                            <form action="<?= BASE_URL ?>/admin/toggleSubconta/<?= (int)$cliente['id'] ?>/<?= (int)$sub['id'] ?>" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="px-2 py-1 rounded bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold"><?= $subAtivo ? 'Inativar' : 'Ativar' ?></button>
                            </form>
                            <form action="<?= BASE_URL ?>/admin/excluirSubconta/<?= (int)$cliente['id'] ?>/<?= (int)$sub['id'] ?>" method="POST" class="inline" data-confirm="Remover esta subconta?">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="px-2 py-1 rounded bg-red-50 text-red-700 hover:bg-red-100 font-semibold">Excluir</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/rich-editor.js"></script>
<script>
function buscarCep(cep) {
    cep = (cep || '').replace(/\D/g, '');
    if (/^[0-9]{8}$/.test(cep)) {
        fetch('https://viacep.com.br/ws/' + cep + '/json/')
            .then(r => r.json())
            .then(data => {
                if (!data.erro) {
                    document.getElementById('logradouro').value = data.logradouro || '';
                    document.getElementById('bairro').value = data.bairro || '';
                    document.getElementById('cidade').value = data.localidade || '';
                    document.getElementById('estado').value = data.uf || '';
                    document.getElementById('cep-error').classList.add('hidden');
                } else {
                    document.getElementById('cep-error').classList.remove('hidden');
                }
            }).catch(() => {});
    }
}

window.atualizarDadosCnpjEdit = async function() {
    if (!window.DevSolutioCnpj) return;
    const input = document.getElementById('edit_cliente_cpf_cnpj');
    const statusEl = document.getElementById('edit_cnpj_status');
    const btn = document.getElementById('btn-sync-cnpj-edit');
    if (!input || !statusEl) return;

    const form = input.closest('form');
    if (btn) btn.disabled = true;
    statusEl.className = 'text-xs text-blue-600 mt-1 flex items-center gap-1 font-medium';
    statusEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Consultando CNPJ na Receita Federal...</span>';

    const res = await window.DevSolutioCnpj.lookup(input.value, '<?= BASE_URL ?>');
    if (btn) btn.disabled = false;

    if (!res.success || !res.data) {
        statusEl.className = 'text-xs text-red-600 mt-1 flex items-center gap-1 font-medium';
        statusEl.innerHTML = '<i class="fas fa-times-circle"></i> <span>' + String(res.message || 'Erro ao consultar CNPJ.').replace(/</g, '&lt;') + '</span>';
        return;
    }

    const d = res.data;
    const map = {
        razao_social: 'input[name="nome"]',
        nome_fantasia: 'input[name="nome_fantasia"]',
        responsavel_nome: 'input[name="responsavel_nome"]',
        regime_tributario: 'select[name="regime_tributario"]',
        inscricao_estadual: 'input[name="inscricao_estadual"]',
        email: 'input[name="email"]',
        telefone: 'input[name="telefone"]',
        cep: '#cep',
        logradouro: '#logradouro',
        numero: 'input[name="numero"]',
        complemento: 'input[name="complemento"]',
        bairro: '#bairro',
        cidade: '#cidade',
        estado: '#estado'
    };
    Object.keys(map).forEach(function(k) {
        if (!d[k]) return;
        const el = form.querySelector(map[k]);
        if (!el || el.disabled) return;
        if (el.tagName === 'SELECT') {
            for (const opt of el.options) {
                if (opt.value.toLowerCase() === String(d[k]).toLowerCase()) {
                    el.value = opt.value;
                    break;
                }
            }
        } else {
            el.value = d[k];
        }
    });

    const sit = d.situacao_cadastral ? (' (Situação: ' + d.situacao_cadastral + ')') : '';
    statusEl.className = 'text-xs text-emerald-700 mt-1 flex items-center gap-1 font-medium';
    statusEl.innerHTML = '<i class="fas fa-check-circle"></i> <span>Dados preenchidos pela Receita' + sit + '. Clique em Salvar Alterações.</span>';
};
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
