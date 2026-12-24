<?php
use app\Helpers\Security;
use app\Helpers\UI;
$csrf = Security::esc($csrf_token ?? '');
$editItem = $editItem ?? null;
$filtroTipo = $filtroTipo ?? '';
$isEditing = !empty($editItem);
?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Catálogo Incrementável (Produtos e Serviços)</h2>
            <p class="text-sm text-gray-500">Cadastre, edite, inative ou exclua produtos, equipamentos, licenças e serviços padrão para reutilizar em Vendas, Orçamentos e OS.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/vendas" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-arrow-left mr-1"></i> Voltar para Vendas</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border <?= $isEditing ? 'border-indigo-300 ring-2 ring-indigo-100' : 'border-gray-100' ?> p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h3 class="text-sm font-bold text-corpBlue-900 uppercase">
                <?php if ($isEditing): ?>
                    <i class="fas fa-edit mr-1 text-indigo-600"></i> Editando Item #<?= (int)$editItem['id'] ?> — <?= Security::esc($editItem['nome']) ?>
                <?php else: ?>
                    <i class="fas fa-plus-circle mr-1"></i> Adicionar Novo Item ao Catálogo
                <?php endif; ?>
            </h3>
            <?php if ($isEditing): ?>
                <a href="<?= BASE_URL ?>/m/vendas/catalogo<?= $filtroTipo !== '' ? '?tipo=' . urlencode($filtroTipo) : '' ?>" class="text-xs font-semibold text-gray-600 hover:text-gray-900 px-3 py-1 rounded-lg border border-gray-300">
                    <i class="fas fa-times mr-1"></i> Cancelar Edição
                </a>
            <?php endif; ?>
        </div>
        <form action="<?= BASE_URL ?>/m/vendas/salvarItemCatalogo" method="POST" class="grid grid-cols-1 md:grid-cols-6 gap-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
            <?php endif; ?>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Tipo *</label>
                <select name="tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="produto" <?= ($editItem['tipo'] ?? '') !== 'servico' ? 'selected' : '' ?>>Produto / Equipamento</option>
                    <option value="servico" <?= ($editItem['tipo'] ?? '') === 'servico' ? 'selected' : '' ?>>Serviço / Mão de Obra</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block font-semibold text-gray-700 mb-1">Nome do Item *</label>
                <input type="text" name="nome" required value="<?= Security::esc($editItem['nome'] ?? '') ?>" placeholder="Ex.: SSD NVMe 500GB Kingston ou Formatação Completa" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Categoria</label>
                <input type="text" name="categoria" value="<?= Security::esc($editItem['categoria'] ?? '') ?>" placeholder="Hardware, Rede, Licença..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Preço Padrão (R$) *</label>
                <input type="text" inputmode="decimal" name="preco_padrao" required value="<?= number_format((float)($editItem['preco_padrao'] ?? 0), 2, ',', '.') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Unidade</label>
                <input type="text" name="unidade" value="<?= Security::esc($editItem['unidade'] ?? 'UN') ?>" placeholder="UN, HR, MES, LIC" class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
            </div>
            <div class="md:col-span-3">
                <label class="block font-semibold text-gray-700 mb-1">Descrição Técnica</label>
                <input type="text" name="descricao_tecnica" value="<?= Security::esc($editItem['descricao_tecnica'] ?? '') ?>" placeholder="Especificações técnicas para constar no orçamento/venda" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">SKU / Código</label>
                <input type="text" name="codigo_sku" value="<?= Security::esc($editItem['codigo_sku'] ?? '') ?>" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">
                    <input type="checkbox" name="controla_estoque" value="1" <?= !empty($editItem['controla_estoque']) ? 'checked' : '' ?>> Controlar Estoque
                </label>
                <input type="number" name="estoque_atual" value="<?= (int)($editItem['estoque_atual'] ?? 0) ?>" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Qtd">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 <?= $isEditing ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-corpBlue-600 hover:bg-corpBlue-700' ?> text-white font-bold rounded-lg shadow">
                    <i class="fas fa-save mr-1"></i> <?= $isEditing ? 'Atualizar Item' : 'Salvar Item' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="<?= BASE_URL ?>/m/vendas/catalogo" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroTipo === '' ? 'bg-corpBlue-700 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">Todos (<?= count($itens) ?>)</a>
        <a href="<?= BASE_URL ?>/m/vendas/catalogo?tipo=produto" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroTipo === 'produto' ? 'bg-emerald-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">Produtos</a>
        <a href="<?= BASE_URL ?>/m/vendas/catalogo?tipo=servico" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroTipo === 'servico' ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">Serviços</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tipo</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nome / Descrição Técnica</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Categoria</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Preço Padrão</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Estoque</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($itens)): ?>
                        <tr><td colspan="7" class="px-6 py-8 text-center text-gray-400">Catálogo vazio. Adicione produtos e serviços acima ou durante uma venda/orçamento.</td></tr>
                    <?php else: foreach ($itens as $it): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $it['tipo'] === 'servico' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                <?= $it['tipo'] === 'servico' ? 'Serviço' : 'Produto' ?>
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-gray-900">
                                <?= Security::esc($it['nome']) ?>
                                <span class="text-xs text-gray-400">(<?= Security::esc($it['unidade']) ?>)</span>
                                <?php if (!empty($it['codigo_sku'])): ?>
                                    <span class="ml-1 text-[11px] font-mono text-gray-400">SKU: <?= Security::esc($it['codigo_sku']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($it['descricao_tecnica'])): ?>
                                <div class="text-xs text-gray-500"><?= Security::esc($it['descricao_tecnica']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-600"><?= Security::esc($it['categoria'] ?: 'Geral') ?></td>
                        <td class="px-5 py-3 text-right font-bold text-gray-900 whitespace-nowrap"><?= UI::money($it['preco_padrao']) ?></td>
                        <td class="px-5 py-3 text-center text-xs text-gray-600">
                            <?= !empty($it['controla_estoque']) ? (int)$it['estoque_atual'] . ' ' . Security::esc($it['unidade']) : 'Livre' ?>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <form action="<?= BASE_URL ?>/m/vendas/toggleItemCatalogo/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-bold <?= !empty($it['ativo']) ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-gray-200 text-gray-600 hover:bg-gray-300' ?>" title="Clique para alternar Ativo/Inativo">
                                    <?= !empty($it['ativo']) ? 'Ativo' : 'Inativo' ?>
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap space-x-1">
                            <a href="<?= BASE_URL ?>/m/vendas/catalogo?editar=<?= (int)$it['id'] ?><?= $filtroTipo !== '' ? '&tipo=' . urlencode($filtroTipo) : '' ?>" class="inline-flex items-center px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold" title="Editar item">
                                <i class="fas fa-edit mr-1"></i> Editar
                            </a>
                            <form action="<?= BASE_URL ?>/m/vendas/excluirItemCatalogo/<?= (int)$it['id'] ?>" method="POST" class="inline"
                                  data-confirm="Excluir permanentemente o item &quot;<?= Security::esc($it['nome']) ?>&quot; do catálogo?"
                                  data-confirm-title="Excluir item do catálogo?" data-confirm-button="Sim, excluir">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" data-no-loading class="inline-flex items-center px-2.5 py-1 rounded bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold" title="Excluir item">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
