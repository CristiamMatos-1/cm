<?php
/**
 * Modal Global Reutilizável: Pesquisa e Referência de Preços no Mercado Livre Brasil.
 * Disponível nos módulos de Vendas & Catálogo, Orçamentos e Serviços Avulsos.
 *
 * Uso via JS:
 *   window.openMercadoLivreModal({
 *       termo: 'SSD NVMe 1TB Kingston',
 *       plataforma: 'NOTEBOOK',
 *       decimalFormat: 'br', // 'br' (1.234,56 / 1234,56) ou 'en' (1234.56)
 *       targetPriceInput: '#valor', // seletor ou elemento HTMLInputElement
 *       targetDescInput: '#descricao', // opcional
 *       onApply: (payload) => { ... } // opcional: recebe { preco_final, preco_base, margem_pct, menor_preco, preco_medio, maior_preco, url_referencia, consultado_em, fiscal_sugerido, termo }
 *   });
 */
?>
<div id="modal-pesquisa-ml" class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 no-print" role="dialog" aria-modal="true" aria-labelledby="ml-modal-title">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[92vh] overflow-hidden flex flex-col border border-gray-200">
        <!-- Cabeçalho -->
        <div class="bg-amber-400 text-slate-950 px-5 py-3.5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full bg-slate-900 text-amber-300 flex items-center justify-center shadow-sm">
                    <i class="fas fa-shopping-bag text-sm"></i>
                </span>
                <div>
                    <h3 id="ml-modal-title" class="text-sm sm:text-base font-extrabold leading-tight">Pesquisa de Preços — Mercado Livre Brasil</h3>
                    <p class="text-[11px] font-medium text-slate-800">Referência de menor, médio e maior preço + margem de lucro editável</p>
                </div>
            </div>
            <button type="button" id="ml-modal-close" class="w-8 h-8 rounded-lg hover:bg-amber-500/50 flex items-center justify-center text-slate-900 text-xl font-bold" aria-label="Fechar modal">&times;</button>
        </div>

        <!-- Corpo rolável -->
        <div class="p-5 space-y-4 overflow-y-auto text-xs sm:text-sm">
            <!-- Barra de pesquisa -->
            <form id="ml-search-form" class="flex flex-col sm:flex-row gap-2">
                <input type="text" id="ml-search-input" required placeholder="Ex.: SSD NVMe 1TB Kingston, Fonte ATX 650W, Memória DDR4 16GB..."
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-400 focus:border-amber-400">
                <button type="submit" id="ml-search-btn" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-amber-300 font-bold text-xs sm:text-sm whitespace-nowrap shadow">
                    <i class="fas fa-search mr-1.5"></i> Pesquisar no Mercado Livre
                </button>
            </form>

            <!-- Loading -->
            <div id="ml-loading" class="hidden py-6 text-center text-gray-500">
                <i class="fas fa-spinner fa-spin text-2xl text-amber-500 mb-2"></i>
                <p class="text-xs font-medium">Consultando preços de referência no Mercado Livre Brasil...</p>
            </div>

            <!-- Erro -->
            <div id="ml-error" class="hidden p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs"></div>

            <!-- Resultado -->
            <div id="ml-result" class="hidden space-y-4">
                <!-- Cabeçalho origem + data + link direto -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-gray-200">
                    <div>
                        <span id="ml-origem-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800"></span>
                        <span class="block sm:inline sm:ml-2 text-[11px] text-gray-500">
                            <i class="far fa-clock mr-0.5"></i> Última consulta: <strong id="ml-data-consulta">—</strong>
                        </span>
                    </div>
                    <a id="ml-direct-link" href="https://www.mercadolivre.com.br/" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-950 font-bold text-xs border border-amber-300 whitespace-nowrap">
                        <i class="fas fa-external-link-alt"></i> Abrir Busca no Mercado Livre
                    </a>
                </div>

                <!-- Aviso de fallback (quando API é limitada pelo WAF/CORS) -->
                <div id="ml-fallback-box" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-2">
                    <p id="ml-fallback-msg" class="leading-relaxed"></p>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                        <label for="ml-manual-price" class="font-bold text-amber-950 whitespace-nowrap">Preço encontrado no ML (Manual R$):</label>
                        <input type="text" inputmode="decimal" id="ml-manual-price" placeholder="Ex.: 349,90"
                               class="w-full sm:w-40 px-2.5 py-1.5 border border-amber-300 rounded-lg bg-white text-sm font-bold text-gray-900">
                        <input type="url" id="ml-manual-url" placeholder="Link do anúncio ML (opcional)"
                               class="flex-1 px-2.5 py-1.5 border border-amber-300 rounded-lg bg-white text-xs text-gray-700">
                    </div>
                </div>

                <!-- 3 Cards: Menor / Médio / Maior Preço -->
                <div class="grid grid-cols-3 gap-2.5">
                    <button type="button" data-ml-pick="min" class="ml-price-card text-left p-3 rounded-xl border border-gray-200 hover:border-amber-400 bg-gray-50 transition">
                        <span class="block text-[11px] font-semibold text-gray-500 uppercase">Menor Preço</span>
                        <strong id="ml-preco-min" class="text-base sm:text-lg font-extrabold text-emerald-700">R$ 0,00</strong>
                    </button>
                    <button type="button" data-ml-pick="avg" class="ml-price-card text-left p-3 rounded-xl border-2 border-amber-400 bg-amber-50/60 transition">
                        <span class="block text-[11px] font-bold text-amber-900 uppercase">Preço Médio</span>
                        <strong id="ml-preco-avg" class="text-base sm:text-lg font-extrabold text-slate-900">R$ 0,00</strong>
                    </button>
                    <button type="button" data-ml-pick="max" class="ml-price-card text-left p-3 rounded-xl border border-gray-200 hover:border-amber-400 bg-gray-50 transition">
                        <span class="block text-[11px] font-semibold text-gray-500 uppercase">Maior Preço</span>
                        <strong id="ml-preco-max" class="text-base sm:text-lg font-extrabold text-blue-700">R$ 0,00</strong>
                    </button>
                </div>

                <!-- Anúncios de referência (quando retornados ao vivo pela API) -->
                <div id="ml-anuncios-wrap" class="hidden space-y-1.5">
                    <p class="text-[11px] font-bold uppercase text-gray-500"><i class="fas fa-tags mr-1"></i> Anúncios de Referência no Mercado Livre</p>
                    <div id="ml-anuncios-list" class="divide-y divide-gray-100 border border-gray-200 rounded-xl overflow-hidden max-h-40 overflow-y-auto bg-white"></div>
                </div>

                <!-- Calculadora de Margem de Lucro (%) -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase text-slate-700"><i class="fas fa-percentage mr-1 text-corpBlue-600"></i> Simulador de Preço de Venda com Margem</span>
                        <div class="flex flex-wrap gap-1">
                            <button type="button" class="ml-margin-preset px-2 py-0.5 rounded bg-white border border-gray-300 text-[11px] font-semibold hover:bg-gray-100" data-margin="0">0%</button>
                            <button type="button" class="ml-margin-preset px-2 py-0.5 rounded bg-white border border-gray-300 text-[11px] font-semibold hover:bg-gray-100" data-margin="15">+15%</button>
                            <button type="button" class="ml-margin-preset px-2 py-0.5 rounded bg-white border border-gray-300 text-[11px] font-semibold hover:bg-gray-100" data-margin="25">+25%</button>
                            <button type="button" class="ml-margin-preset px-2 py-0.5 rounded bg-white border border-gray-300 text-[11px] font-semibold hover:bg-gray-100" data-margin="35">+35%</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label for="ml-base-select" class="block text-[11px] font-semibold text-gray-600 mb-1">Base de Cálculo</label>
                            <select id="ml-base-select" class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white text-xs font-semibold">
                                <option value="avg" selected>Preço Médio ML</option>
                                <option value="min">Menor Preço ML</option>
                                <option value="max">Maior Preço ML</option>
                                <option value="manual">Valor Manual ML</option>
                            </select>
                        </div>
                        <div>
                            <label for="ml-margin-input" class="block text-[11px] font-semibold text-gray-600 mb-1">Margem de Lucro (%)</label>
                            <input type="number" step="0.5" min="0" max="500" id="ml-margin-input" value="0"
                                   class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white text-sm font-bold">
                        </div>
                        <div class="p-2.5 rounded-lg bg-corpBlue-50 border border-corpBlue-200 text-right">
                            <span class="block text-[10px] font-bold uppercase text-corpBlue-700">Preço a Aplicar</span>
                            <strong id="ml-final-preview" class="text-lg font-extrabold text-corpBlue-900">R$ 0,00</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rodapé -->
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <span class="text-[11px] text-gray-500"><i class="fas fa-info-circle mr-1"></i> O preço aplicado permanece livremente editável no formulário.</span>
            <div class="flex gap-2">
                <button type="button" id="ml-cancel-btn" class="px-4 py-2 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-100">Fechar</button>
                <button type="button" id="ml-apply-btn" disabled class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white text-xs font-bold shadow">
                    <i class="fas fa-check-circle mr-1"></i> Aplicar Preço
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('modal-pesquisa-ml');
    if (!modal) return;

    const form = document.getElementById('ml-search-form');
    const input = document.getElementById('ml-search-input');
    const btnSearch = document.getElementById('ml-search-btn');
    const loadingEl = document.getElementById('ml-loading');
    const errorEl = document.getElementById('ml-error');
    const resultEl = document.getElementById('ml-result');
    const origemBadge = document.getElementById('ml-origem-badge');
    const dataConsultaEl = document.getElementById('ml-data-consulta');
    const directLinkEl = document.getElementById('ml-direct-link');
    const fallbackBox = document.getElementById('ml-fallback-box');
    const fallbackMsg = document.getElementById('ml-fallback-msg');
    const manualPriceInput = document.getElementById('ml-manual-price');
    const manualUrlInput = document.getElementById('ml-manual-url');
    const minEl = document.getElementById('ml-preco-min');
    const avgEl = document.getElementById('ml-preco-avg');
    const maxEl = document.getElementById('ml-preco-max');
    const anunciosWrap = document.getElementById('ml-anuncios-wrap');
    const anunciosList = document.getElementById('ml-anuncios-list');
    const baseSelect = document.getElementById('ml-base-select');
    const marginInput = document.getElementById('ml-margin-input');
    const finalPreview = document.getElementById('ml-final-preview');
    const applyBtn = document.getElementById('ml-apply-btn');

    let currentOptions = {};
    let currentData = null;

    function fmtMoney(val) {
        return 'R$ ' + Number(val || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function parseMoney(str) {
        let s = String(str || '').trim();
        if (s.indexOf(',') !== -1) s = s.replace(/\./g, '').replace(',', '.');
        const n = parseFloat(s.replace(/[^0-9.\-]/g, ''));
        return isNaN(n) || n < 0 ? 0 : n;
    }

    function resolveElement(target) {
        if (!target) return null;
        if (typeof target === 'string') return document.querySelector(target);
        return target;
    }

    function getBasePrice() {
        if (!currentData) return 0;
        const mode = baseSelect.value;
        if (mode === 'manual') return parseMoney(manualPriceInput.value);
        if (mode === 'min') return Number(currentData.menor_preco || 0);
        if (mode === 'max') return Number(currentData.maior_preco || 0);
        return Number(currentData.preco_medio || 0);
    }

    function updateFinalPrice() {
        const base = getBasePrice();
        const margin = Math.max(0, parseFloat(marginInput.value || '0') || 0);
        const finalVal = Math.round(base * (1 + margin / 100) * 100) / 100;
        finalPreview.textContent = fmtMoney(finalVal);
        applyBtn.disabled = !(finalVal > 0);
        return { base, margin, finalVal };
    }

    function highlightCards(mode) {
        modal.querySelectorAll('.ml-price-card').forEach((card) => {
            const isSel = card.getAttribute('data-ml-pick') === mode;
            card.classList.toggle('border-2', isSel);
            card.classList.toggle('border-amber-400', isSel);
            card.classList.toggle('bg-amber-50/60', isSel);
            card.classList.toggle('border', !isSel);
            card.classList.toggle('border-gray-200', !isSel);
        });
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    document.getElementById('ml-modal-close')?.addEventListener('click', closeModal);
    document.getElementById('ml-cancel-btn')?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    modal.querySelectorAll('.ml-price-card').forEach((card) => {
        card.addEventListener('click', () => {
            const pick = card.getAttribute('data-ml-pick') || 'avg';
            baseSelect.value = pick;
            highlightCards(pick);
            updateFinalPrice();
        });
    });

    modal.querySelectorAll('.ml-margin-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            marginInput.value = btn.getAttribute('data-margin') || '0';
            updateFinalPrice();
        });
    });

    baseSelect.addEventListener('change', () => {
        highlightCards(baseSelect.value);
        updateFinalPrice();
    });
    marginInput.addEventListener('input', updateFinalPrice);
    manualPriceInput.addEventListener('input', () => {
        if (parseMoney(manualPriceInput.value) > 0) {
            baseSelect.value = 'manual';
            highlightCards('manual');
        }
        updateFinalPrice();
    });

    async function runSearch(termo) {
        termo = (termo || '').trim();
        if (!termo) return;

        errorEl.classList.add('hidden');
        resultEl.classList.add('hidden');
        loadingEl.classList.remove('hidden');
        applyBtn.disabled = true;
        btnSearch.disabled = true;

        try {
            const params = new URLSearchParams();
            params.set('q', termo);
            if (currentOptions.plataforma) params.set('plataforma', currentOptions.plataforma);

            const baseUrl = window.BASE_URL || '';
            const resp = await fetch(baseUrl + '/m/vendas/pesquisarMercadoLivre?' + params.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const json = await resp.json();
            if (!json.ok || !json.pesquisa) throw new Error(json.message || 'Falha ao consultar preços.');

            currentData = json.pesquisa;
            const isLive = currentData.origem_consulta === 'api_mercadolivre';

            origemBadge.textContent = currentData.origem_label || (isLive ? 'Mercado Livre Ao Vivo' : 'Referência + Busca Direta ML');
            origemBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold '
                + (isLive ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900');
            dataConsultaEl.textContent = currentData.consultado_em_fmt || 'Agora';
            directLinkEl.href = currentData.url_busca_ml || 'https://www.mercadolivre.com.br/';

            minEl.textContent = fmtMoney(currentData.menor_preco);
            avgEl.textContent = fmtMoney(currentData.preco_medio);
            maxEl.textContent = fmtMoney(currentData.maior_preco);

            manualPriceInput.value = '';
            manualUrlInput.value = '';

            if (!isLive && currentData.aviso_fallback) {
                fallbackMsg.textContent = currentData.aviso_fallback;
                fallbackBox.classList.remove('hidden');
            } else {
                fallbackBox.classList.add('hidden');
            }

            if (Array.isArray(currentData.anuncios) && currentData.anuncios.length > 0) {
                anunciosList.innerHTML = currentData.anuncios.map((a) => {
                    const safeTitle = String(a.titulo || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    const safeLink = String(a.link || currentData.url_busca_ml || '#').replace(/"/g, '&quot;');
                    const frete = a.frete_gratis ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Frete grátis</span>' : '';
                    return `<div class="px-3 py-2 flex items-center justify-between gap-2 hover:bg-gray-50">
                        <div class="min-w-0">
                            <a href="${safeLink}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-corpBlue-700 hover:underline block truncate">${safeTitle}</a>
                            ${frete}
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <strong class="text-xs text-gray-900">${fmtMoney(a.preco)}</strong>
                            <button type="button" class="ml-use-listing px-2 py-1 rounded bg-slate-100 hover:bg-amber-200 text-[10px] font-bold text-slate-800" data-price="${Number(a.preco).toFixed(2)}" data-link="${safeLink}">Usar</button>
                        </div>
                    </div>`;
                }).join('');
                anunciosList.querySelectorAll('.ml-use-listing').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const p = parseFloat(btn.getAttribute('data-price') || '0');
                        manualPriceInput.value = p.toFixed(2).replace('.', ',');
                        manualUrlInput.value = btn.getAttribute('data-link') || '';
                        baseSelect.value = 'manual';
                        highlightCards('manual');
                        updateFinalPrice();
                    });
                });
                anunciosWrap.classList.remove('hidden');
            } else {
                anunciosWrap.classList.add('hidden');
            }

            baseSelect.value = 'avg';
            marginInput.value = currentOptions.defaultMargin !== undefined ? String(currentOptions.defaultMargin) : '0';
            highlightCards('avg');
            updateFinalPrice();
            resultEl.classList.remove('hidden');
        } catch (err) {
            errorEl.textContent = 'Não foi possível concluir a pesquisa no Mercado Livre agora (' + err.message + ').';
            errorEl.classList.remove('hidden');
        } finally {
            loadingEl.classList.add('hidden');
            btnSearch.disabled = false;
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        runSearch(input.value);
    });

    applyBtn.addEventListener('click', () => {
        if (!currentData) return;
        const { base, margin, finalVal } = updateFinalPrice();
        if (finalVal <= 0) return;

        const targetPrice = resolveElement(currentOptions.targetPriceInput);
        if (targetPrice) {
            const isEn = currentOptions.decimalFormat === 'en' || targetPrice.type === 'number';
            targetPrice.value = isEn ? finalVal.toFixed(2) : finalVal.toFixed(2).replace('.', ',');
            targetPrice.dispatchEvent(new Event('input', { bubbles: true }));
            targetPrice.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const targetDesc = resolveElement(currentOptions.targetDescInput);
        if (targetDesc && !String(targetDesc.value || '').trim() && currentData.termo) {
            targetDesc.value = currentData.termo;
        }

        const urlRef = (manualUrlInput.value || '').trim()
            || (currentData.referencia_principal && currentData.referencia_principal.link)
            || currentData.url_busca_ml
            || '';

        const payload = {
            termo: currentData.termo,
            preco_final: finalVal,
            preco_base: base,
            margem_pct: margin,
            menor_preco: currentData.menor_preco,
            preco_medio: currentData.preco_medio,
            maior_preco: currentData.maior_preco,
            url_referencia: urlRef,
            consultado_em: currentData.consultado_em,
            consultado_em_fmt: currentData.consultado_em_fmt,
            origem_consulta: currentData.origem_consulta,
            fiscal_sugerido: currentData.fiscal_sugerido || null,
        };

        if (typeof currentOptions.onApply === 'function') {
            currentOptions.onApply(payload);
        }

        if (typeof window.showToast === 'function') {
            window.showToast('Preço de referência (' + fmtMoney(finalVal) + ') aplicado com sucesso!', 'success');
        }
        closeModal();
    });

    window.openMercadoLivreModal = function (options) {
        currentOptions = options || {};
        currentData = null;
        errorEl.classList.add('hidden');
        resultEl.classList.add('hidden');
        applyBtn.disabled = true;

        const initialTermo = String(currentOptions.termo || '').trim();
        input.value = initialTermo;
        modal.classList.remove('hidden');

        setTimeout(() => input.focus(), 60);
        if (initialTermo.length >= 2) {
            runSearch(initialTermo);
        }
    };
})();
</script>
