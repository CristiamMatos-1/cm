<?php
use app\Helpers\Security;
use app\Helpers\UI;

$csrf = Security::esc($csrf_token ?? '');
$editItem = $editItem ?? null;
$filtroTipo = (string)($filtroTipo ?? '');
$filtroPlataforma = (string)($filtroPlataforma ?? '');
$busca = (string)($busca ?? '');
$isEditing = !empty($editItem);
$isAdmin = !empty($isAdmin);

$platBadge = [
    'DESKTOP'  => ['bg-blue-100 text-blue-800', 'fa-desktop', 'Desktop'],
    'NOTEBOOK' => ['bg-purple-100 text-purple-800', 'fa-laptop', 'Notebook'],
    'AMBOS'    => ['bg-teal-100 text-teal-800', 'fa-laptop-code', 'Desktop & Notebook'],
    'GERAL'    => ['bg-gray-100 text-gray-700', 'fa-box', 'Geral'],
];
?>
<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-microchip text-corpBlue-600 mr-2"></i>Catálogo de Hardware (Desktop &amp; Notebook), Produtos e NF-e
            </h2>
            <p class="text-sm text-gray-500">
                Catálogo unificado com preços praticados no mercado, busca automática e <strong>ficha fiscal completa para emissão de NF-e</strong> — integrado em tempo real com <strong>Vendas</strong> e <strong>Ordens de Serviço (Assistência Técnica)</strong>.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/nova" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                <i class="fas fa-wrench mr-1"></i> Usar em Nova OS
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/nova" class="px-3.5 py-2 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-bold shadow">
                <i class="fas fa-cart-plus mr-1"></i> Usar em Nova Venda
            </a>
            <a href="<?= BASE_URL ?>/m/vendas" class="px-3 py-2 text-sm text-gray-600 hover:text-gray-900">
                <i class="fas fa-arrow-left mr-1"></i> Vendas
            </a>
        </div>
    </div>

    <!-- Formulário de Cadastro / Edição + Busca Automática de Preços & NF-e -->
    <div class="bg-white rounded-xl shadow-sm border-2 <?= $isEditing ? 'border-indigo-300 ring-2 ring-indigo-100' : 'border-corpBlue-100' ?> p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
            <div>
                <h3 class="text-sm font-bold text-corpBlue-900 uppercase">
                    <?php if ($isEditing): ?>
                        <i class="fas fa-edit mr-1 text-indigo-600"></i> Editando Item #<?= (int)$editItem['id'] ?> — <?= Security::esc($editItem['nome']) ?>
                    <?php else: ?>
                        <i class="fas fa-plus-circle mr-1"></i> Cadastrar Novo Hardware / Produto (com Busca Automática de Preço de Mercado e Dados NF-e)
                    <?php endif; ?>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Digite o nome/modelo do hardware e clique em <strong>Buscar Preço de Mercado &amp; NF-e</strong> para preencher automaticamente faixa de mercado, NCM, CEST, CFOP, CSOSN e alíquotas de MG.
                </p>
            </div>
            <?php if ($isEditing): ?>
                <a href="<?= BASE_URL ?>/m/vendas/catalogo" class="text-xs font-semibold text-gray-600 hover:text-gray-900 px-3 py-1 rounded-lg border border-gray-300">
                    <i class="fas fa-times mr-1"></i> Cancelar Edição
                </a>
            <?php endif; ?>
        </div>

        <form action="<?= BASE_URL ?>/m/vendas/salvarItemCatalogo" method="POST" id="form-catalogo-hardware" class="space-y-5 text-xs">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="ml_preco_min" id="hw-ml-min" value="<?= Security::esc((string)($editItem['ml_preco_min'] ?? '')) ?>">
            <input type="hidden" name="ml_preco_medio" id="hw-ml-med" value="<?= Security::esc((string)($editItem['ml_preco_medio'] ?? '')) ?>">
            <input type="hidden" name="ml_preco_max" id="hw-ml-max" value="<?= Security::esc((string)($editItem['ml_preco_max'] ?? '')) ?>">
            <input type="hidden" name="ml_url_referencia" id="hw-ml-url" value="<?= Security::esc((string)($editItem['ml_url_referencia'] ?? '')) ?>">
            <input type="hidden" name="ml_consultado_em" id="hw-ml-dt" value="<?= Security::esc((string)($editItem['ml_consultado_em'] ?? '')) ?>">
            <input type="hidden" name="margem_lucro_padrao" id="hw-ml-margem" value="<?= Security::esc((string)($editItem['margem_lucro_padrao'] ?? '30.00')) ?>">
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
            <?php endif; ?>

            <!-- Bloco 1: Identificação + Botões de Pesquisa Mercado Livre & NF-e -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Tipo *</label>
                    <select name="tipo" id="hw-tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="produto" <?= ($editItem['tipo'] ?? '') !== 'servico' ? 'selected' : '' ?>>Produto / Hardware</option>
                        <option value="servico" <?= ($editItem['tipo'] ?? '') === 'servico' ? 'selected' : '' ?>>Serviço / Licença</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Plataforma *</label>
                    <select name="plataforma" id="hw-plataforma" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-semibold">
                        <?php foreach (($plataformas ?? []) as $pk => $plbl): ?>
                            <option value="<?= Security::esc($pk) ?>" <?= strtoupper((string)($editItem['plataforma'] ?? 'AMBOS')) === $pk ? 'selected' : '' ?>><?= Security::esc($plbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-4">
                    <label class="block font-semibold text-gray-700 mb-1">Nome do Hardware / Produto *</label>
                    <input type="text" id="hw-nome" name="nome" required value="<?= Security::esc($editItem['nome'] ?? '') ?>"
                           placeholder="Ex.: SSD NVMe 1TB Kingston / Memória DDR4 16GB Notebook / RTX 4060"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>
                <div class="md:col-span-4 flex flex-col sm:flex-row items-stretch sm:items-end gap-2">
                    <button type="button" id="btn-pesquisar-ml-catalogo" class="flex-1 px-3 py-2 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 font-extrabold shadow-sm whitespace-nowrap">
                        <i class="fas fa-shopping-bag mr-1"></i> Pesquisar Preço no Mercado Livre
                    </button>
                    <button type="button" id="btn-buscar-mercado-hw" class="px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-sm whitespace-nowrap" title="Preencher ficha fiscal NF-e e custo estimado">
                        <i class="fas fa-file-invoice mr-1"></i> NF-e Auto
                    </button>
                </div>

                <!-- Painel de Resultado da Busca Automática -->
                <div id="box-pesquisa-hw" class="hidden md:col-span-12 p-4 rounded-xl bg-indigo-50 border border-indigo-200 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <p class="font-bold uppercase text-indigo-900">
                                <i class="fas fa-chart-bar mr-1"></i> <span id="hw-res-fonte">Pesquisa de Mercado</span>
                            </p>
                            <p id="hw-res-just" class="text-indigo-800 mt-0.5"></p>
                        </div>
                        <button type="button" id="btn-aplicar-mercado-hw" class="px-4 py-2 rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white font-bold shrink-0">
                            <i class="fas fa-magic mr-1"></i> Aplicar Preço e Dados NF-e
                        </button>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-<?= $isAdmin ? '6' : '4' ?> gap-2.5">
                        <div class="p-2.5 bg-white rounded-lg border border-indigo-100">
                            <span class="block text-gray-500">Mínimo Mercado</span>
                            <strong id="hw-res-min" class="text-sm text-gray-800">R$ 0,00</strong>
                        </div>
                        <div class="p-2.5 bg-white rounded-lg border-2 border-indigo-400">
                            <span class="block text-indigo-700 font-semibold">Preço Praticado</span>
                            <strong id="hw-res-sug" class="text-base text-indigo-950">R$ 0,00</strong>
                        </div>
                        <div class="p-2.5 bg-white rounded-lg border border-indigo-100">
                            <span class="block text-gray-500">Máximo Mercado</span>
                            <strong id="hw-res-max" class="text-sm text-gray-800">R$ 0,00</strong>
                        </div>
                        <div class="p-2.5 bg-amber-50 rounded-lg border border-amber-200">
                            <span class="block text-amber-900 font-semibold">NCM / CFOP (NF-e)</span>
                            <strong id="hw-res-fiscal" class="text-sm text-amber-950">—</strong>
                        </div>
                        <?php if ($isAdmin): ?>
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                            <span class="block text-slate-600 font-semibold">Custo Est. (Admin)</span>
                            <strong id="hw-res-custo" class="text-sm text-slate-900">R$ 0,00</strong>
                        </div>
                        <div class="p-2.5 bg-emerald-50 rounded-lg border border-emerald-300">
                            <span class="block text-emerald-800 font-semibold">Lucro Est. (Admin)</span>
                            <strong id="hw-res-lucro" class="text-sm text-emerald-900">R$ 0,00</strong>
                            <span id="hw-res-margem" class="block text-[10px] text-emerald-700"></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div id="hw-res-ofertas" class="hidden pt-2 border-t border-indigo-200 text-[11px] text-indigo-900 space-y-1"></div>
                </div>

                <div class="md:col-span-3">
                    <label class="block font-semibold text-gray-700 mb-1">Categoria</label>
                    <input type="text" list="lista-categorias-hw" id="hw-categoria" name="categoria" value="<?= Security::esc($editItem['categoria'] ?? '') ?>" placeholder="Armazenamento, Memória RAM..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <datalist id="lista-categorias-hw">
                        <?php foreach (($categoriasHardware ?? []) as $catOpt): ?>
                            <option value="<?= Security::esc($catOpt) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Marca</label>
                    <input type="text" id="hw-marca" name="marca" value="<?= Security::esc($editItem['marca'] ?? '') ?>" placeholder="Kingston, Dell, Corsair..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="md:col-span-3">
                    <label class="block font-semibold text-gray-700 mb-1">Modelo / Part Number</label>
                    <input type="text" id="hw-modelo" name="modelo" value="<?= Security::esc($editItem['modelo'] ?? '') ?>" placeholder="Ex.: NV2 500GB / DDR4-3200" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-corpBlue-900 mb-1">Preço Venda (R$) *</label>
                    <input type="text" inputmode="decimal" id="hw-preco" name="preco_padrao" required value="<?= number_format((float)($editItem['preco_padrao'] ?? 0), 2, ',', '.') ?>" class="w-full px-3 py-2 border-2 border-corpBlue-300 rounded-lg font-bold text-corpBlue-900">
                </div>
                <?php if ($isAdmin): ?>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-emerald-800 mb-1">Custo Compra (R$ Admin)</label>
                    <input type="text" inputmode="decimal" id="hw-custo" name="preco_custo" value="<?= number_format((float)($editItem['preco_custo'] ?? 0), 2, ',', '.') ?>" class="w-full px-3 py-2 border border-emerald-300 rounded-lg bg-emerald-50/40 font-semibold">
                </div>
                <?php else: ?>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Unidade</label>
                    <input type="text" id="hw-unidade" name="unidade" value="<?= Security::esc($editItem['unidade'] ?? 'UN') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                </div>
                <?php endif; ?>

                <div class="md:col-span-6">
                    <label class="block font-semibold text-gray-700 mb-1">Especificação / Descrição Técnica</label>
                    <input type="text" id="hw-desc" name="descricao_tecnica" value="<?= Security::esc($editItem['descricao_tecnica'] ?? '') ?>" placeholder="Detalhes técnicos para constar no orçamento, OS e venda" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">SKU / Código Interno</label>
                    <input type="text" name="codigo_sku" value="<?= Security::esc($editItem['codigo_sku'] ?? '') ?>" placeholder="HW-NB-001" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <?php if ($isAdmin): ?>
                <div class="md:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Unid.</label>
                    <input type="text" id="hw-unidade" name="unidade" value="<?= Security::esc($editItem['unidade'] ?? 'UN') ?>" class="w-full px-2 py-2 border border-gray-300 rounded-lg uppercase">
                </div>
                <?php endif; ?>
                <div class="md:col-span-1">
                    <label class="block font-semibold text-gray-700 mb-1">Garantia</label>
                    <input type="number" id="hw-garantia" name="garantia_meses" min="0" value="<?= (int)($editItem['garantia_meses'] ?? 12) ?>" title="Meses de garantia" class="w-full px-2 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="md:col-span-<?= $isAdmin ? '2' : '3' ?>">
                    <label class="block font-semibold text-gray-700 mb-1">
                        <input type="checkbox" name="controla_estoque" value="1" <?= !empty($editItem['controla_estoque']) ? 'checked' : '' ?>> Controlar Estoque
                    </label>
                    <input type="number" name="estoque_atual" value="<?= (int)($editItem['estoque_atual'] ?? 0) ?>" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Qtd">
                </div>
            </div>

            <!-- Bloco 2: Dados Fiscais Completos para Emissão de NF-e (SEFAZ / MG) -->
            <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="font-bold text-amber-950 uppercase">
                        <i class="fas fa-file-invoice mr-1"></i> Dados Fiscais Obrigatórios para Emissão de NF-e (Modelo 55 — SEFAZ / Nova Lima - MG)
                    </h4>
                    <span class="text-[11px] text-amber-800">Preenchidos automaticamente na busca de mercado ou editáveis manualmente</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-12 gap-3">
                    <div class="md:col-span-2">
                        <label class="block font-semibold text-amber-950 mb-1">NCM (8 dígitos) *</label>
                        <input type="text" id="hw-ncm" name="ncm" maxlength="10" value="<?= Security::esc($editItem['ncm'] ?? '') ?>" placeholder="8471.70.40" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-semibold text-amber-950 mb-1">CEST</label>
                        <input type="text" id="hw-cest" name="cest" maxlength="10" value="<?= Security::esc($editItem['cest'] ?? '') ?>" placeholder="21.031.00" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-semibold text-amber-950 mb-1">EAN / GTIN-13</label>
                        <input type="text" id="hw-ean" name="ean_gtin" maxlength="20" value="<?= Security::esc($editItem['ean_gtin'] ?? 'SEM GTIN') ?>" placeholder="SEM GTIN" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-semibold text-amber-950 mb-1">CFOP Interno (MG)</label>
                        <input type="text" id="hw-cfop-int" name="cfop_interno" maxlength="6" value="<?= Security::esc($editItem['cfop_interno'] ?? '5102') ?>" placeholder="5102" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-semibold text-amber-950 mb-1">CFOP Interestadual</label>
                        <input type="text" id="hw-cfop-ext" name="cfop_interestadual" maxlength="6" value="<?= Security::esc($editItem['cfop_interestadual'] ?? '6102') ?>" placeholder="6102" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block font-semibold text-amber-950 mb-1">Tributo Aprox. (%)</label>
                        <input type="text" id="hw-trib-aprox" name="aliquota_tributo_aprox" value="<?= number_format((float)($editItem['aliquota_tributo_aprox'] ?? 4.00), 2, ',', '.') ?>" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white">
                    </div>

                    <div class="col-span-2 md:col-span-4">
                        <label class="block font-semibold text-amber-950 mb-1">Origem da Mercadoria (Tabela A ICMS)</label>
                        <select id="hw-origem" name="origem_mercadoria" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white">
                            <?php foreach (($origens ?? []) as $ok => $olbl): ?>
                                <option value="<?= (int)$ok ?>" <?= (int)($editItem['origem_mercadoria'] ?? 2) === (int)$ok ? 'selected' : '' ?>><?= Security::esc($olbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-span-2 md:col-span-4">
                        <label class="block font-semibold text-amber-950 mb-1">CSOSN (Simples Nacional) / CST ICMS</label>
                        <select id="hw-csosn" name="csosn_cst" class="w-full px-2.5 py-2 border border-amber-300 rounded-lg bg-white">
                            <?php foreach (($csosnOptions ?? []) as $ck => $clbl): ?>
                                <option value="<?= Security::esc($ck) ?>" <?= (string)($editItem['csosn_cst'] ?? '102') === (string)$ck ? 'selected' : '' ?>><?= Security::esc($clbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label class="block font-semibold text-amber-950 mb-1">ICMS %</label>
                        <input type="text" id="hw-icms" name="aliquota_icms" value="<?= number_format((float)($editItem['aliquota_icms'] ?? 18.00), 2, ',', '.') ?>" class="w-full px-2 py-2 border border-amber-300 rounded-lg bg-white">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block font-semibold text-amber-950 mb-1">PIS %</label>
                        <input type="text" id="hw-pis" name="aliquota_pis" value="<?= number_format((float)($editItem['aliquota_pis'] ?? 0.65), 2, ',', '.') ?>" class="w-full px-2 py-2 border border-amber-300 rounded-lg bg-white">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block font-semibold text-amber-950 mb-1">COFINS %</label>
                        <input type="text" id="hw-cofins" name="aliquota_cofins" value="<?= number_format((float)($editItem['aliquota_cofins'] ?? 3.00), 2, ',', '.') ?>" class="w-full px-2 py-2 border border-amber-300 rounded-lg bg-white">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block font-semibold text-amber-950 mb-1">IPI %</label>
                        <input type="text" id="hw-ipi" name="aliquota_ipi" value="<?= number_format((float)($editItem['aliquota_ipi'] ?? 0.00), 2, ',', '.') ?>" class="w-full px-2 py-2 border border-amber-300 rounded-lg bg-white">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    <i class="fas fa-link text-corpBlue-600 mr-1"></i> Ao salvar, o item fica disponível imediatamente em <strong>Vendas &amp; Catálogo</strong> e no bloco de <strong>Peças / Hardware das Ordens de Serviço</strong>.
                </div>
                <button type="submit" class="px-6 py-2.5 <?= $isEditing ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-corpBlue-600 hover:bg-corpBlue-700' ?> text-white font-bold rounded-lg shadow">
                    <i class="fas fa-save mr-1"></i> <?= $isEditing ? 'Atualizar Item no Catálogo' : 'Salvar Hardware no Catálogo' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Filtros por Plataforma / Tipo + Busca -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="<?= BASE_URL ?>/m/vendas/catalogo" class="px-3 py-1.5 rounded-full font-semibold <?= ($filtroTipo === '' && $filtroPlataforma === '') ? 'bg-corpBlue-700 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                Todos (<?= count($itens) ?>)
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/catalogo?plataforma=DESKTOP" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroPlataforma === 'DESKTOP' ? 'bg-blue-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                <i class="fas fa-desktop mr-1"></i> Hardware Desktop
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/catalogo?plataforma=NOTEBOOK" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroPlataforma === 'NOTEBOOK' ? 'bg-purple-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                <i class="fas fa-laptop mr-1"></i> Hardware Notebook
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/catalogo?plataforma=AMBOS" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroPlataforma === 'AMBOS' ? 'bg-teal-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                <i class="fas fa-laptop-code mr-1"></i> Desktop &amp; Notebook
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/catalogo?tipo=servico" class="px-3 py-1.5 rounded-full font-semibold <?= $filtroTipo === 'servico' ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                Serviços / Licenças
            </a>
        </div>
        <form method="GET" action="<?= BASE_URL ?>/m/vendas/catalogo" class="flex gap-2">
            <?php if ($filtroPlataforma !== ''): ?><input type="hidden" name="plataforma" value="<?= Security::esc($filtroPlataforma) ?>"><?php endif; ?>
            <?php if ($filtroTipo !== ''): ?><input type="hidden" name="tipo" value="<?= Security::esc($filtroTipo) ?>"><?php endif; ?>
            <input type="text" name="q" value="<?= Security::esc($busca) ?>" placeholder="Buscar por nome, marca, NCM, SKU..." class="px-3 py-1.5 text-xs border border-gray-300 rounded-lg w-60 bg-white">
            <button type="submit" class="px-3 py-1.5 bg-gray-800 text-white rounded-lg text-xs font-semibold hover:bg-gray-900">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>

    <!-- Tabela de Itens do Catálogo -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Plataforma</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Hardware / Produto &amp; Especificação</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-amber-800 uppercase">Dados Fiscais NF-e</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Preço Mercado</th>
                        <?php if ($isAdmin): ?>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-emerald-700 uppercase">Custo / Lucro (Admin)</th>
                        <?php endif; ?>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Estoque</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($itens)): ?>
                        <tr><td colspan="<?= $isAdmin ? 8 : 7 ?>" class="px-6 py-8 text-center text-gray-400">Nenhum item encontrado com os filtros informados.</td></tr>
                    <?php else: foreach ($itens as $it):
                        $platKey = strtoupper((string)($it['plataforma'] ?? 'GERAL'));
                        [$pCls, $pIco, $pLbl] = $platBadge[$platKey] ?? $platBadge['GERAL'];
                        $preco = (float)($it['preco_padrao'] ?? 0);
                        $custo = (float)($it['preco_custo'] ?? 0);
                        $aliqTrib = (float)($it['aliquota_tributo_aprox'] ?? 4.00);
                        $lucro = round($preco - ($preco * ($aliqTrib / 100)) - $custo, 2);
                        $margem = $preco > 0 ? round(($lucro / $preco) * 100, 1) : 0.0;
                    ?>
                    <tr class="hover:bg-gray-50 <?= empty($it['ativo']) ? 'opacity-60' : '' ?>">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold inline-flex items-center gap-1 <?= $pCls ?>">
                                <i class="fas <?= $pIco ?>"></i> <?= $pLbl ?>
                            </span>
                            <div class="text-[11px] text-gray-500 mt-1"><?= Security::esc($it['categoria'] ?: 'Geral') ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900">
                                <?= Security::esc($it['nome']) ?>
                                <?php if (!empty($it['codigo_sku'])): ?>
                                    <span class="ml-1 text-[10px] font-mono px-1.5 py-0.5 rounded bg-gray-100 text-gray-600"><?= Security::esc($it['codigo_sku']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($it['marca']) || !empty($it['modelo'])): ?>
                                <div class="text-xs text-corpBlue-800 font-medium">
                                    <?= Security::esc(trim(($it['marca'] ?? '') . ' ' . ($it['modelo'] ?? ''))) ?>
                                    <?php if (!empty($it['garantia_meses'])): ?>
                                        · <span class="text-gray-500">Garantia: <?= (int)$it['garantia_meses'] ?>m</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($it['descricao_tecnica'])): ?>
                                <div class="text-xs text-gray-500 mt-0.5"><?= Security::esc($it['descricao_tecnica']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-[11px] font-mono whitespace-nowrap">
                            <?php if (!empty($it['ncm'])): ?>
                                <div class="text-amber-950 font-bold">NCM: <?= Security::esc($it['ncm']) ?></div>
                                <div class="text-gray-600">
                                    CFOP: <?= Security::esc($it['cfop_interno'] ?? '5102') ?>/<?= Security::esc($it['cfop_interestadual'] ?? '6102') ?> · CSOSN: <?= Security::esc($it['csosn_cst'] ?? '102') ?>
                                </div>
                                <div class="text-gray-500">
                                    <?= !empty($it['cest']) ? ('CEST: ' . Security::esc($it['cest']) . ' · ') : '' ?>Orig: <?= (int)($it['origem_mercadoria'] ?? 0) ?> · <?= Security::esc($it['ean_gtin'] ?? 'SEM GTIN') ?>
                                </div>
                            <?php else: ?>
                                <span class="text-gray-400 font-sans">Serviço / Sem NCM</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-gray-900 whitespace-nowrap">
                            <?= UI::money($preco) ?>
                            <div class="text-[10px] text-gray-400 font-normal">/ <?= Security::esc($it['unidade']) ?></div>
                            <?php if (!empty($it['ml_preco_medio']) && !empty($it['ml_consultado_em'])): ?>
                                <div class="mt-1 text-[10px] font-normal text-amber-700">
                                    <?php if (!empty($it['ml_url_referencia'])): ?>
                                        <a href="<?= Security::esc($it['ml_url_referencia']) ?>" target="_blank" rel="noopener noreferrer" class="hover:underline" title="Última consulta Mercado Livre: <?= UI::date($it['ml_consultado_em'], true) ?>">
                                            <i class="fas fa-shopping-bag mr-0.5"></i> ML Méd: <?= UI::money($it['ml_preco_medio']) ?>
                                        </a>
                                    <?php else: ?>
                                        <i class="fas fa-shopping-bag mr-0.5"></i> ML Méd: <?= UI::money($it['ml_preco_medio']) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <?php if ($isAdmin): ?>
                        <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                            <div class="text-gray-500">Custo: <?= UI::money($custo) ?></div>
                            <div class="font-bold <?= $lucro >= 0 ? 'text-emerald-700' : 'text-red-700' ?>">
                                Lucro: <?= UI::money($lucro) ?> (<?= number_format($margem, 1, ',', '.') ?>%)
                            </div>
                        </td>
                        <?php endif; ?>
                        <td class="px-4 py-3 text-center text-xs text-gray-600 whitespace-nowrap">
                            <?= !empty($it['controla_estoque']) ? (int)$it['estoque_atual'] . ' ' . Security::esc($it['unidade']) : 'Sob demanda' ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($isAdmin): ?>
                            <form action="<?= BASE_URL ?>/m/vendas/toggleItemCatalogo/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-bold <?= !empty($it['ativo']) ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-gray-200 text-gray-600 hover:bg-gray-300' ?>">
                                    <?= !empty($it['ativo']) ? 'Ativo' : 'Inativo' ?>
                                </button>
                            </form>
                            <?php else: ?>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= !empty($it['ativo']) ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' ?>">
                                    <?= !empty($it['ativo']) ? 'Ativo' : 'Inativo' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            <a href="<?= BASE_URL ?>/m/vendas/catalogo?editar=<?= (int)$it['id'] ?>" class="inline-flex items-center px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold" title="Editar item">
                                <i class="fas fa-edit mr-1"></i> Editar
                            </a>
                            <?php if ($isAdmin): ?>
                            <form action="<?= BASE_URL ?>/m/vendas/excluirItemCatalogo/<?= (int)$it['id'] ?>" method="POST" class="inline"
                                  data-confirm="Excluir permanentemente o item &quot;<?= Security::esc($it['nome']) ?>&quot; do catálogo?"
                                  data-confirm-title="Excluir item do catálogo?" data-confirm-button="Sim, excluir">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" data-no-loading class="inline-flex items-center px-2 py-1 rounded bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold" title="Excluir item">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const fNome = document.getElementById('hw-nome');
    const fPlat = document.getElementById('hw-plataforma');
    const fCat = document.getElementById('hw-categoria');
    const fPreco = document.getElementById('hw-preco');
    const fNcm = document.getElementById('hw-ncm');
    const fCest = document.getElementById('hw-cest');
    const fEan = document.getElementById('hw-ean');
    const fCfopInt = document.getElementById('hw-cfop-int');
    const fCfopExt = document.getElementById('hw-cfop-ext');
    const fOrigem = document.getElementById('hw-origem');
    const fCsosn = document.getElementById('hw-csosn');
    const fIcms = document.getElementById('hw-icms');
    const fPis = document.getElementById('hw-pis');
    const fCofins = document.getElementById('hw-cofins');
    const fIpi = document.getElementById('hw-ipi');
    const fTribAprox = document.getElementById('hw-trib-aprox');
    const fGarantia = document.getElementById('hw-garantia');
    <?php if ($isAdmin): ?>
    const fCusto = document.getElementById('hw-custo');
    <?php endif; ?>

    const btnBuscar = document.getElementById('btn-buscar-mercado-hw');
    const boxRes = document.getElementById('box-pesquisa-hw');
    const btnAplicar = document.getElementById('btn-aplicar-mercado-hw');
    let ultimaPesquisa = null;

    function fmtMoney(v) {
        return 'R$ ' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function fmtInput(v) {
        return Number(v || 0).toFixed(2).replace('.', ',');
    }

    btnBuscar?.addEventListener('click', async () => {
        const nome = (fNome?.value || '').trim();
        if (!nome) {
            alert('Digite o nome ou modelo do hardware para buscar preços praticados no mercado.');
            fNome?.focus();
            return;
        }
        btnBuscar.disabled = true;
        const origHtml = btnBuscar.innerHTML;
        btnBuscar.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Pesquisando mercado...';

        try {
            const params = new URLSearchParams();
            params.set('nome', nome);
            params.set('plataforma', fPlat?.value || '');
            <?php if ($isAdmin): ?>
            if (fCusto && fCusto.value.trim() !== '' && fCusto.value.trim() !== '0,00') {
                params.set('preco_custo', fCusto.value);
            }
            <?php endif; ?>

            const resp = await fetch('<?= BASE_URL ?>/m/vendas/buscarPrecoHardware?' + params.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            if (!data.ok || !data.pesquisa) throw new Error(data.message || 'Falha na consulta.');

            const p = data.pesquisa;
            ultimaPesquisa = p;

            document.getElementById('hw-res-fonte').textContent = p.fonte_pesquisa || 'Pesquisa de Mercado';
            document.getElementById('hw-res-just').textContent = p.justificativa || '';
            document.getElementById('hw-res-min').textContent = fmtMoney(p.preco_minimo);
            document.getElementById('hw-res-sug').textContent = fmtMoney(p.preco_sugerido);
            document.getElementById('hw-res-max').textContent = fmtMoney(p.preco_maximo);
            document.getElementById('hw-res-fiscal').textContent = 'NCM ' + (p.ncm || '-') + ' · CFOP ' + (p.cfop_interno || '5102');

            <?php if ($isAdmin): ?>
            if (p.preco_custo_estimado !== undefined) {
                document.getElementById('hw-res-custo').textContent = fmtMoney(p.preco_custo_estimado);
                document.getElementById('hw-res-lucro').textContent = fmtMoney(p.lucro_liquido);
                document.getElementById('hw-res-margem').textContent = Number(p.margem_lucro_pct || 0).toFixed(1).replace('.', ',') + '% margem líquida';
            }
            <?php endif; ?>

            const ofertasEl = document.getElementById('hw-res-ofertas');
            if (Array.isArray(p.referencias_mercado) && p.referencias_mercado.length > 0) {
                ofertasEl.innerHTML = '<strong>Referências encontradas no mercado ao vivo:</strong> ' + p.referencias_mercado.map((r) => {
                    const tit = String(r.titulo || '').replace(/</g, '&lt;');
                    return `<span class="inline-block mr-3">&bull; ${tit} (<strong>${fmtMoney(r.preco)}</strong>)</span>`;
                }).join('');
                ofertasEl.classList.remove('hidden');
            } else {
                ofertasEl.classList.add('hidden');
            }

            boxRes.classList.remove('hidden');
        } catch (err) {
            alert('Não foi possível consultar o preço de mercado agora. Tente novamente.');
        } finally {
            btnBuscar.disabled = false;
            btnBuscar.innerHTML = origHtml;
        }
    });

    btnAplicar?.addEventListener('click', () => {
        if (!ultimaPesquisa) return;
        const p = ultimaPesquisa;
        if (fPreco) fPreco.value = fmtInput(p.preco_sugerido);
        if (fPlat && p.plataforma_sugerida) fPlat.value = p.plataforma_sugerida;
        if (fCat && p.categoria_sugerida) fCat.value = p.categoria_sugerida;
        if (fNcm && p.ncm) fNcm.value = p.ncm;
        if (fCest) fCest.value = p.cest || '';
        if (fEan && p.ean_gtin) fEan.value = p.ean_gtin;
        if (fCfopInt && p.cfop_interno) fCfopInt.value = p.cfop_interno;
        if (fCfopExt && p.cfop_interestadual) fCfopExt.value = p.cfop_interestadual;
        if (fOrigem && p.origem_mercadoria !== undefined) fOrigem.value = String(p.origem_mercadoria);
        if (fCsosn && p.csosn_cst) fCsosn.value = p.csosn_cst;
        if (fIcms && p.aliquota_icms !== undefined) fIcms.value = fmtInput(p.aliquota_icms);
        if (fPis && p.aliquota_pis !== undefined) fPis.value = fmtInput(p.aliquota_pis);
        if (fCofins && p.aliquota_cofins !== undefined) fCofins.value = fmtInput(p.aliquota_cofins);
        if (fIpi && p.aliquota_ipi !== undefined) fIpi.value = fmtInput(p.aliquota_ipi);
        if (fTribAprox && p.aliquota_tributo_aprox !== undefined) fTribAprox.value = fmtInput(p.aliquota_tributo_aprox);
        if (fGarantia && p.garantia_meses !== undefined) fGarantia.value = String(p.garantia_meses);
        <?php if ($isAdmin): ?>
        if (fCusto && p.preco_custo_estimado !== undefined) fCusto.value = fmtInput(p.preco_custo_estimado);
        <?php endif; ?>
    });

    document.getElementById('btn-pesquisar-ml-catalogo')?.addEventListener('click', () => {
        if (typeof window.openMercadoLivreModal !== 'function') return;
        window.openMercadoLivreModal({
            termo: (fNome?.value || '').trim(),
            plataforma: fPlat?.value || '',
            decimalFormat: 'br',
            defaultMargin: Number(document.getElementById('hw-ml-margem')?.value || 0),
            targetPriceInput: fPreco,
            targetDescInput: fNome,
            onApply: (payload) => {
                const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
                setVal('hw-ml-min', Number(payload.menor_preco || 0).toFixed(2));
                setVal('hw-ml-med', Number(payload.preco_medio || 0).toFixed(2));
                setVal('hw-ml-max', Number(payload.maior_preco || 0).toFixed(2));
                setVal('hw-ml-url', payload.url_referencia || '');
                setVal('hw-ml-dt', payload.consultado_em || '');
                setVal('hw-ml-margem', Number(payload.margem_pct || 0).toFixed(2));
                if (payload.fiscal_sugerido) {
                    const fs = payload.fiscal_sugerido;
                    if (fNcm && !fNcm.value && fs.ncm) fNcm.value = fs.ncm;
                    if (fCest && !fCest.value && fs.cest) fCest.value = fs.cest;
                    if (fCat && !fCat.value && fs.categoria_sugerida) fCat.value = fs.categoria_sugerida;
                    if (fPlat && fs.plataforma_sugerida) fPlat.value = fs.plataforma_sugerida;
                }
            }
        });
    });
})();
</script>
