<?php
use app\Helpers\Security;
use app\Helpers\UI;
$csrf = Security::esc($csrf_token ?? '');
?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Catálogo Incrementável (Produtos e Serviços)</h2>
            <p class="text-sm text-gray-500">Cadastre produtos, equipamentos, licenças e serviços padrão para reutilizar em Vendas, Orçamentos e OS.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/vendas" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-arrow-left mr-1"></i> Voltar para Vendas</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-bold text-corpBlue-900 uppercase mb-4"><i class="fas fa-plus-circle mr-1"></i> Adicionar Novo Item ao Catálogo</h3>
        <form action="<?= BASE_URL ?>/m/vendas/salvarItemCatalogo" method="POST" class="grid grid-cols-1 md:grid-cols-6 gap-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Tipo *</label>
                <select name="tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="produto">Produto / Equipamento</option>
                    <option value="servico">Serviço / Mão de Obra</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block font-semibold text-gray-700 mb-1">Nome do Item *</label>
                <input type="text" name="nome" required placeholder="Ex.: SSD NVMe 500GB Kingston ou Formatação Completa" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Categoria</label>
                <input type="text" name="categoria" placeholder="Hardware, Rede, Licença..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Preço Padrão (R$) *</label>
                <input type="number" step="0.01" min="0" name="preco_padrao" required value="0.00" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Unidade</label>
                <input type="text" name="unidade" value="UN" placeholder="UN, HR, MES, LIC" class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
            </div>
            <div class="md:col-span-3">
                <label class="block font-semibold text-gray-700 mb-1">Descrição Técnica</label>
                <input type="text" name="descricao_tecnica" placeholder="Especificações técnicas para constar no orçamento/venda" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">SKU / Código</label>
                <input type="text" name="codigo_sku" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1"><input type="checkbox" name="controla_estoque" value="1"> Controlar Estoque</label>
                <input type="number" name="estoque_atual" value="0" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Qtd">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold rounded-lg shadow">
                    <i class="fas fa-save mr-1"></i> Salvar Item
                </button>
            </div>
        </form>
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
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($itens)): ?>
                        <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">Catálogo vazio. Adicione produtos e serviços acima ou durante uma venda/orçamento.</td></tr>
                    <?php else: foreach ($itens as $it): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $it['tipo'] === 'servico' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                <?= $it['tipo'] === 'servico' ? 'Serviço' : 'Produto' ?>
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-gray-900"><?= Security::esc($it['nome']) ?> <span class="text-xs text-gray-400">(<?= Security::esc($it['unidade']) ?>)</span></div>
                            <?php if (!empty($it['descricao_tecnica'])): ?>
                                <div class="text-xs text-gray-500"><?= Security::esc($it['descricao_tecnica']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-600"><?= Security::esc($it['categoria'] ?: 'Geral') ?></td>
                        <td class="px-5 py-3 text-right font-bold text-gray-900"><?= UI::money($it['preco_padrao']) ?></td>
                        <td class="px-5 py-3 text-center text-xs text-gray-600">
                            <?= !empty($it['controla_estoque']) ? (int)$it['estoque_atual'] . ' ' . Security::esc($it['unidade']) : 'Livre' ?>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <form action="<?= BASE_URL ?>/m/vendas/toggleItemCatalogo/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-bold <?= !empty($it['ativo']) ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' ?>">
                                    <?= !empty($it['ativo']) ? 'Ativo' : 'Inativo' ?>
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
