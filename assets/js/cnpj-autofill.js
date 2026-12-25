(function (global) {
    'use strict';

    function onlyDigits(val) {
        return String(val || '').replace(/\D/g, '');
    }

    function isValidCnpj(raw) {
        const d = onlyDigits(raw);
        if (d.length !== 14 || /^(\d)\1{13}$/.test(d)) return false;

        const calc = function (slice, weights) {
            let sum = 0;
            for (let i = 0; i < weights.length; i++) {
                sum += parseInt(slice.charAt(i), 10) * weights[i];
            }
            const rem = sum % 11;
            return rem < 2 ? 0 : 11 - rem;
        };

        const d1 = calc(d.slice(0, 12), [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        if (parseInt(d.charAt(12), 10) !== d1) return false;

        const d2 = calc(d.slice(0, 13), [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        return parseInt(d.charAt(13), 10) === d2;
    }

    function formatCpfCnpj(raw, cnpjOnly) {
        let v = onlyDigits(raw).slice(0, 14);
        if (!cnpjOnly && v.length <= 11) {
            v = v.replace(/(\d{3})(\d)/, '$1.$2');
            v = v.replace(/(\d{3})(\d)/, '$1.$2');
            v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            return v;
        }
        v = v.replace(/^(\d{2})(\d)/, '$1.$2');
        v = v.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
        v = v.replace(/\.(\d{3})(\d)/, '.$1/$2');
        v = v.replace(/(\d{4})(\d)/, '$1-$2');
        return v;
    }

    function formatPhone(raw) {
        let d = onlyDigits(raw);
        if (d.length > 11 && d.startsWith('55')) d = d.slice(2);
        if (d.length === 11) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
        if (d.length === 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
        return d;
    }

    function formatCep(raw) {
        const d = onlyDigits(raw).slice(0, 8);
        return d.length === 8 ? d.slice(0, 5) + '-' + d.slice(5) : d;
    }

    function normalizeBrasilApiClient(j, digits) {
        const tipoLog = String(j.descricao_tipo_de_logradouro || '').trim();
        const log = String(j.logradouro || '').trim();
        const logCompleto = (tipoLog && !log.toUpperCase().startsWith(tipoLog.toUpperCase()))
            ? (tipoLog + ' ' + log).trim()
            : log;

        let regime = '';
        if (j.opcao_pelo_mei) regime = 'MEI';
        else if (j.opcao_pelo_simples) regime = 'Simples Nacional';

        let responsavel = '';
        if (Array.isArray(j.qsa) && j.qsa.length > 0) {
            for (const s of j.qsa) {
                if (s && s.nome_socio) {
                    responsavel = String(s.nome_socio).trim();
                    const q = String(s.qualificacao_socio || '').toUpperCase();
                    if (q.includes('ADMIN') || q.includes('TITULAR') || q.includes('PRESIDENT')) break;
                }
            }
        }

        const razao = String(j.razao_social || '').trim();
        const fantasia = String(j.nome_fantasia || '').trim();
        const email = String(j.email || '').trim().toLowerCase();

        return {
            cnpj: formatCpfCnpj(digits, true),
            cnpj_digits: digits,
            razao_social: razao,
            nome_fantasia: fantasia || razao,
            responsavel_nome: responsavel,
            regime_tributario: regime,
            inscricao_estadual: '',
            email: email.includes('@') ? email : '',
            telefone: formatPhone(j.ddd_telefone_1 || j.ddd_telefone_2 || ''),
            cep: formatCep(j.cep || ''),
            logradouro: logCompleto,
            numero: String(j.numero || '').trim(),
            complemento: String(j.complemento || '').trim(),
            bairro: String(j.bairro || '').trim(),
            cidade: String(j.municipio || '').trim(),
            estado: String(j.uf || '').trim().toUpperCase().slice(0, 2),
            matriz_filial: String(j.descricao_identificador_matriz_filial || '').toUpperCase() === 'FILIAL' ? 'filial' : 'matriz',
            situacao_cadastral: String(j.descricao_situacao_cadastral || '').trim().toUpperCase(),
            fonte: 'brasilapi-browser'
        };
    }

    async function lookup(cnpjRaw, baseUrl) {
        const digits = onlyDigits(cnpjRaw);
        if (digits.length !== 14) {
            return { success: false, message: 'Informe os 14 dígitos do CNPJ.' };
        }
        if (!isValidCnpj(digits)) {
            return { success: false, message: 'CNPJ inválido. Verifique os números digitados.' };
        }

        const endpoint = String(baseUrl || '').replace(/\/$/, '') + '/auth/consultarCnpj/' + digits;
        try {
            const resp = await fetch(endpoint, {
                method: 'GET',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await resp.json().catch(() => null);
            if (resp.ok && json && json.success && json.data) {
                return { success: true, data: json.data, message: json.message || 'Dados carregados automaticamente.' };
            }
            if (resp.status === 404 || resp.status === 422 || resp.status === 429) {
                return { success: false, message: (json && json.message) || 'CNPJ não encontrado.' };
            }
        } catch (e) {
            // Segue para fallback client-side na BrasilAPI
        }

        try {
            const r = await fetch('https://brasilapi.com.br/api/cnpj/v1/' + digits, {
                headers: { 'Accept': 'application/json' }
            });
            if (r.status === 404) {
                return { success: false, message: 'CNPJ não encontrado na Receita Federal.' };
            }
            if (r.ok) {
                const j = await r.json();
                if (j && j.razao_social) {
                    return {
                        success: true,
                        data: normalizeBrasilApiClient(j, digits),
                        message: 'Dados carregados automaticamente.'
                    };
                }
            }
        } catch (e) {}

        return { success: false, message: 'Não foi possível consultar o CNPJ automaticamente. Preencha manualmente.' };
    }

    function setFieldValue(root, selector, value, overwrite) {
        if (!selector || value === undefined || value === null || String(value).trim() === '') return;
        const el = typeof selector === 'string' ? (root || document).querySelector(selector) : selector;
        if (!el || el.disabled) return;
        if (!overwrite && String(el.value || '').trim() !== '') return;

        if (el.tagName === 'SELECT') {
            const target = String(value).trim().toLowerCase();
            for (const opt of el.options) {
                if (String(opt.value).trim().toLowerCase() === target || String(opt.text).trim().toLowerCase() === target) {
                    el.value = opt.value;
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    return;
                }
            }
            return;
        }

        el.value = String(value);
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function setStatus(statusEl, type, text) {
        if (!statusEl) return;
        const cls = {
            loading: 'text-xs text-blue-600 mt-1 flex items-center gap-1.5 font-medium',
            success: 'text-xs text-emerald-700 mt-1 flex items-center gap-1.5 font-medium',
            warning: 'text-xs text-amber-700 mt-1 flex items-center gap-1.5 font-medium',
            error:   'text-xs text-red-600 mt-1 flex items-center gap-1.5 font-medium',
            idle:    'hidden'
        };
        const icons = {
            loading: '<i class="fas fa-spinner fa-spin"></i>',
            success: '<i class="fas fa-check-circle"></i>',
            warning: '<i class="fas fa-exclamation-triangle"></i>',
            error:   '<i class="fas fa-times-circle"></i>',
            idle:    ''
        };
        statusEl.className = cls[type] || cls.idle;
        statusEl.innerHTML = text ? (icons[type] + ' <span>' + String(text).replace(/</g, '&lt;') + '</span>') : '';
    }

    function attach(inputOrSelector, options) {
        const input = typeof inputOrSelector === 'string' ? document.querySelector(inputOrSelector) : inputOrSelector;
        if (!input || input.dataset.cnpjAutofillBound === '1') return null;
        input.dataset.cnpjAutofillBound = '1';

        const cfg = Object.assign({
            baseUrl: global.BASE_URL || '',
            root: input.form || document,
            cnpjOnly: false,
            overwrite: true,
            mask: true,
            fields: {},
            statusEl: null,
            onBeforeFill: null,
            onSuccess: null,
            onError: null
        }, options || {});

        let statusEl = typeof cfg.statusEl === 'string' ? (cfg.root || document).querySelector(cfg.statusEl) : cfg.statusEl;
        if (!statusEl) {
            statusEl = document.createElement('p');
            statusEl.className = 'hidden';
            input.insertAdjacentElement('afterend', statusEl);
        }

        let lastQueried = '';
        let debounceTimer = null;
        let inFlightId = 0;

        async function runLookup(force) {
            const digits = onlyDigits(input.value);
            if (digits.length < 14) {
                if (digits.length === 0) {
                    lastQueried = '';
                    setStatus(statusEl, 'idle', '');
                }
                return;
            }
            if (!isValidCnpj(digits)) {
                setStatus(statusEl, 'error', 'CNPJ inválido. Verifique os números digitados.');
                return;
            }
            if (!force && digits === lastQueried) {
                return;
            }

            lastQueried = digits;
            const reqId = ++inFlightId;
            setStatus(statusEl, 'loading', 'Consultando dados do CNPJ na Receita Federal...');

            const res = await lookup(digits, cfg.baseUrl);
            if (reqId !== inFlightId) return;

            if (!res.success || !res.data) {
                lastQueried = '';
                setStatus(statusEl, 'error', res.message || 'Não foi possível consultar o CNPJ.');
                if (typeof cfg.onError === 'function') cfg.onError(res);
                return;
            }

            const data = res.data;
            if (typeof cfg.onBeforeFill === 'function') {
                cfg.onBeforeFill(data);
            }

            Object.keys(cfg.fields).forEach(function (key) {
                setFieldValue(cfg.root, cfg.fields[key], data[key], cfg.overwrite);
            });

            const sit = data.situacao_cadastral || '';
            if (sit && sit !== 'ATIVA') {
                setStatus(statusEl, 'warning', 'Dados preenchidos! Atenção: situação cadastral na Receita = ' + sit + '.');
            } else {
                const label = sit ? ('Dados preenchidos automaticamente (Situação: ' + sit + ')') : 'Dados da empresa preenchidos automaticamente!';
                setStatus(statusEl, 'success', label);
            }

            if (typeof cfg.onSuccess === 'function') {
                cfg.onSuccess(data);
            }
        }

        input.addEventListener('input', function () {
            if (cfg.mask) {
                const raw = input.value;
                if (cfg.cnpjOnly || !/[a-zA-Z@]/.test(raw)) {
                    input.value = formatCpfCnpj(raw, cfg.cnpjOnly);
                }
            }
            const digits = onlyDigits(input.value);
            if (digits.length < 14) {
                lastQueried = '';
                setStatus(statusEl, 'idle', '');
                return;
            }
            if (digits.length === 14) {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    runLookup(false);
                }, 250);
            }
        });

        input.addEventListener('blur', function () {
            const digits = onlyDigits(input.value);
            if (digits.length === 14 && digits !== lastQueried) {
                clearTimeout(debounceTimer);
                runLookup(false);
            }
        });

        return { triggerLookup: runLookup };
    }

    global.DevSolutioCnpj = {
        onlyDigits: onlyDigits,
        isValid: isValidCnpj,
        format: formatCpfCnpj,
        lookup: lookup,
        attach: attach
    };
})(window);
