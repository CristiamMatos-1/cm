<?php
use app\Helpers\Security;
$csrf = Security::esc($csrf_token ?? '');
$editMode = !empty($venda);
$vendaData = $venda ?? [];
$vendaItensData = $vendaItens ?? [];
$selectedClienteId = $editMode ? (int)($vendaData['cliente_id'] ?? 0) : (int)($prefillCli ?? 0);
$selectedForma = (string)($vendaData['forma_pagamento'] ?? 'pix');
$formAction = $editMode ? (BASE_URL . '/m/vendas/atualizar/' . (int)$vendaData['id']) : (BASE_URL . '/m/vendas/criar');
$catalogoJson = json_encode($catalogo ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$itensIniciaisJson = json_encode($vendaItensData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><?= $editMode ? ('Editar Venda ' . Security::esc($vendaData['codigo_venda'] ?? '')) : 'Nova Venda' ?></h2>
            <p class="text-sm text-gray-500">Selecione produtos/serviços do catálogo ou cadastre novos itens na hora sem sair desta tela.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/vendas<?= $editMode ? ('/ver/' . (int)$vendaData['id']) : '' ?>" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-arrow-left mr-1"></i> Voltar</a>
    </div>

    <form action="<?= $formAction ?>" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="venda_cliente_id" class="block text-sm font-semibold text-gray-700">Cliente *</label>
                    <button type="button" onclick="window.openQuickClientModal('#venda_cliente_id')" class="text-xs font-semibold text-corpBlue-600 hover:underline">
                        <i class="fas fa-user-plus mr-0.5"></i> + Novo Cliente
                    </button>
                </div>
                <select id="venda_cliente_id" name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm">
                    <option value="">Selecione o cliente...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $selectedClienteId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= Security::esc($c['nome']) ?> (<?= Security::esc($c['cpf_cnpj']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Forma de Pagamento Sugerida</label>
                <select name="forma_pagamento" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm">
                    <option value="pix" <?= $selectedForma === 'pix' ? 'selected' : '' ?>>Pix (Mercado Pago)</option>
                    <option value="cartao" <?= $selectedForma === 'cartao' ? 'selected' : '' ?>>Cartão de Crédito (Mercado Pago)</option>
                    <option value="boleto" <?= $selectedForma === 'boleto' ? 'selected' : '' ?>>Boleto / Transferência</option>
                    <option value="pagar_depois" <?= $selectedForma === 'pagar_depois' ? 'selected' : '' ?>>Pagar Depois / Faturado</option>
                </select>
            </div>
        </div>

        <!-- Seleção rápida do Catálogo de Hardware (Desktop/Notebook) + Cadastro Inline -->
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase text-slate-700"><i class="fas fa-microchip mr-1"></i> Catálogo Unificado de Hardware (Desktop / Notebook) &amp; Produtos</span>
                <div class="flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/m/vendas/catalogo" target="_blank" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-semibold">
                        <i class="fas fa-external-link-alt mr-1"></i> Gerenciar Catálogo NF-e
                    </a>
                    <button type="button" onclick="document.getElementById('modal-novo-item-catalogo').classList.remove('hidden')" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow">
                        <i class="fas fa-plus mr-1"></i> + Novo Hardware / Item no Catálogo
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                <select id="catalogo-plat-filter" onchange="renderCatalogoPicker()" class="sm:col-span-3 px-3 py-2 border border-gray-300 rounded-lg bg-white text-xs font-semibold">
                    <option value="">Todas as Plataformas</option>
                    <option value="DESKTOP">Hardware Desktop</option>
                    <option value="NOTEBOOK">Hardware Notebook</option>
                    <option value="AMBOS">Desktop &amp; Notebook</option>
                    <option value="SERVICO">Serviços / Licenças</option>
                </select>
                <select id="catalogo-picker" class="sm:col-span-5 px-3 py-2 border border-gray-300 rounded-lg bg-white text-xs">
                    <option value="">Escolha um hardware, produto ou serviço salvo no catálogo...</option>
                </select>
                <button type="button" onclick="addSelectedCatalogoItem()" class="sm:col-span-2 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow whitespace-nowrap">
                    <i class="fas fa-cart-plus mr-1"></i> Inserir
                </button>
                <button type="button" onclick="addBlankVendaRow()" class="sm:col-span-2 px-3 py-2 rounded-lg bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-semibold whitespace-nowrap">
                    + Linha Avulsa
                </button>
            </div>
        </div>

        <!-- Tabela de Itens da Venda -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs" id="venda-itens-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold text-gray-500 uppercase">Tipo</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-500 uppercase">Descrição *</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-500 uppercase w-20">Unid.</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-500 uppercase w-24">Qtd *</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-500 uppercase w-32">Valor Unit. (R$) *</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-500 uppercase w-28">Subtotal</th>
                        <th class="px-2 py-2 w-10"></th>
                    </tr>
                </thead>
                <tbody id="venda-itens-body" class="divide-y divide-gray-100"></tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end pt-3 border-t border-gray-100">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Observações / Garantia / Condições de Entrega</label>
                <textarea name="observacoes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Prazo de entrega, garantia, observações fiscais..."><?= Security::esc($vendaData['observacoes'] ?? '') ?></textarea>
            </div>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2 text-sm">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal:</span>
                    <strong id="venda-subtotal">R$ 0,00</strong>
                </div>
                <div class="flex justify-between items-center gap-2 text-gray-600">
                    <label for="valor_desconto" class="text-xs">Desconto (R$):</label>
                    <input type="number" step="0.01" min="0" name="valor_desconto" id="valor_desconto" value="<?= number_format((float)($vendaData['valor_desconto'] ?? 0), 2, '.', '') ?>" oninput="recalcVenda()" class="w-28 px-2 py-1 border border-gray-300 rounded text-right text-xs">
                </div>
                <div class="flex justify-between text-base font-extrabold text-corpBlue-900 pt-2 border-t border-slate-200">
                    <span>TOTAL:</span>
                    <span id="venda-total">R$ 0,00</span>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="<?= BASE_URL ?>/m/vendas" class="px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700">Cancelar</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-sm font-bold shadow">
                <i class="fas fa-check-circle mr-1"></i> <?= $editMode ? 'Salvar Alterações da Venda' : 'Registrar Venda e Notificar Cliente' ?>
            </button>
        </div>
    </form>
</div>

<!-- Modal Inline: + Novo Hardware / Item no Catálogo (com Busca Automática de Preço & NF-e) -->
<div id="modal-novo-item-catalogo" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="bg-indigo-800 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="text-sm font-bold"><i class="fas fa-microchip mr-2"></i> Novo Hardware / Item no Catálogo (Vendas + OS + NF-e)</h3>
            <button type="button" onclick="document.getElementById('modal-novo-item-catalogo').classList.add('hidden')" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <form id="form-novo-item-catalogo" class="p-5 space-y-3 text-xs">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div id="cat-modal-alert" class="hidden p-2.5 rounded bg-red-50 border border-red-200 text-red-700"></div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Tipo *</label>
                    <select name="tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="produto">Produto / Hardware</option>
                        <option value="servico">Serviço / Licença</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Plataforma</label>
                    <select name="plataforma" id="modal-hw-plat" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="DESKTOP">Hardware Desktop</option>
                        <option value="NOTEBOOK">Hardware Notebook</option>
                        <option value="AMBOS" selected>Desktop &amp; Notebook</option>
                        <option value="GERAL">Geral / Serviço</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Nome do Hardware / Item *</label>
                    <div class="flex gap-2">
                        <input type="text" id="modal-hw-nome" name="nome" required placeholder="Ex.: SSD NVMe 1TB / Memória DDR4 16GB Notebook" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg">
                        <button type="button" id="btn-modal-buscar-hw" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold whitespace-nowrap">
                            <i class="fas fa-search-dollar mr-1"></i> Buscar Preço &amp; NF-e
                        </button>
                    </div>
                    <p id="modal-hw-info" class="hidden text-[11px] text-indigo-700 mt-1 font-medium"></p>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Categoria</label>
                    <input type="text" id="modal-hw-cat" name="categoria" placeholder="Armazenamento, Memória RAM..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Marca / Modelo</label>
                    <input type="text" name="marca" placeholder="Kingston, Crucial, Dell..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Preço Venda (R$) *</label>
                    <input type="number" step="0.01" min="0" id="modal-hw-preco" name="preco_padrao" required value="0.00" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-bold">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Unidade</label>
                    <input type="text" name="unidade" value="UN" class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                </div>
                <div>
                    <label class="block font-semibold text-amber-900 mb-1">NCM (NF-e)</label>
                    <input type="text" id="modal-hw-ncm" name="ncm" placeholder="8471.70.40" class="w-full px-3 py-2 border border-amber-300 rounded-lg font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-amber-900 mb-1">CFOP MG / CSOSN</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" id="modal-hw-cfop" name="cfop_interno" value="5102" class="w-full px-2 py-2 border border-amber-300 rounded-lg font-mono">
                        <input type="text" id="modal-hw-csosn" name="csosn_cst" value="102" class="w-full px-2 py-2 border border-amber-300 rounded-lg font-mono">
                    </div>
                </div>
                <input type="hidden" id="modal-hw-cest" name="cest" value="">
                <?php if (!empty($isAdmin)): ?>
                <input type="hidden" id="modal-hw-custo" name="preco_custo" value="0">
                <?php endif; ?>
                <div class="col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Descrição Técnica</label>
                    <textarea name="descricao_tecnica" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-novo-item-catalogo').classList.add('hidden')" class="px-4 py-2 border border-gray-300 rounded-lg font-semibold">Cancelar</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow">Salvar no Catálogo e Inserir na Venda</button>
            </div>
        </form>
    </div>
</div>

<script>
const CATALOGO = <?= $catalogoJson ?>;
const ITENS_INICIAIS = <?= $itensIniciaisJson ?>;
function renderCatalogoPicker() {
    const sel = document.getElementById('catalogo-picker');
    const platFilter = (document.getElementById('catalogo-plat-filter')?.value || '').toUpperCase();
    sel.innerHTML = '<option value="">Escolha um hardware, produto ou serviço salvo no catálogo...</option>';
    CATALOGO.forEach(item => {
        const plat = String(item.plataforma || 'GERAL').toUpperCase();
        if (platFilter === 'SERVICO' && item.tipo !== 'servico') return;
        if (platFilter === 'DESKTOP' && plat !== 'DESKTOP' && plat !== 'AMBOS') return;
        if (platFilter === 'NOTEBOOK' && plat !== 'NOTEBOOK' && plat !== 'AMBOS') return;
        if (platFilter === 'AMBOS' && plat !== 'AMBOS') return;
        const opt = document.createElement('option');
        opt.value = item.id;
        const tag = item.tipo === 'servico' ? 'SERVIÇO' : (plat === 'GERAL' ? 'PRODUTO' : plat);
        const ncmTag = item.ncm ? ' [NCM ' + item.ncm + ']' : '';
        opt.textContent = '[' + tag + '] ' + item.nome + ncmTag + ' — R$ ' + Number(item.preco_padrao).toFixed(2).replace('.', ',');
        sel.appendChild(opt);
    });
}
function addVendaRow(item) {
    const tbody = document.getElementById('venda-itens-body');
    const tr = document.createElement('tr');
    const tipo = item ? (item.tipo || 'produto') : 'produto';
    const desc = item ? (item.descricao || item.nome || '') : '';
    const un = item ? (item.unidade || 'UN') : 'UN';
    const qty = item && item.quantidade ? Number(item.quantidade) : 1;
    const val = item ? Number(item.valor_unitario ?? item.preco_padrao ?? 0).toFixed(2) : '0.00';
    const cid = item ? (item.catalogo_item_id ?? item.id ?? '') : '';
    tr.innerHTML = `
        <td class="px-2 py-2">
            <input type="hidden" name="item_catalogo_id[]" value="${cid}">
            <select name="item_tipo[]" class="px-2 py-1.5 border border-gray-300 rounded bg-white">
                <option value="produto" ${tipo === 'produto' ? 'selected' : ''}>Produto</option>
                <option value="servico" ${tipo === 'servico' ? 'selected' : ''}>Serviço</option>
            </select>
        </td>
        <td class="px-2 py-2"><input type="text" name="item_descricao[]" required value="${String(desc).replace(/"/g, '&quot;')}" class="w-full px-2 py-1.5 border border-gray-300 rounded desc-input"></td>
        <td class="px-2 py-2"><input type="text" name="item_unidade[]" value="${String(un).replace(/"/g, '&quot;')}" class="w-full px-2 py-1.5 border border-gray-300 rounded uppercase"></td>
        <td class="px-2 py-2"><input type="number" step="0.01" min="0.01" name="item_quantidade[]" value="${qty}" oninput="recalcVenda()" class="w-full px-2 py-1.5 border border-gray-300 rounded qty-input"></td>
        <td class="px-2 py-2">
            <div class="flex items-center gap-1">
                <input type="number" step="0.01" min="0" name="item_valor[]" value="${val}" oninput="recalcVenda()" class="w-full px-2 py-1.5 border border-gray-300 rounded val-input">
                <button type="button" class="btn-row-ml shrink-0 px-2 py-1.5 rounded bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold" title="Pesquisar Preço no Mercado Livre">
                    <i class="fas fa-shopping-bag"></i>
                </button>
            </div>
        </td>
        <td class="px-2 py-2 text-right font-bold row-sub">R$ 0,00</td>
        <td class="px-2 py-2 text-center"><button type="button" onclick="this.closest('tr').remove(); recalcVenda();" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
    tr.querySelector('.btn-row-ml')?.addEventListener('click', function () {
        if (typeof window.openMercadoLivreModal !== 'function') return;
        const descInput = tr.querySelector('.desc-input');
        const valInput = tr.querySelector('.val-input');
        window.openMercadoLivreModal({
            termo: descInput?.value || '',
            decimalFormat: 'en',
            targetPriceInput: valInput,
            targetDescInput: descInput,
            onApply: () => recalcVenda(),
        });
    });
    recalcVenda();
}
function addBlankVendaRow() { addVendaRow(null); }
function addSelectedCatalogoItem() {
    const id = document.getElementById('catalogo-picker').value;
    const found = CATALOGO.find(i => String(i.id) === String(id));
    if (found) addVendaRow(found);
}
function recalcVenda() {
    let sub = 0;
    document.querySelectorAll('#venda-itens-body tr').forEach(tr => {
        const q = parseFloat(tr.querySelector('.qty-input')?.value || 0);
        const v = parseFloat(tr.querySelector('.val-input')?.value || 0);
        const s = q * v;
        sub += s;
        tr.querySelector('.row-sub').textContent = 'R$ ' + s.toFixed(2).replace('.', ',');
    });
    const desc = parseFloat(document.getElementById('valor_desconto')?.value || 0);
    const total = Math.max(0, sub - desc);
    document.getElementById('venda-subtotal').textContent = 'R$ ' + sub.toFixed(2).replace('.', ',');
    document.getElementById('venda-total').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
}

document.getElementById('btn-modal-buscar-hw')?.addEventListener('click', async function() {
    const nome = (document.getElementById('modal-hw-nome')?.value || '').trim();
    if (!nome) return;
    this.disabled = true;
    const orig = this.innerHTML;
    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    try {
        const params = new URLSearchParams({ nome, plataforma: document.getElementById('modal-hw-plat')?.value || '' });
        const resp = await fetch('<?= BASE_URL ?>/m/vendas/buscarPrecoHardware?' + params.toString(), {
            method: 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await resp.json();
        if (data.ok && data.pesquisa) {
            const p = data.pesquisa;
            document.getElementById('modal-hw-preco').value = Number(p.preco_sugerido || 0).toFixed(2);
            if (p.plataforma_sugerida) document.getElementById('modal-hw-plat').value = p.plataforma_sugerida;
            if (p.categoria_sugerida) document.getElementById('modal-hw-cat').value = p.categoria_sugerida;
            if (p.ncm) document.getElementById('modal-hw-ncm').value = p.ncm;
            if (p.cest !== undefined) document.getElementById('modal-hw-cest').value = p.cest || '';
            if (p.cfop_interno) document.getElementById('modal-hw-cfop').value = p.cfop_interno;
            if (p.csosn_cst) document.getElementById('modal-hw-csosn').value = p.csosn_cst;
            <?php if (!empty($isAdmin)): ?>
            const fC = document.getElementById('modal-hw-custo');
            if (fC && p.preco_custo_estimado !== undefined) fC.value = Number(p.preco_custo_estimado).toFixed(2);
            <?php endif; ?>
            const info = document.getElementById('modal-hw-info');
            info.textContent = 'Mercado: R$ ' + Number(p.preco_minimo).toFixed(2).replace('.', ',') + ' a R$ ' + Number(p.preco_maximo).toFixed(2).replace('.', ',') + ' · NCM ' + p.ncm + ' (' + p.fonte_pesquisa + ')';
            info.classList.remove('hidden');
        }
    } finally {
        this.disabled = false;
        this.innerHTML = orig;
    }
});

document.getElementById('form-novo-item-catalogo').addEventListener('submit', async function(e) {
    e.preventDefault();
    const alertEl = document.getElementById('cat-modal-alert');
    alertEl.classList.add('hidden');
    try {
        const resp = await fetch('<?= BASE_URL ?>/m/vendas/catalogoRapido', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(this)
        });
        const json = await resp.json();
        if (!resp.ok || !json.success) throw new Error(json.message || 'Erro ao salvar item.');
        CATALOGO.push(json.item);
        renderCatalogoPicker();
        addVendaRow(json.item);
        this.reset();
        document.getElementById('modal-novo-item-catalogo').classList.add('hidden');
    } catch (err) {
        alertEl.textContent = err.message;
        alertEl.classList.remove('hidden');
    }
});

renderCatalogoPicker();
if (Array.isArray(ITENS_INICIAIS) && ITENS_INICIAIS.length > 0) {
    ITENS_INICIAIS.forEach(it => addVendaRow(it));
} else {
    addBlankVendaRow();
}
</script>
