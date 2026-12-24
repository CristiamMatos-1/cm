<?php
use app\Helpers\Security;

$selectedClienteId = (int)($selectedClienteId ?? 0);
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Ordem de Serviço — Manutenção de Computador / Notebook</h2>
            <p class="text-sm text-gray-500">Registre o equipamento, descrição do serviço, defeito apresentado, laudo técnico, serviço executado, mão de obra e peças/hardware utilizados.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/m/assistencia-tecnica/salvar" method="POST" enctype="multipart/form-data" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

        <!-- BLOCO 1: CLIENTE E EQUIPAMENTO -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <h3 class="text-base font-bold text-gray-800 border-b pb-2">
                <i class="fas fa-laptop text-corpBlue-600 mr-2"></i> 1. Cliente e Equipamento (Computador / Notebook)
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                    <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="">Selecione o cliente...</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $selectedClienteId === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($c['nome']) ?> (<?= Security::esc($c['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Técnico / Engenheiro Responsável</label>
                    <select name="tecnico_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="">Atribuir a mim</option>
                        <?php foreach ($tecnicos as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= Security::esc($t['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Equipamento *</label>
                    <select name="tipo_equipamento" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="notebook">Notebook</option>
                        <option value="desktop">Computador (Desktop)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Número de Série (S/N)</label>
                    <input type="text" name="numero_serie" maxlength="120" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Marca *</label>
                    <input type="text" name="marca" required maxlength="100" placeholder="Ex: Dell, Lenovo, HP, Acer, Apple, Montado" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Modelo *</label>
                    <input type="text" name="modelo" required maxlength="120" placeholder="Ex: Inspiron 15 / Latitude 5420 / PC Gamer i7" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vincular Patrimônio / Equipamento do Cliente (Opcional)</label>
                    <select id="os-asset-select" name="asset_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm">
                        <option value="">Selecione um cliente primeiro para listar o patrimônio...</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Acessórios Deixados</label>
                    <input type="text" name="acessorios_deixados" placeholder="Ex: Carregador original 65W, mochila, cabo de força, mouse" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>
        </div>

        <!-- BLOCO 2: DESCRIÇÃO DO SERVIÇO, DEFEITO, LAUDO TÉCNICO E SERVIÇO EXECUTADO -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <h3 class="text-base font-bold text-gray-800 border-b pb-2">
                <i class="fas fa-tools text-corpBlue-600 mr-2"></i> 2. Descrição do Serviço, Defeito, Laudo Técnico e Execução
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição do Serviço *</label>
                    <input type="text" name="descricao_servico" required placeholder="Ex: Manutenção corretiva, formatação com backup, limpeza interna e upgrade de SSD/RAM" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Defeito Apresentado pelo Cliente *</label>
                    <textarea name="defeito_relatado" rows="3" required placeholder="Descreva os sintomas relatados pelo cliente na entrega do equipamento..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Laudo Técnico</label>
                    <textarea name="laudo_inicial" rows="4" placeholder="Análise técnica de bancada, testes realizados e causa raiz identificada (pode preencher agora ou atualizar depois)..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Serviço Executado</label>
                    <textarea name="solucao_aplicada" rows="4" placeholder="Detalhe todos os procedimentos e reparos realizados no computador/notebook..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                </div>
            </div>
        </div>

        <!-- BLOCO 3: PREÇO DA MÃO DE OBRA E PEÇAS / HARDWARE UTILIZADO -->
        <div class="bg-white rounded-xl shadow-sm border-2 border-emerald-100 p-6 space-y-5">
            <h3 class="text-base font-bold text-emerald-950 border-b border-emerald-100 pb-2">
                <i class="fas fa-microchip text-emerald-600 mr-2"></i> 3. Preço da Mão de Obra e Uso de Peças / Hardware
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-end">
                <div>
                    <label for="os-valor-mao-obra" class="block text-sm font-semibold text-gray-700 mb-1">Preço da Mão de Obra (R$)</label>
                    <input type="text" id="os-valor-mao-obra" name="valor_mao_obra" value="0,00" placeholder="180,00" class="w-full px-3.5 py-2.5 text-sm font-semibold border border-emerald-300 rounded-lg focus:ring-2 focus:ring-emerald-500">
                    <p class="text-xs text-gray-500 mt-1">Valor cobrado pelo serviço técnico / manutenção.</p>
                </div>

                <div class="p-3.5 rounded-lg bg-purple-50 border border-purple-200">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" id="os-usou-pecas" name="usou_pecas" value="1" class="h-5 w-5 rounded text-purple-600 focus:ring-purple-500">
                        <div>
                            <span class="block text-sm font-bold text-purple-950">Houve uso de peças / hardware?</span>
                            <span class="block text-xs text-purple-700">Marque para informar qual hardware foi usado e o preço de cada peça.</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Área condicional de Peças / Hardware -->
            <div id="os-hardware-section" class="hidden space-y-4 pt-3 border-t border-purple-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-bold text-purple-900">Peças / Hardware Utilizados na Manutenção</h4>
                        <p class="text-xs text-gray-500">Informe a descrição exata do hardware usado (marca, capacidade, modelo), quantidade e preço unitário.</p>
                    </div>
                    <button type="button" id="btn-add-os-part" class="text-xs bg-purple-600 text-white px-3.5 py-2 rounded-lg hover:bg-purple-700 font-semibold shrink-0">
                        <i class="fas fa-plus mr-1"></i> Adicionar Hardware / Peça
                    </button>
                </div>

                <div id="os-parts-container" class="space-y-2.5">
                    <div class="os-part-row grid grid-cols-1 md:grid-cols-12 gap-2.5 p-3 bg-purple-50/50 rounded-lg border border-purple-100 items-end">
                        <div class="md:col-span-7">
                            <label class="block text-[11px] font-medium text-gray-600 mb-1">Descrição do Hardware Usado</label>
                            <input type="text" name="peca_descricao[]" placeholder="Ex: SSD NVMe 500GB Kingston / Memória RAM DDR4 8GB / Tela LED 15.6 Full HD" class="w-full px-3 py-2 text-sm border rounded bg-white">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-gray-600 mb-1">Qtd</label>
                            <input type="number" name="peca_quantidade[]" value="1" min="1" class="os-part-qty w-full px-2.5 py-2 text-sm border rounded bg-white">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-gray-600 mb-1">Preço da Peça (R$)</label>
                            <input type="text" name="peca_valor[]" placeholder="250,00" class="os-part-price w-full px-2.5 py-2 text-sm border rounded bg-white font-semibold">
                        </div>
                        <div class="md:col-span-1 text-right">
                            <button type="button" class="btn-remove-os-part text-red-500 hover:text-red-700 px-2 py-2 text-sm" title="Remover peça">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Observações / Nº de Série do Hardware Substituído (opcional)</label>
                    <textarea name="pecas_trocadas" rows="2" placeholder="Ex: SSD Kingston NV2 500GB S/N 50026B778... com garantia de 12 meses" class="w-full px-3 py-2 text-sm border border-purple-200 rounded-lg bg-white"></textarea>
                </div>
            </div>

            <!-- Resumo Financeiro ao Vivo -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t text-sm">
                <div class="p-3 rounded-lg bg-blue-50 border border-blue-200">
                    <span class="block text-xs font-semibold uppercase text-blue-700">Preço da Mão de Obra</span>
                    <span id="preview-os-labor" class="text-xl font-extrabold text-blue-900">R$ 0,00</span>
                </div>
                <div class="p-3 rounded-lg bg-purple-50 border border-purple-200">
                    <span class="block text-xs font-semibold uppercase text-purple-700">Preço das Peças / Hardware</span>
                    <span id="preview-os-parts" class="text-xl font-extrabold text-purple-900">R$ 0,00</span>
                </div>
                <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                    <span class="block text-xs font-semibold uppercase text-emerald-700">Valor Total da OS</span>
                    <span id="preview-os-total" class="text-xl font-extrabold text-emerald-900">R$ 0,00</span>
                </div>
            </div>
        </div>

        <!-- BLOCO 4: CHECKLIST E FOTOS -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <div>
                <h3 class="font-bold text-gray-800 mb-3">4. Checklist Físico de Entrada</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($checklistItems as $key => $label): ?>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border cursor-pointer hover:bg-gray-100 text-sm">
                            <input type="checkbox" name="checklist[]" value="<?= Security::esc($key) ?>" class="rounded text-corpBlue-600">
                            <span><?= Security::esc($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="border-t pt-5">
                <h3 class="font-bold text-gray-800 mb-2">5. Fotos do Estado Físico (JPG, PNG ou WEBP)</h3>
                <p class="text-xs text-gray-500 mb-3">Armazenadas com segurança em <code>/storage/uploads</code> (acesso protegido por autenticação).</p>
                <input type="file" name="fotos[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full text-sm border rounded-lg p-2 bg-gray-50">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
                <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="px-5 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50">Cancelar</a>
                <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold text-sm">
                    <i class="fas fa-check-circle mr-2"></i> Abrir Ordem de Serviço
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const chkParts = document.getElementById('os-usou-pecas');
    const partsSection = document.getElementById('os-hardware-section');
    const partsContainer = document.getElementById('os-parts-container');
    const laborInput = document.getElementById('os-valor-mao-obra');

    function parseMoney(str) {
        if (!str) return 0;
        let s = String(str).trim();
        if (s.includes(',')) {
            s = s.replace(/\./g, '').replace(',', '.');
        }
        const n = parseFloat(s.replace(/[^0-9.-]/g, ''));
        return Number.isFinite(n) && n > 0 ? n : 0;
    }

    function fmtMoney(val) {
        return 'R$ ' + val.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcOsTotals() {
        const labor = parseMoney(laborInput?.value || '0');
        let parts = 0;
        if (chkParts?.checked) {
            partsContainer?.querySelectorAll('.os-part-row').forEach((row) => {
                const qty = Math.max(1, parseInt(row.querySelector('.os-part-qty')?.value || '1', 10) || 1);
                const unit = parseMoney(row.querySelector('.os-part-price')?.value || '0');
                parts += qty * unit;
            });
        }
        document.getElementById('preview-os-labor').textContent = fmtMoney(labor);
        document.getElementById('preview-os-parts').textContent = fmtMoney(parts);
        document.getElementById('preview-os-total').textContent = fmtMoney(labor + parts);
    }

    chkParts?.addEventListener('change', () => {
        if (chkParts.checked) {
            partsSection.classList.remove('hidden');
        } else {
            partsSection.classList.add('hidden');
        }
        recalcOsTotals();
    });

    document.getElementById('btn-add-os-part')?.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'os-part-row grid grid-cols-1 md:grid-cols-12 gap-2.5 p-3 bg-purple-50/50 rounded-lg border border-purple-100 items-end';
        row.innerHTML = `
            <div class="md:col-span-7">
                <label class="block text-[11px] font-medium text-gray-600 mb-1">Descrição do Hardware Usado</label>
                <input type="text" name="peca_descricao[]" placeholder="Ex: Fonte ATX 500W / Bateria Original / Teclado ABNT2" class="w-full px-3 py-2 text-sm border rounded bg-white">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-gray-600 mb-1">Qtd</label>
                <input type="number" name="peca_quantidade[]" value="1" min="1" class="os-part-qty w-full px-2.5 py-2 text-sm border rounded bg-white">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-gray-600 mb-1">Preço da Peça (R$)</label>
                <input type="text" name="peca_valor[]" placeholder="150,00" class="os-part-price w-full px-2.5 py-2 text-sm border rounded bg-white font-semibold">
            </div>
            <div class="md:col-span-1 text-right">
                <button type="button" class="btn-remove-os-part text-red-500 hover:text-red-700 px-2 py-2 text-sm" title="Remover peça">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        partsContainer.appendChild(row);
    });

    partsContainer?.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-remove-os-part');
        if (btn && partsContainer.querySelectorAll('.os-part-row').length > 1) {
            btn.closest('.os-part-row')?.remove();
            recalcOsTotals();
        }
    });

    document.addEventListener('input', (e) => {
        if (e.target.matches('#os-valor-mao-obra, .os-part-qty, .os-part-price')) {
            recalcOsTotals();
        }
    });

    recalcOsTotals();

    const clienteSel = document.querySelector('select[name="cliente_id"]');
    const assetSel = document.getElementById('os-asset-select');
    async function loadClientAssets(cid) {
        if (!assetSel) return;
        if (!cid) {
            assetSel.innerHTML = '<option value="">Selecione um cliente primeiro para listar o patrimônio...</option>';
            return;
        }
        assetSel.innerHTML = '<option value="">Carregando patrimônio...</option>';
        try {
            const resp = await fetch('<?= BASE_URL ?>/m/assistencia-tecnica/ativosCliente/' + encodeURIComponent(cid));
            const data = await resp.json();
            const list = data.ativos || [];
            if (!list.length) {
                assetSel.innerHTML = '<option value="">Nenhum patrimônio cadastrado para este cliente</option>';
                return;
            }
            assetSel.innerHTML = '<option value="">Não vincular / Digitar manualmente</option>';
            list.forEach((a) => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.nome_equipamento + (a.tag_patrimonio ? ' [' + a.tag_patrimonio + ']' : '') + (a.numero_serie ? ' — S/N: ' + a.numero_serie : '');
                opt.dataset.marca = a.marca || '';
                opt.dataset.modelo = a.modelo || '';
                opt.dataset.sn = a.numero_serie || '';
                opt.dataset.cat = a.categoria || '';
                assetSel.appendChild(opt);
            });
        } catch (e) {
            assetSel.innerHTML = '<option value="">Erro ao carregar patrimônio</option>';
        }
    }
    clienteSel?.addEventListener('change', () => loadClientAssets(clienteSel.value));
    if (clienteSel?.value) loadClientAssets(clienteSel.value);
    assetSel?.addEventListener('change', () => {
        const opt = assetSel.options[assetSel.selectedIndex];
        if (!opt || !opt.value) return;
        const fMarca = document.querySelector('input[name="marca"]');
        const fModelo = document.querySelector('input[name="modelo"]');
        const fSn = document.querySelector('input[name="numero_serie"]');
        const fTipo = document.querySelector('select[name="tipo_equipamento"]');
        if (fMarca && opt.dataset.marca) fMarca.value = opt.dataset.marca;
        if (fModelo && opt.dataset.modelo) fModelo.value = opt.dataset.modelo;
        if (fSn && opt.dataset.sn) fSn.value = opt.dataset.sn;
        if (fTipo && opt.dataset.cat === 'computador') fTipo.value = 'desktop';
        if (fTipo && opt.dataset.cat === 'notebook') fTipo.value = 'notebook';
    });
})();
</script>
