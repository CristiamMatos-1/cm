(function () {
    'use strict';

    const ACCESS_TABLE_HTML =
        '<h3>Controles de Acesso e Credenciais</h3>' +
        '<table>' +
            '<thead><tr><th>Sistema / Serviço</th><th>URL / IP / Host</th><th>Usuário / Login</th><th>Senha / Observação</th></tr></thead>' +
            '<tbody>' +
                '<tr><td>Servidor / Painel</td><td>https://...</td><td>admin</td><td>••••••••</td></tr>' +
                '<tr><td>E-mail / Wi-Fi / VPN</td><td></td><td></td><td></td></tr>' +
            '</tbody>' +
        '</table><p><br></p>';

    function exec(editor, command, value) {
        editor.focus();
        try {
            document.execCommand(command, false, value || null);
        } catch (e) {
            // fallback silencioso
        }
    }

    function insertHtmlAtCursor(editor, html) {
        editor.focus();
        if (document.queryCommandSupported && document.queryCommandSupported('insertHTML')) {
            document.execCommand('insertHTML', false, html);
        } else {
            editor.innerHTML += html;
        }
    }

    function escapePlainToHtml(text) {
        if (!text) return '';
        if (/<(p|br|div|strong|b|em|i|u|ul|ol|li|h[2-4]|table|pre|code|blockquote)\b/i.test(text)) {
            return text;
        }
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML.replace(/\r?\n/g, '<br>');
    }

    function initRichEditor(textarea) {
        if (!textarea || textarea.dataset.richInitialized === '1') return;
        textarea.dataset.richInitialized = '1';

        const theme = textarea.dataset.richTheme || 'blue';
        const showAccessTableBtn = textarea.dataset.richAccessTable === '1';
        const placeholder = textarea.getAttribute('placeholder') || 'Digite aqui...';

        const borderClass = theme === 'amber' ? 'border-amber-300' : 'border-blue-300';
        const toolbarBg = theme === 'amber' ? 'bg-amber-100/70 border-amber-200' : 'bg-blue-100/70 border-blue-200';

        const wrapper = document.createElement('div');
        wrapper.className = 'rich-editor-wrapper rounded-lg border ' + borderClass + ' bg-white overflow-hidden shadow-xs';

        const toolbar = document.createElement('div');
        toolbar.className = 'rich-editor-toolbar flex flex-wrap items-center gap-1 px-2.5 py-2 border-b ' + toolbarBg;

        const buttons = [
            { cmd: 'bold', icon: 'fa-bold', title: 'Negrito' },
            { cmd: 'italic', icon: 'fa-italic', title: 'Itálico' },
            { cmd: 'underline', icon: 'fa-underline', title: 'Sublinhado' },
            { sep: true },
            { cmd: 'formatBlock', val: 'H3', icon: 'fa-heading', title: 'Título' },
            { cmd: 'insertUnorderedList', icon: 'fa-list-ul', title: 'Lista com marcadores' },
            { cmd: 'insertOrderedList', icon: 'fa-list-ol', title: 'Lista numerada' },
            { sep: true },
            { action: 'code', icon: 'fa-code', title: 'Bloco de Credencial / Código' },
            { action: 'link', icon: 'fa-link', title: 'Inserir Link (https://)' },
            { cmd: 'removeFormat', icon: 'fa-eraser', title: 'Limpar formatação' }
        ];

        const editor = document.createElement('div');
        editor.className = 'rich-editor-body rich-content p-3.5 text-sm text-gray-800 focus:outline-none min-h-[210px] max-h-[420px] overflow-y-auto';
        editor.contentEditable = 'true';
        editor.setAttribute('data-placeholder', placeholder);
        editor.innerHTML = escapePlainToHtml(textarea.value);

        const syncToTextarea = () => {
            const raw = editor.innerHTML.trim();
            const isBlank = raw === '' || raw === '<br>' || raw === '<p><br></p>' || raw === '<div><br></div>';
            textarea.value = isBlank ? '' : raw;
        };

        buttons.forEach((b) => {
            if (b.sep) {
                const sep = document.createElement('span');
                sep.className = 'w-px h-5 bg-gray-300 mx-1';
                toolbar.appendChild(sep);
                return;
            }
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.title = b.title;
            btn.className = 'px-2 py-1 text-xs rounded hover:bg-white/90 text-gray-700 hover:text-gray-950 transition-colors border border-transparent hover:border-gray-300';
            btn.innerHTML = '<i class="fas ' + b.icon + '"></i>';
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => {
                if (b.action === 'code') {
                    const sel = window.getSelection();
                    const selectedText = sel && sel.toString() ? sel.toString() : 'Usuario: \nSenha: ';
                    const esc = document.createElement('div');
                    esc.textContent = selectedText;
                    insertHtmlAtCursor(editor, '<pre><code>' + esc.innerHTML + '</code></pre><p><br></p>');
                } else if (b.action === 'link') {
                    const url = window.prompt('Informe a URL (ex.: https://exemplo.com.br):', 'https://');
                    if (url && /^(https?:\/\/|mailto:)/i.test(url.trim())) {
                        exec(editor, 'createLink', url.trim());
                    }
                } else {
                    exec(editor, b.cmd, b.val);
                }
                syncToTextarea();
            });
            toolbar.appendChild(btn);
        });

        if (showAccessTableBtn) {
            const sep = document.createElement('span');
            sep.className = 'w-px h-5 bg-gray-300 mx-1';
            toolbar.appendChild(sep);

            const tblBtn = document.createElement('button');
            tblBtn.type = 'button';
            tblBtn.title = 'Inserir modelo de tabela para senhas e controles de acesso';
            tblBtn.className = 'px-2.5 py-1 text-[11px] font-semibold rounded bg-white text-blue-800 border border-blue-200 hover:bg-blue-50 transition-colors';
            tblBtn.innerHTML = '<i class="fas fa-key mr-1"></i> Tabela de Acessos / Senhas';
            tblBtn.addEventListener('mousedown', (e) => e.preventDefault());
            tblBtn.addEventListener('click', () => {
                insertHtmlAtCursor(editor, ACCESS_TABLE_HTML);
                syncToTextarea();
            });
            toolbar.appendChild(tblBtn);
        }

        editor.addEventListener('input', syncToTextarea);
        editor.addEventListener('blur', syncToTextarea);

        const form = textarea.closest('form');
        if (form) {
            form.addEventListener('submit', syncToTextarea);
        }

        wrapper.appendChild(toolbar);
        wrapper.appendChild(editor);

        textarea.classList.add('hidden');
        textarea.parentNode.insertBefore(wrapper, textarea);
    }

    function boot() {
        document.querySelectorAll('textarea[data-rich-editor="1"]').forEach(initRichEditor);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
