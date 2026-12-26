<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$inputClass = 'w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-corpBlue-500';
$catalogoJson = json_encode($catalogo ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Criar Novo Orçamento</h2>
        <a href="<?= BASE_URL ?>/admin/orcamentos" class="text-gray-500 hover:text-gray-700 text-sm">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form action="<?= BASE_URL ?>/admin/salvarOrcamento" method="POST">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="cliente_id" class="block text-sm font-medium text-gray-700">Cliente *</label>
                        <button type="button" onclick="window.openQuickClientModal('#cliente_id')" class="text-xs font-semibold text-corpBlue-600 hover:underline">
                            <i class="fas fa-user-plus mr-0.5"></i> + Novo Cliente
                        </button>
                    </div>
                    <select id="cliente_id" name="cliente_id" required class="<?= $inputClass ?>">
                        <option value="">Selecione um cliente...</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?= (int)$cliente['id'] ?>"><?= Security::esc($cliente['nome']) ?><?= !empty($cliente['cpf_cnpj']) ? ' (' . Security::esc($cliente['cpf_cnpj']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="ticket_id" class="block text-sm font-medium text-gray-700 mb-1">Vincular a chamado existente (opcional)</label>
                    <select id="ticket_id" name="ticket_id" class="<?= $inputClass ?>">
                        <option value="">Nenhum chamado vinculado</option>
                        <?php foreach ($chamados_abertos as $chamado): ?>
                            <option value="<?= (int)$chamado['id'] ?>">
                                #<?= (int)$chamado['id'] ?> - <?= Security::esc($chamado['cliente_nome']) ?> (<?= Security::esc(ucfirst($chamado['status'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="titulo" class="block text-sm font-medium text-gray-700 mb-1">Título do orçamento *</label>
                    <input type="text" id="titulo" name="titulo" required maxlength="150" class="<?= $inputClass ?>" placeholder="Ex: Upgrade de SSD e Memória RAM">
                </div>

                <div class="md:col-span-2">
                    <label for="descricao" class="block text-sm font-medium text-gray-700 mb-1">Descrição detalhada *</label>
                    <textarea id="descricao" name="descricao" rows="4" required class="<?= $inputClass ?>"></textarea>
                </div>

                <div>
                    <label for="data_validade" class="block text-sm font-medium text-gray-700 mb-1">Validade da proposta</label>
                    <input type="date" id="data_validade" name="data_validade" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="<?= $inputClass ?>">
                </div>
                <div class="hidden md:block"></div>

                <!-- Itens do Catálogo / Serviços e Peças (opcional na criação) -->
                <div class="md:col-span-2 p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase text-slate-700"><i class="fas fa-boxes mr-1 text-corpBlue-600"></i> Itens do Orçamento (Catálogo ou Avulsos)</span>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="openMlForNewBudgetRow()" class="px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-extrabold shadow-sm">
                                <i class="fas fa-shopping-bag mr-1"></i> Pesquisar Preço no Mercado Livre
                            </button>
                            <button type="button" onclick="addBudgetItemRow(null)" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-semibold">
                                <i class="fas fa-plus mr-1"></i> Adicionar Linha Manual
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <select id="orc-catalogo-picker" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm">
                            <option value="">Selecionar produto/serviço do catálogo...</option>
                        </select>
                        <button type="button" onclick="addSelectedCatalogItemToBudget()" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow whitespace-nowrap">
                            <i class="fas fa-cart-plus mr-1"></i> Inserir Item
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs hidden" id="orc-itens-table">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-2 py-2 text-left font-semibold text-gray-500 uppercase">Tipo</th>
                                    <th class="px-2 py-2 text-left font-semibold text-gray-500 uppercase">Descrição</th>
                                    <th class="px-2 py-2 text-left font-semibold text-gray-500 uppercase w-20">Qtd</th>
                                    <th class="px-2 py-2 text-left font-semibold text-gray-500 uppercase w-40">Valor Unit. (R$)</th>
                                    <th class="px-2 py-2 text-right font-semibold text-gray-500 uppercase w-28">Subtotal</th>
                                    <th class="px-2 py-2 w-8"></th>
                                </tr>
                            </thead>
                            <tbody id="orc-itens-body" class="divide-y divide-gray-100 bg-white"></tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <label for="valor_pecas" class="block text-sm font-medium text-gray-700">Valor de peças (R$)</label>
                        <button type="button" onclick="window.openMercadoLivreModal && window.openMercadoLivreModal({ termo: document.getElementById('titulo')?.value || '', decimalFormat: 'br', targetPriceInput: '#valor_pecas' })"
                                class="text-[11px] font-bold px-2 py-0.5 rounded bg-amber-400 hover:bg-amber-500 text-slate-950" title="Consultar referência de preço de peça/equipamento no Mercado Livre">
                            <i class="fas fa-shopping-bag mr-0.5"></i> ML
                        </button>
                    </div>
                    <input type="text" inputmode="decimal" name="valor_pecas" id="valor_pecas" class="<?= $inputClass ?>" placeholder="0,00">
                </div>

                <div>
                    <label for="valor_mao_obra" class="block text-sm font-medium text-gray-700 mb-1">Valor de mão de obra (R$)</label>
                    <input type="text" inputmode="decimal" name="valor_mao_obra" id="valor_mao_obra" class="<?= $inputClass ?>" placeholder="0,00">
                </div>

                <!-- Especificação de Requisitos & Critérios de Aceite (ISO/IEC/IEEE 29148) -->
                <div class="md:col-span-2 p-4 rounded-xl bg-indigo-50/60 border border-indigo-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-indigo-900">
                            <i class="fas fa-clipboard-check mr-1"></i> Especificação de Requisitos &amp; Critérios de Aceite (ISO/IEC/IEEE 29148)
                        </span>
                        <span class="text-[11px] text-indigo-700">Opcional — rastreabilidade formal</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="requisitos_escopo" class="block text-xs font-semibold text-gray-700 mb-1">Requisitos do Cliente / Escopo Técnico</label>
                            <textarea id="requisitos_escopo" name="requisitos_escopo" rows="2" class="<?= $inputClass ?>" placeholder="Ex.: Compatibilidade, SLA, normas técnicas, prazos e entregas esperadas..."></textarea>
                        </div>
                        <div>
                            <label for="criterios_aceite" class="block text-xs font-semibold text-gray-700 mb-1">Critérios de Aceite e Homologação</label>
                            <textarea id="criterios_aceite" name="criterios_aceite" rows="2" class="<?= $inputClass ?>" placeholder="Ex.: Testes funcionais aprovados pelo solicitante, entrega com garantia formal..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 p-4 bg-blue-50 rounded-lg border border-blue-100 flex justify-between items-center">
                    <span class="font-medium text-corpBlue-800">Valor total estimado</span>
                    <span class="text-2xl font-bold text-corpBlue-900">R$ <span id="valor_total_display">0,00</span></span>
                </div>
                <p class="md:col-span-2 text-xs text-gray-500"><i class="fas fa-info-circle"></i> Se você inserir itens detalhados acima, os totais são calculados automaticamente. Caso contrário, informe os valores consolidados de peças e mão de obra.</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="w-full sm:w-auto bg-corpBlue-600 text-white px-6 py-2 rounded-lg shadow hover:bg-corpBlue-700 transition-colors text-sm font-semibold">
                    <i class="fas fa-check mr-1"></i> Gerar Orçamento
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const CATALOGO = <?= $catalogoJson ?>;
    const picker = document.getElementById('orc-catalogo-picker');
    if (picker && Array.isArray(CATALOGO)) {
        CATALOGO.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.id;
            opt.textContent = '[' + (item.tipo === 'servico' ? 'SERVIÇO' : 'PRODUTO') + '] ' + item.nome + ' — R$ ' + Number(item.preco_padrao || 0).toFixed(2).replace('.', ',');
            picker.appendChild(opt);
        });
    }

    function parseMoney(value) {
        value = String(value || '').trim();
        if (value.indexOf(',') !== -1) value = value.replace(/\./g, '').replace(',', '.');
        var n = parseFloat(value.replace(/[^0-9.\-]/g, ''));
        return isNaN(n) ? 0 : n;
    }

    var pecas = document.getElementById('valor_pecas');
    var mao = document.getElementById('valor_mao_obra');
    var display = document.getElementById('valor_total_display');
    var tbody = document.getElementById('orc-itens-body');
    var table = document.getElementById('orc-itens-table');

    function update() {
        var rows = tbody.querySelectorAll('tr');
        if (rows.length > 0) {
            table.classList.remove('hidden');
            var totalPecas = 0, totalMao = 0, totalGeral = 0;
            rows.forEach(function (tr) {
                var tipo = tr.querySelector('.orc-tipo').value;
                var q = Math.max(1, parseInt(tr.querySelector('.orc-qtd').value || '1', 10));
                var v = Math.max(0, parseMoney(tr.querySelector('.orc-val').value));
                var sub = q * v;
                tr.querySelector('.orc-sub').textContent = 'R$ ' + sub.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                if (tipo === 'peca') totalPecas += sub;
                else if (tipo === 'mao_obra') totalMao += sub;
                totalGeral += sub;
            });
            pecas.value = totalPecas.toFixed(2).replace('.', ',');
            mao.value = totalMao.toFixed(2).replace('.', ',');
            pecas.readOnly = true;
            mao.readOnly = true;
            display.textContent = totalGeral.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        } else {
            table.classList.add('hidden');
            pecas.readOnly = false;
            mao.readOnly = false;
            var total = parseMoney(pecas.value) + parseMoney(mao.value);
            display.textContent = total.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }

    window.addBudgetItemRow = function (item) {
        var tr = document.createElement('tr');
        var tipo = item ? (item.tipo === 'servico' ? 'servico' : 'peca') : 'peca';
        var desc = item ? (item.nome || '') : '';
        var val = item ? Number(item.preco_padrao || 0).toFixed(2).replace('.', ',') : '0,00';
        tr.innerHTML =
            '<td class="px-2 py-2"><select name="item_tipo[]" class="orc-tipo px-2 py-1.5 border border-gray-300 rounded bg-white">'
                + '<option value="peca" ' + (tipo === 'peca' ? 'selected' : '') + '>Peça</option>'
                + '<option value="mao_obra" ' + (tipo === 'mao_obra' ? 'selected' : '') + '>Mão de obra</option>'
                + '<option value="servico" ' + (tipo === 'servico' ? 'selected' : '') + '>Serviço</option>'
            + '</select></td>'
            + '<td class="px-2 py-2"><input type="text" name="item_descricao[]" required value="' + String(desc).replace(/"/g, '&quot;') + '" class="orc-desc w-full px-2 py-1.5 border border-gray-300 rounded"></td>'
            + '<td class="px-2 py-2"><input type="number" name="item_quantidade[]" min="1" value="1" class="orc-qtd w-full px-2 py-1.5 border border-gray-300 rounded"></td>'
            + '<td class="px-2 py-2"><div class="flex items-center gap-1"><input type="text" inputmode="decimal" name="item_valor_unitario[]" required value="' + val + '" class="orc-val w-full px-2 py-1.5 border border-gray-300 rounded"><button type="button" class="orc-ml shrink-0 px-2 py-1.5 rounded bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold" title="Pesquisar Preço no Mercado Livre"><i class="fas fa-shopping-bag"></i></button></div></td>'
            + '<td class="px-2 py-2 text-right font-bold orc-sub">R$ 0,00</td>'
            + '<td class="px-2 py-2 text-center"><button type="button" class="orc-rm text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button></td>';
        tbody.appendChild(tr);
        tr.querySelector('.orc-tipo').addEventListener('change', update);
        tr.querySelector('.orc-qtd').addEventListener('input', update);
        tr.querySelector('.orc-val').addEventListener('input', update);
        tr.querySelector('.orc-ml').addEventListener('click', function () {
            if (typeof window.openMercadoLivreModal !== 'function') return;
            window.openMercadoLivreModal({
                termo: tr.querySelector('.orc-desc').value || '',
                decimalFormat: 'br',
                targetPriceInput: tr.querySelector('.orc-val'),
                targetDescInput: tr.querySelector('.orc-desc'),
                onApply: update
            });
        });
        tr.querySelector('.orc-rm').addEventListener('click', function () { tr.remove(); update(); });
        update();
        return tr;
    };

    window.openMlForNewBudgetRow = function () {
        if (typeof window.openMercadoLivreModal !== 'function') return;
        window.openMercadoLivreModal({
            termo: document.getElementById('titulo')?.value || '',
            decimalFormat: 'br',
            onApply: function (payload) {
                window.addBudgetItemRow({
                    tipo: 'peca',
                    nome: payload.termo || 'Equipamento / Peça (Ref. ML)',
                    preco_padrao: payload.preco_final
                });
            }
        });
    };

    window.addSelectedCatalogItemToBudget = function () {
        if (!picker || !picker.value) return;
        var found = CATALOGO.find(function (i) { return String(i.id) === String(picker.value); });
        if (found) window.addBudgetItemRow(found);
    };

    pecas.addEventListener('input', update);
    mao.addEventListener('input', update);
})();
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
