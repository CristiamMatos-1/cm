<?php
$activeTab = $activeTab ?? 'login';
$old = $oldReg ?? [];
$oldTipo = ($old['tipo_pessoa'] ?? 'PF') === 'PJ' ? 'PJ' : 'PF';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%231e3a8a'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-family='Arial,sans-serif' font-weight='bold' font-size='28'%3EDS%3C/text%3E%3C/svg%3E">
    <title>Portal DevSolutio — Acesso e Cadastro</title>
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('devsolutio_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = stored === 'dark' || (stored !== 'light' && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        corpBlue: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css?v=63">
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">

    <div id="auth-card" class="w-full <?= $activeTab === 'register' ? 'max-w-3xl' : 'max-w-md' ?> bg-white rounded-2xl shadow-xl overflow-hidden transition-all">
        <!-- Header -->
        <div class="bg-corpBlue-900 text-white p-6 text-center relative">
            <button id="login-theme-toggle" type="button" onclick="(function(){var d=!document.documentElement.classList.contains('dark');document.documentElement.classList.toggle('dark',d);document.documentElement.setAttribute('data-theme',d?'dark':'light');try{localStorage.setItem('devsolutio_theme',d?'dark':'light');}catch(e){}var i=document.getElementById('login-theme-icon');if(i)i.className=d?'fas fa-sun text-amber-300':'fas fa-moon text-blue-200';})()"
                    aria-label="Alternar tema Claro/Escuro" title="Alternar Modo Claro / Escuro"
                    class="absolute top-3 right-3 w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-sm">
                <i id="login-theme-icon" class="fas fa-moon text-blue-200"></i>
            </button>
            <script>(function(){var i=document.getElementById('login-theme-icon');if(i&&document.documentElement.classList.contains('dark'))i.className='fas fa-sun text-amber-300';})();</script>
            <h1 class="text-2xl font-bold tracking-wider">DevSolutio</h1>
            <p class="text-blue-200 text-sm mt-1">Portal do Cliente · Serviços, OS, Contratos &amp; Notas Fiscais</p>
        </div>

        <div class="p-6 sm:p-8">
            <?php if (!empty($error)): ?>
                <div class="bg-red-50 border border-red-300 text-red-800 px-4 py-3 rounded-lg text-sm mb-5" role="alert">
                    <?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="flex border-b border-gray-200 mb-6">
                <button type="button" id="tab-login"
                    class="flex-1 pb-3 text-center font-semibold transition-colors <?= $activeTab === 'login' ? 'text-corpBlue-600 border-b-2 border-corpBlue-600' : 'text-gray-500 hover:text-corpBlue-600' ?>"
                    onclick="switchTab('login')">Entrar</button>
                <button type="button" id="tab-register"
                    class="flex-1 pb-3 text-center font-semibold transition-colors <?= $activeTab === 'register' ? 'text-corpBlue-600 border-b-2 border-corpBlue-600' : 'text-gray-500 hover:text-corpBlue-600' ?>"
                    onclick="switchTab('register')">Criar Conta</button>
            </div>

            <!-- Login Form -->
            <form id="form-login" action="<?= BASE_URL ?>/auth/login" method="POST" class="<?= $activeTab === 'login' ? '' : 'hidden' ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-4">
                    <label for="login_cpf_cnpj" class="block text-sm font-medium text-gray-700 mb-1">CPF, CNPJ ou E-mail (Funcionário)</label>
                    <input type="text" id="login_cpf_cnpj" name="cpf_cnpj" required
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500 outline-none"
                        placeholder="Digite seu CPF, CNPJ ou e-mail" oninput="maskCpfCnpjSmart(this)">
                </div>

                <div class="mb-4">
                    <label for="login_senha" class="block text-sm font-medium text-gray-700 mb-1">Senha</label>
                    <input type="password" id="login_senha" name="senha" required
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500 outline-none"
                        placeholder="Sua senha">
                    <p class="text-xs text-gray-500 mt-1.5">
                        Primeiro acesso cadastrado pela DevSolutio? Use seu <strong>CPF ou CNPJ (apenas números)</strong> como senha inicial.
                    </p>
                </div>

                <button type="submit" class="w-full bg-corpBlue-600 text-white font-semibold py-2.5 px-4 rounded-lg hover:bg-corpBlue-700 transition-all shadow">
                    Acessar o Portal
                </button>

                <div class="mt-5 text-center text-xs text-gray-500">
                    Ainda não tem cadastro?
                    <button type="button" onclick="switchTab('register')" class="text-corpBlue-600 font-semibold hover:underline">Criar Conta Completa</button>
                </div>
            </form>

            <!-- Register Form (Completo para Nota Fiscal NFS-e / NF-e) -->
            <form id="form-register" action="<?= BASE_URL ?>/auth/register" method="POST" class="space-y-5 <?= $activeTab === 'register' ? '' : 'hidden' ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-900">
                    Preencha seus dados completos para emissão de <strong>Nota Fiscal (NFS-e / NF-e)</strong> e acesso ao Portal do Cliente DevSolutio.
                </div>

                <!-- Tipo de Pessoa -->
                <div class="flex items-center gap-6">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-semibold text-gray-700">
                        <input type="radio" name="reg_tipo_pessoa" value="PF" <?= $oldTipo === 'PF' ? 'checked' : '' ?> onchange="toggleTipoPessoa('PF')">
                        Pessoa Física (CPF)
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-semibold text-gray-700">
                        <input type="radio" name="reg_tipo_pessoa" value="PJ" <?= $oldTipo === 'PJ' ? 'checked' : '' ?> onchange="toggleTipoPessoa('PJ')">
                        Pessoa Jurídica (CNPJ)
                    </label>
                </div>

                <!-- Dados Principais e Fiscais -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label id="lbl-doc" class="block text-xs font-semibold text-gray-700 mb-1"><?= $oldTipo === 'PJ' ? 'CNPJ *' : 'CPF *' ?> <span class="font-normal text-[11px] text-corpBlue-600">(CNPJ preenche automático)</span></label>
                        <input type="text" id="reg_cpf_cnpj" name="reg_cpf_cnpj" required value="<?= htmlspecialchars((string)($old['cpf_cnpj'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none"
                            placeholder="000.000.000-00">
                        <p id="reg_cnpj_status" class="hidden"></p>
                    </div>

                    <div>
                        <label id="lbl-nome" class="block text-xs font-semibold text-gray-700 mb-1"><?= $oldTipo === 'PJ' ? 'Razão Social *' : 'Nome Completo *' ?></label>
                        <input type="text" name="reg_nome" required value="<?= htmlspecialchars((string)($old['nome'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    </div>

                    <div class="pj-only <?= $oldTipo === 'PJ' ? '' : 'hidden' ?>">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nome Fantasia</label>
                        <input type="text" name="reg_nome_fantasia" value="<?= htmlspecialchars((string)($old['nome_fantasia'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    </div>

                    <div class="pj-only <?= $oldTipo === 'PJ' ? '' : 'hidden' ?>">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nome do Responsável</label>
                        <input type="text" name="reg_responsavel_nome" value="<?= htmlspecialchars((string)($old['responsavel_nome'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    </div>

                    <div class="pj-only <?= $oldTipo === 'PJ' ? '' : 'hidden' ?>">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-semibold text-gray-700">Inscrição Estadual (IE)</label>
                            <label class="inline-flex items-center gap-1 text-xs text-gray-600 cursor-pointer">
                                <input type="checkbox" name="reg_ie_isento" value="1" <?= !empty($old['ie_isento']) ? 'checked' : '' ?> onchange="document.getElementById('reg_ie').disabled = this.checked;"> Isento
                            </label>
                        </div>
                        <input type="text" id="reg_ie" name="reg_ie" value="<?= htmlspecialchars((string)($old['inscricao_estadual'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>

                    <div class="pj-only <?= $oldTipo === 'PJ' ? '' : 'hidden' ?>">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-semibold text-gray-700">Inscrição Municipal (IM)</label>
                            <label class="inline-flex items-center gap-1 text-xs text-gray-600 cursor-pointer">
                                <input type="checkbox" name="reg_im_isento" value="1" <?= !empty($old['im_isento']) ? 'checked' : '' ?> onchange="document.getElementById('reg_im').disabled = this.checked;"> Isento
                            </label>
                        </div>
                        <input type="text" id="reg_im" name="reg_im" value="<?= htmlspecialchars((string)($old['inscricao_municipal'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>

                    <div class="pj-only md:col-span-2 <?= $oldTipo === 'PJ' ? '' : 'hidden' ?>">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Regime Tributário (PJ)</label>
                        <select name="reg_regime_tributario" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <?php $reg = (string)($old['regime_tributario'] ?? ''); ?>
                            <option value="">Selecione...</option>
                            <option value="MEI" <?= $reg === 'MEI' ? 'selected' : '' ?>>MEI — Microempreendedor Individual</option>
                            <option value="Simples Nacional" <?= $reg === 'Simples Nacional' ? 'selected' : '' ?>>Simples Nacional</option>
                            <option value="Lucro Presumido" <?= $reg === 'Lucro Presumido' ? 'selected' : '' ?>>Lucro Presumido</option>
                            <option value="Lucro Real" <?= $reg === 'Lucro Real' ? 'selected' : '' ?>>Lucro Real</option>
                            <option value="Isento / Imune" <?= $reg === 'Isento / Imune' ? 'selected' : '' ?>>Isento / Imune / Órgão Público</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">E-mail Principal *</label>
                        <input type="email" name="reg_email" required value="<?= htmlspecialchars((string)($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="contato@empresa.com.br">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">E-mail Financeiro (NF / Cobranças)</label>
                        <input type="email" name="reg_email_financeiro" value="<?= htmlspecialchars((string)($old['email_financeiro'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="financeiro@empresa.com.br">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Telefone / WhatsApp *</label>
                        <input type="tel" name="reg_telefone" required value="<?= htmlspecialchars((string)($old['telefone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="(31) 99999-9999" oninput="maskPhone(this)">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Senha de Acesso *</label>
                        <input type="password" name="reg_senha" required minlength="6"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Mínimo 6 caracteres">
                    </div>
                </div>

                <!-- Endereço Completo (ViaCEP) -->
                <div class="border-t border-gray-200 pt-4">
                    <h3 class="text-xs font-bold uppercase text-gray-600 mb-3">Endereço Fiscal (Obrigatório para NF)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">CEP *</label>
                            <input type="text" id="reg_cep" name="reg_cep" required value="<?= htmlspecialchars((string)($old['cep'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="00000-000" onblur="buscarCepReg(this.value)">
                            <span id="reg-cep-status" class="text-[11px] text-gray-500"></span>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Logradouro *</label>
                            <input type="text" id="reg_logradouro" name="reg_logradouro" required value="<?= htmlspecialchars((string)($old['logradouro'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Número *</label>
                            <input type="text" id="reg_numero" name="reg_numero" required value="<?= htmlspecialchars((string)($old['numero'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Complemento</label>
                            <input type="text" name="reg_complemento" value="<?= htmlspecialchars((string)($old['complemento'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Bairro *</label>
                            <input type="text" id="reg_bairro" name="reg_bairro" required value="<?= htmlspecialchars((string)($old['bairro'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Cidade *</label>
                            <input type="text" id="reg_cidade" name="reg_cidade" required value="<?= htmlspecialchars((string)($old['cidade'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">UF *</label>
                            <input type="text" id="reg_estado" name="reg_estado" required maxlength="2" value="<?= htmlspecialchars((string)($old['estado'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm uppercase">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-corpBlue-700 text-white font-semibold py-2.5 px-4 rounded-lg hover:bg-corpBlue-900 transition-all shadow">
                    Concluir Cadastro e Acessar Portal
                </button>
            </form>
        </div>

        <div class="bg-slate-50 border-t border-gray-200 px-6 py-3 text-center text-[11px] text-gray-500">
            DevSolutio · Nova Lima - MG · +55 (31) 98249-4565 · suporte@devsolutio.com.br
        </div>
    </div>

    <script>
        function switchTab(tab) {
            const card = document.getElementById('auth-card');
            const loginForm = document.getElementById('form-login');
            const registerForm = document.getElementById('form-register');
            const loginTab = document.getElementById('tab-login');
            const registerTab = document.getElementById('tab-register');

            if (tab === 'login') {
                card.classList.remove('max-w-3xl');
                card.classList.add('max-w-md');
                loginForm.classList.remove('hidden');
                registerForm.classList.add('hidden');
                loginTab.className = 'flex-1 pb-3 text-center font-semibold transition-colors text-corpBlue-600 border-b-2 border-corpBlue-600';
                registerTab.className = 'flex-1 pb-3 text-center font-semibold transition-colors text-gray-500 hover:text-corpBlue-600';
            } else {
                card.classList.remove('max-w-md');
                card.classList.add('max-w-3xl');
                registerForm.classList.remove('hidden');
                loginForm.classList.add('hidden');
                registerTab.className = 'flex-1 pb-3 text-center font-semibold transition-colors text-corpBlue-600 border-b-2 border-corpBlue-600';
                loginTab.className = 'flex-1 pb-3 text-center font-semibold transition-colors text-gray-500 hover:text-corpBlue-600';
            }
        }

        function toggleTipoPessoa(tipo) {
            const pjFields = document.querySelectorAll('.pj-only');
            const lblDoc = document.getElementById('lbl-doc');
            const lblNome = document.getElementById('lbl-nome');
            const docInput = document.getElementById('reg_cpf_cnpj');
            if (tipo === 'PJ') {
                pjFields.forEach(el => el.classList.remove('hidden'));
                lblDoc.innerHTML = 'CNPJ * <span class="font-normal text-[11px] text-corpBlue-600">(CNPJ preenche automático)</span>';
                lblNome.textContent = 'Razão Social *';
                docInput.placeholder = '00.000.000/0000-00';
            } else {
                pjFields.forEach(el => el.classList.add('hidden'));
                lblDoc.innerHTML = 'CPF * <span class="font-normal text-[11px] text-corpBlue-600">(CNPJ preenche automático)</span>';
                lblNome.textContent = 'Nome Completo *';
                docInput.placeholder = '000.000.000-00';
            }
        }

        function maskCpfCnpjSmart(input) {
            // Se contiver letra ou @, trata como e-mail (subconta de funcionário) sem aplicar máscara
            if (/[a-zA-Z@]/.test(input.value)) return;
            maskCpfCnpjOnly(input);
        }

        function maskCpfCnpjOnly(input) {
            let v = input.value.replace(/\D/g, '').slice(0, 14);
            if (v.length <= 11) {
                v = v.replace(/(\d{3})(\d)/, '$1.$2');
                v = v.replace(/(\d{3})(\d)/, '$1.$2');
                v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            } else {
                v = v.replace(/^(\d{2})(\d)/, '$1.$2');
                v = v.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
                v = v.replace(/\.(\d{3})(\d)/, '.$1/$2');
                v = v.replace(/(\d{4})(\d)/, '$1-$2');
            }
            input.value = v;
        }

        function maskPhone(input) {
            let v = input.value.replace(/\D/g, '').slice(0, 11);
            v = v.replace(/^(\d{2})(\d)/g, '($1) $2');
            v = v.replace(/(\d)(\d{4})$/, '$1-$2');
            input.value = v;
        }

        async function buscarCepReg(cep) {
            const digits = (cep || '').replace(/\D/g, '');
            const statusEl = document.getElementById('reg-cep-status');
            if (digits.length !== 8) return;
            statusEl.textContent = 'Buscando endereço...';
            try {
                const resp = await fetch('https://viacep.com.br/ws/' + digits + '/json/');
                const data = await resp.json();
                if (!data.erro) {
                    document.getElementById('reg_logradouro').value = data.logradouro || '';
                    document.getElementById('reg_bairro').value = data.bairro || '';
                    document.getElementById('reg_cidade').value = data.localidade || '';
                    document.getElementById('reg_estado').value = data.uf || '';
                    statusEl.textContent = 'Endereço preenchido!';
                    document.getElementById('reg_numero').focus();
                } else {
                    statusEl.textContent = 'CEP não encontrado.';
                }
            } catch (e) {
                statusEl.textContent = '';
            }
        }
    </script>
    <script src="<?= BASE_URL ?>/assets/js/cnpj-autofill.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.DevSolutioCnpj) {
                window.DevSolutioCnpj.attach('#reg_cpf_cnpj', {
                    baseUrl: '<?= BASE_URL ?>',
                    root: document.getElementById('form-register'),
                    statusEl: '#reg_cnpj_status',
                    cnpjOnly: false,
                    overwrite: true,
                    onBeforeFill: function () {
                        const pjRadio = document.querySelector('#form-register input[name="reg_tipo_pessoa"][value="PJ"]');
                        if (pjRadio && !pjRadio.checked) {
                            pjRadio.checked = true;
                        }
                        toggleTipoPessoa('PJ');
                    },
                    fields: {
                        razao_social: 'input[name="reg_nome"]',
                        nome_fantasia: 'input[name="reg_nome_fantasia"]',
                        responsavel_nome: 'input[name="reg_responsavel_nome"]',
                        regime_tributario: 'select[name="reg_regime_tributario"]',
                        inscricao_estadual: '#reg_ie',
                        email: 'input[name="reg_email"]',
                        telefone: 'input[name="reg_telefone"]',
                        cep: '#reg_cep',
                        logradouro: '#reg_logradouro',
                        numero: '#reg_numero',
                        complemento: 'input[name="reg_complemento"]',
                        bairro: '#reg_bairro',
                        cidade: '#reg_cidade',
                        estado: '#reg_estado'
                    }
                });
            }
        });
    </script>
</body>
</html>