<?php
/**
 * Modal Reutilizável: "+ Novo Cliente" (Cadastro Rápido Inline com Dados Fiscais + ViaCEP).
 * Uso: inclua em qualquer view de Admin que possua um <select name="cliente_id"> e adicione
 * um botão com `onclick="window.openQuickClientModal('#select_cliente_id')"` (ou deixe sem seletor para auto-detectar).
 */
$quickClientCsrf = \app\Helpers\Security::generateCsrfToken();
?>
<div id="quick-client-modal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden my-8">
        <div class="bg-corpBlue-900 text-white px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold"><i class="fas fa-user-plus mr-2"></i> Novo Cliente (Cadastro Completo para NF)</h3>
                <p class="text-xs text-blue-200">Senha inicial padrão: CPF ou CNPJ (apenas números) com troca no primeiro acesso.</p>
            </div>
            <button type="button" onclick="window.closeQuickClientModal()" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <form id="quick-client-form" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <input type="hidden" name="csrf_token" value="<?= \app\Helpers\Security::esc($quickClientCsrf) ?>">
            <div id="quick-client-alert" class="hidden p-3 rounded-lg text-xs font-medium"></div>

            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-xs font-bold text-gray-700 cursor-pointer">
                    <input type="radio" name="tipo_pessoa" value="PF" checked onchange="window.toggleQuickClientTipo('PF')"> Pessoa Física (CPF)
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-bold text-gray-700 cursor-pointer">
                    <input type="radio" name="tipo_pessoa" value="PJ" onchange="window.toggleQuickClientTipo('PJ')"> Pessoa Jurídica (CNPJ)
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div>
                    <label id="qc-lbl-doc" class="block font-semibold text-gray-700 mb-1">CPF * <span class="font-normal text-[11px] text-corpBlue-600">(CNPJ preenche automaticamente)</span></label>
                    <input type="text" name="cpf_cnpj" id="qc_cpf_cnpj" required class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="000.000.000-00 ou 00.000.000/0001-00">
                    <p id="qc_cnpj_status" class="hidden"></p>
                </div>
                <div>
                    <label id="qc-lbl-nome" class="block font-semibold text-gray-700 mb-1">Nome Completo *</label>
                    <input type="text" name="nome" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="qc-pj hidden">
                    <label class="block font-semibold text-gray-700 mb-1">Nome Fantasia</label>
                    <input type="text" name="nome_fantasia" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="qc-pj hidden">
                    <label class="block font-semibold text-gray-700 mb-1">Responsável</label>
                    <input type="text" name="responsavel_nome" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="qc-pj hidden">
                    <label class="block font-semibold text-gray-700 mb-1">Inscrição Estadual (IE) <label class="ml-2 font-normal"><input type="checkbox" name="ie_isento" value="1"> Isento</label></label>
                    <input type="text" name="inscricao_estadual" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="qc-pj hidden">
                    <label class="block font-semibold text-gray-700 mb-1">Inscrição Municipal (IM) <label class="ml-2 font-normal"><input type="checkbox" name="im_isento" value="1"> Isento</label></label>
                    <input type="text" name="inscricao_municipal" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="qc-pj hidden md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Regime Tributário</label>
                    <select name="regime_tributario" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="">Selecione...</option>
                        <option value="MEI">MEI</option>
                        <option value="Simples Nacional">Simples Nacional</option>
                        <option value="Lucro Presumido">Lucro Presumido</option>
                        <option value="Lucro Real">Lucro Real</option>
                        <option value="Isento / Imune">Isento / Imune</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">E-mail Principal</label>
                    <input type="email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="cliente@empresa.com.br">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">E-mail Financeiro</label>
                    <input type="email" name="email_financeiro" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Telefone / WhatsApp</label>
                    <input type="text" name="telefone" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="(31) 99999-9999">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">CEP (busca automática)</label>
                    <input type="text" name="cep" id="qc_cep" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="00000-000" onblur="window.buscarCepQuickClient(this.value)">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Logradouro</label>
                    <input type="text" name="logradouro" id="qc_logradouro" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Número</label>
                        <input type="text" name="numero" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Complemento</label>
                        <input type="text" name="complemento" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Bairro</label>
                    <input type="text" name="bairro" id="qc_bairro" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Cidade</label>
                        <input type="text" name="cidade" id="qc_cidade" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">UF</label>
                        <input type="text" name="estado" id="qc_estado" maxlength="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="window.closeQuickClientModal()" class="px-4 py-2 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">Cancelar</button>
                <button type="submit" id="qc-submit-btn" class="px-5 py-2 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-bold shadow">
                    <i class="fas fa-check mr-1"></i> Cadastrar e Selecionar Cliente
                </button>
            </div>
        </form>
    </div>
</div>
<script>
(function() {
    if (window.__quickClientModalInit) return;
    window.__quickClientModalInit = true;
    let targetSelectSelector = 'select[name="cliente_id"]';
    let reloadOnSuccess = false;

    window.openQuickClientModal = function(selector, shouldReload) {
        targetSelectSelector = selector || 'select[name="cliente_id"]';
        reloadOnSuccess = !!shouldReload;
        const modal = document.getElementById('quick-client-modal');
        const alertEl = document.getElementById('quick-client-alert');
        if (alertEl) alertEl.classList.add('hidden');
        if (modal) modal.classList.remove('hidden');
    };

    window.closeQuickClientModal = function() {
        const modal = document.getElementById('quick-client-modal');
        if (modal) modal.classList.add('hidden');
    };

    window.toggleQuickClientTipo = function(tipo) {
        document.querySelectorAll('#quick-client-form .qc-pj').forEach(el => {
            el.classList.toggle('hidden', tipo !== 'PJ');
        });
        document.getElementById('qc-lbl-doc').innerHTML = (tipo === 'PJ' ? 'CNPJ *' : 'CPF *') + ' <span class="font-normal text-[11px] text-corpBlue-600">(CNPJ preenche automaticamente)</span>';
        document.getElementById('qc-lbl-nome').textContent = tipo === 'PJ' ? 'Razão Social *' : 'Nome Completo *';
    };

    if (window.DevSolutioCnpj) {
        window.DevSolutioCnpj.attach('#qc_cpf_cnpj', {
            baseUrl: '<?= BASE_URL ?>',
            root: document.getElementById('quick-client-form'),
            statusEl: '#qc_cnpj_status',
            cnpjOnly: false,
            overwrite: true,
            onBeforeFill: function() {
                const pjRadio = document.querySelector('#quick-client-form input[name="tipo_pessoa"][value="PJ"]');
                if (pjRadio && !pjRadio.checked) {
                    pjRadio.checked = true;
                }
                window.toggleQuickClientTipo('PJ');
            },
            fields: {
                razao_social: 'input[name="nome"]',
                nome_fantasia: 'input[name="nome_fantasia"]',
                responsavel_nome: 'input[name="responsavel_nome"]',
                regime_tributario: 'select[name="regime_tributario"]',
                inscricao_estadual: 'input[name="inscricao_estadual"]',
                email: 'input[name="email"]',
                telefone: 'input[name="telefone"]',
                cep: '#qc_cep',
                logradouro: '#qc_logradouro',
                numero: 'input[name="numero"]',
                complemento: 'input[name="complemento"]',
                bairro: '#qc_bairro',
                cidade: '#qc_cidade',
                estado: '#qc_estado'
            }
        });
    }

    window.buscarCepQuickClient = async function(cep) {
        const digits = (cep || '').replace(/\D/g, '');
        if (digits.length !== 8) return;
        try {
            const r = await fetch('https://viacep.com.br/ws/' + digits + '/json/');
            const d = await r.json();
            if (!d.erro) {
                document.getElementById('qc_logradouro').value = d.logradouro || '';
                document.getElementById('qc_bairro').value = d.bairro || '';
                document.getElementById('qc_cidade').value = d.localidade || '';
                document.getElementById('qc_estado').value = d.uf || '';
            }
        } catch (e) {}
    };

    const form = document.getElementById('quick-client-form');
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('qc-submit-btn');
            const alertEl = document.getElementById('quick-client-alert');
            btn.disabled = true;
            btn.textContent = 'Salvando...';
            try {
                const fd = new FormData(form);
                const resp = await fetch('<?= BASE_URL ?>/admin/criarClienteRapido', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                });
                const json = await resp.json();
                if (!resp.ok || !json.success) {
                    throw new Error(json.message || 'Falha ao cadastrar cliente.');
                }
                if (reloadOnSuccess) {
                    window.location.reload();
                    return;
                }
                const sel = document.querySelector(targetSelectSelector);
                if (sel && json.cliente) {
                    const opt = document.createElement('option');
                    opt.value = json.cliente.id;
                    opt.textContent = json.cliente.nome + ' (' + json.cliente.cpf_cnpj + ')';
                    opt.selected = true;
                    sel.appendChild(opt);
                    sel.dispatchEvent(new Event('change'));
                }
                form.reset();
                const st = document.getElementById('qc_cnpj_status');
                if (st) st.className = 'hidden';
                window.closeQuickClientModal();
            } catch (err) {
                alertEl.className = 'p-3 rounded-lg text-xs font-medium bg-red-50 border border-red-200 text-red-700';
                alertEl.textContent = err.message;
                alertEl.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check mr-1"></i> Cadastrar e Selecionar Cliente';
            }
        });
    }
})();
</script>
