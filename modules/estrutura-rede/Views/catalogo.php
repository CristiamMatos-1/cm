<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$itensSimples = $itensSimples ?? [];
$todosSimplesAtivos = $todosSimplesAtivos ?? [];
$kits = $kits ?? [];
$itemEdicao = $itemEdicao ?? null;
$unidades = $unidades ?? [];
$csrf = Security::esc($csrf_token ?? '');

$fmtMoney = static fn($v): string => 'R$ ' . number_format((float)$v, 2, ',', '.');
$fmtQtd = static fn($q): string => rtrim(rtrim(number_format((float)$q, 2, ',', '.'), '0'), ',');
?>

<div class="max-w-7xl mx-auto space-y-6 pb-10">
    <!-- Cabeçalho -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <a href="<?= BASE_URL ?>/m/estrutura-rede" class="text-xs font-semibold text-corpBlue-600 hover:underline">
                <i class="fas fa-arrow-left mr-1"></i> Voltar para Projetos de Estrutura de Rede
            </a>
            <h1 class="text-2xl font-bold text-gray-900 mt-1">Catálogo Técnico & Composições (Kits)</h1>
            <p class="text-xs text-gray-600 mt-0.5">Separação fiscal clara entre <strong>MATERIAL (NF-e)</strong> e <strong>SERVIÇO (NFS-e / ISS)</strong> com kits que puxam automaticamente insumos e mão de obra.</p>
        </div>
        <form action="<?= BASE_URL ?>/m/estrutura-rede/popularCatalogoPadrao" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-800 text-xs font-bold shadow-sm cursor-pointer">
                <i class="fas fa-magic mr-1"></i> Carregar Itens & Kit Padrão Cat6
            </button>
        </form>
    </div>

    <!-- Formulário: Novo / Editar Item ou Kit -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 md:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-plus-circle text-corpBlue-600"></i>
                <?= $itemEdicao ? 'Editar Item #' . (int)$itemEdicao['id'] : 'Cadastrar Novo Insumo, Serviço ou Kit' ?>
            </h2>
            <?php if ($itemEdicao): ?>
                <a href="<?= BASE_URL ?>/m/estrutura-rede/catalogo" class="text-xs font-semibold text-gray-500 hover:text-gray-800">Cancelar edição</a>
            <?php endif; ?>
        </div>

        <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarItemCatalogo" method="POST" class="space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <?php if ($itemEdicao): ?>
                <input type="hidden" name="id" value="<?= (int)$itemEdicao['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Código / SKU</label>
                    <input type="text" name="codigo_sku" value="<?= Security::esc($itemEdicao['codigo_sku'] ?? '') ?>" placeholder="Ex.: MAT-CAT6" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono">
                </div>
                <div class="lg:col-span-3">
                    <label class="block font-semibold text-gray-700 mb-1">Nome do Item ou Kit *</label>
                    <input type="text" name="nome" required value="<?= Security::esc($itemEdicao['nome'] ?? '') ?>" placeholder="Ex.: Cabo UTP Cat6 ou Ponto de Rede Cat6 Padrão" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="lg:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Categoria</label>
                    <input type="text" name="categoria" value="<?= Security::esc($itemEdicao['categoria'] ?? '') ?>" placeholder="Cabeamento, Rack, Mão de Obra, Kits..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>

                <div class="lg:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Classificação Fiscal *</label>
                    <select name="tipo" id="cat_tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-semibold">
                        <option value="MATERIAL" <?= ($itemEdicao['tipo'] ?? 'MATERIAL') === 'MATERIAL' ? 'selected' : '' ?>>MATERIAL — Revenda / Consumo (NF-e)</option>
                        <option value="SERVICO" <?= ($itemEdicao['tipo'] ?? '') === 'SERVICO' ? 'selected' : '' ?>>SERVIÇO — Mão de Obra (NFS-e / ISS)</option>
                    </select>
                </div>
                <div class="lg:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Unidade *</label>
                    <select name="unidade" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <?php foreach ($unidades as $uKey => $uLbl): ?>
                            <option value="<?= $uKey ?>" <?= ($itemEdicao['unidade'] ?? 'UN') === $uKey ? 'selected' : '' ?>><?= Security::esc($uLbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="lg:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Custo Unit. (R$)</label>
                    <input type="text" name="custo" value="<?= isset($itemEdicao['custo']) ? number_format((float)$itemEdicao['custo'], 2, ',', '.') : '0,00' ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="lg:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Preço Venda (R$)</label>
                    <input type="text" name="preco_venda" value="<?= isset($itemEdicao['preco_venda']) ? number_format((float)$itemEdicao['preco_venda'], 2, ',', '.') : '0,00' ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="lg:col-span-1 flex flex-col justify-center gap-1.5 pt-2">
                    <label class="inline-flex items-center gap-1.5 font-semibold text-indigo-800 cursor-pointer">
                        <input type="checkbox" name="is_kit" value="1" <?= !empty($itemEdicao['is_kit']) ? 'checked' : '' ?>> É um Kit (Composição)
                    </label>
                    <label class="inline-flex items-center gap-1.5 font-medium text-gray-700 cursor-pointer" title="Aplica a margem percentual de perda/sobra de cabo no orçamento">
                        <input type="checkbox" name="aplica_perda_cabo" value="1" <?= !empty($itemEdicao['aplica_perda_cabo']) ? 'checked' : '' ?>> Aplica % perda cabo
                    </label>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="flex-1">
                    <label class="block font-semibold text-gray-700 mb-1">Descrição Técnica (opcional)</label>
                    <input type="text" name="descricao" value="<?= Security::esc($itemEdicao['descricao'] ?? '') ?>" placeholder="Especificações do fabricante, norma EIA/TIA-568, observações..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer whitespace-nowrap">
                    <i class="fas fa-save mr-1"></i> <?= $itemEdicao ? 'Atualizar Item' : 'Salvar no Catálogo' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- SEÇÃO: COMPOSIÇÕES (KITS) -->
    <div id="kits" class="bg-white rounded-2xl shadow-sm border border-indigo-200 overflow-hidden">
        <div class="px-5 py-4 bg-indigo-50/70 border-b border-indigo-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-indigo-950 flex items-center gap-2">
                    <i class="fas fa-cubes text-indigo-600"></i> Composições / Kits Prontos (<?= count($kits) ?>)
                </h2>
                <p class="text-xs text-indigo-800">Ao aplicar um Kit no orçamento, ele explode automaticamente em linhas de <strong>Materiais (NF-e)</strong> e <strong>Serviços (NFS-e)</strong>.</p>
            </div>
        </div>

        <div class="p-5 space-y-5">
            <?php if (empty($kits)): ?>
                <p class="text-xs text-gray-500 text-center py-4">Nenhum Kit cadastrado ainda. Marque <strong>"É um Kit (Composição)"</strong> acima ou clique em <em>Carregar Itens &amp; Kit Padrão Cat6</em>.</p>
            <?php else: ?>
                <?php foreach ($kits as $kit): ?>
                    <div id="kit-<?= (int)$kit['id'] ?>" class="border border-gray-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <?php if (!empty($kit['codigo_sku'])): ?>
                                        <span class="font-mono text-[11px] bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded font-bold"><?= Security::esc($kit['codigo_sku']) ?></span>
                                    <?php endif; ?>
                                    <h3 class="text-sm font-bold text-gray-900"><?= Security::esc($kit['nome']) ?></h3>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold <?= !empty($kit['ativo']) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= !empty($kit['ativo']) ? 'Ativo' : 'Inativo' ?>
                                    </span>
                                </div>
                                <?php if (!empty($kit['descricao'])): ?>
                                    <p class="text-xs text-gray-500 mt-0.5"><?= Security::esc($kit['descricao']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 font-semibold">Materiais: <?= $fmtMoney($kit['venda_materiais_calculada']) ?></span>
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 font-semibold">Serviços: <?= $fmtMoney($kit['venda_servicos_calculada']) ?></span>
                                <span class="px-2.5 py-1 rounded-lg bg-corpBlue-900 text-white font-bold">Total Kit: <?= $fmtMoney($kit['venda_total_calculada']) ?></span>
                                <a href="<?= BASE_URL ?>/m/estrutura-rede/catalogo?editar=<?= (int)$kit['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Editar</a>
                            </div>
                        </div>

                        <div class="p-4 space-y-3">
                            <?php if (!empty($kit['componentes'])): ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                                        <thead class="bg-gray-50 text-gray-600 uppercase">
                                            <tr>
                                                <th class="px-3 py-2 text-left">Tipo Fiscal</th>
                                                <th class="px-3 py-2 text-left">Componente</th>
                                                <th class="px-3 py-2 text-right">Qtd. no Kit</th>
                                                <th class="px-3 py-2 text-right">Unitário</th>
                                                <th class="px-3 py-2 text-right">Subtotal</th>
                                                <th class="px-3 py-2 text-right">Ação</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            <?php foreach ($kit['componentes'] as $comp): ?>
                                                <tr>
                                                    <td class="px-3 py-2">
                                                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $comp['tipo'] === 'MATERIAL' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                                            <?= $comp['tipo'] === 'MATERIAL' ? 'MATERIAL (NF-e)' : 'SERVIÇO (NFS-e)' ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2 font-medium text-gray-800">
                                                        <?= Security::esc($comp['nome']) ?>
                                                        <?php if (!empty($comp['aplica_perda_cabo'])): ?>
                                                            <span class="ml-1 text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded">+% perda cabo</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-3 py-2 text-right font-bold"><?= $fmtQtd($comp['quantidade']) ?> <?= Security::esc($comp['unidade']) ?></td>
                                                    <td class="px-3 py-2 text-right text-gray-600"><?= $fmtMoney($comp['preco_venda']) ?></td>
                                                    <td class="px-3 py-2 text-right font-bold text-gray-900"><?= $fmtMoney((float)$comp['quantidade'] * (float)$comp['preco_venda']) ?></td>
                                                    <td class="px-3 py-2 text-right">
                                                        <form action="<?= BASE_URL ?>/m/estrutura-rede/removerKitComponente/<?= (int)$kit['id'] ?>/<?= (int)$comp['vinculo_id'] ?>" method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                            <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Remover</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Este Kit ainda não tem insumos/serviços vinculados. Adicione abaixo:</p>
                            <?php endif; ?>

                            <!-- Adicionar componente ao Kit -->
                            <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarKitComponente" method="POST" class="flex flex-col sm:flex-row gap-2 pt-2 border-t border-gray-100 text-xs">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="kit_id" value="<?= (int)$kit['id'] ?>">
                                <select name="item_id" required class="flex-1 px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                    <option value="">+ Adicionar insumo ou serviço à composição...</option>
                                    <?php foreach ($todosSimplesAtivos as $si): ?>
                                        <option value="<?= (int)$si['id'] ?>">
                                            [<?= $si['tipo'] ?>] <?= Security::esc($si['nome']) ?> (<?= Security::esc($si['unidade']) ?> — <?= $fmtMoney($si['preco_venda']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="quantidade" value="1" required placeholder="Qtd" class="w-full sm:w-28 px-3 py-2 border border-gray-300 rounded-lg">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer whitespace-nowrap">
                                    <i class="fas fa-plus mr-1"></i> Incluir no Kit
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- SEÇÃO: ITENS INDIVIDUAIS (MATERIAIS vs. SERVIÇOS) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-list-ul text-corpBlue-600"></i> Itens Individuais (<?= count($itensSimples) ?>)
            </h2>
            <form method="GET" action="<?= BASE_URL ?>/m/estrutura-rede/catalogo" class="flex flex-wrap gap-2 text-xs">
                <input type="text" name="q" value="<?= Security::esc($busca ?? '') ?>" placeholder="Buscar nome ou SKU..." class="px-3 py-1.5 border border-gray-300 rounded-lg">
                <select name="tipo" class="px-3 py-1.5 border border-gray-300 rounded-lg bg-white">
                    <option value="">Todos os tipos</option>
                    <option value="MATERIAL" <?= ($filtroTipo ?? '') === 'MATERIAL' ? 'selected' : '' ?>>MATERIAL (NF-e)</option>
                    <option value="SERVICO" <?= ($filtroTipo ?? '') === 'SERVICO' ? 'selected' : '' ?>>SERVIÇO (NFS-e)</option>
                </select>
                <button type="submit" data-no-loading class="px-3 py-1.5 rounded-lg bg-corpBlue-600 text-white font-bold cursor-pointer">Filtrar</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">SKU / Item</th>
                        <th class="px-4 py-3 text-left">Tipo Fiscal</th>
                        <th class="px-4 py-3 text-center">Unidade</th>
                        <th class="px-4 py-3 text-right">Custo</th>
                        <th class="px-4 py-3 text-right">Preço Venda</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php if (empty($itensSimples)): ?>
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Nenhum item individual cadastrado ainda.</td></tr>
                    <?php else: ?>
                        <?php foreach ($itensSimples as $it): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900"><?= Security::esc($it['nome']) ?></div>
                                    <div class="text-[11px] text-gray-500">
                                        <?= !empty($it['codigo_sku']) ? '<span class="font-mono">' . Security::esc($it['codigo_sku']) . '</span> • ' : '' ?>
                                        <?= Security::esc($it['categoria'] ?: 'Geral') ?>
                                        <?= !empty($it['aplica_perda_cabo']) ? ' • <span class="text-amber-700 font-semibold">Incide % perda de cabo</span>' : '' ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $it['tipo'] === 'MATERIAL' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                        <?= $it['tipo'] === 'MATERIAL' ? 'MATERIAL (NF-e)' : 'SERVIÇO (NFS-e)' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-bold text-gray-700"><?= Security::esc($it['unidade']) ?></td>
                                <td class="px-4 py-3 text-right text-gray-600 whitespace-nowrap"><?= $fmtMoney($it['custo']) ?></td>
                                <td class="px-4 py-3 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($it['preco_venda']) ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($it['ativo']) ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' ?>">
                                        <?= !empty($it['ativo']) ? 'Ativo' : 'Inativo' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="<?= BASE_URL ?>/m/estrutura-rede/catalogo?editar=<?= (int)$it['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Editar</a>
                                    <form action="<?= BASE_URL ?>/m/estrutura-rede/toggleItemCatalogo/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <button type="submit" class="text-amber-700 hover:underline font-semibold cursor-pointer"><?= !empty($it['ativo']) ? 'Inativar' : 'Ativar' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
