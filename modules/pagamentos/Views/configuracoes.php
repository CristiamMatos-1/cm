<?php
use app\Helpers\Security;

$config = $config ?? [];
$auditLogs = $auditLogs ?? [];
$ambiente = $config['ambiente'] ?? 'sandbox';
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800 uppercase tracking-wide">
                    <i class="fas fa-shield-alt mr-1"></i> Exclusivo Superadministrador
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $ambiente === 'production' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' ?> uppercase">
                    <?= $ambiente === 'production' ? 'Produção' : 'Sandbox / Teste' ?>
                </span>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Configuração Oficial — Mercado Pago</h2>
            <p class="text-sm text-gray-500">Credenciais criptografadas em repouso (AES-256-GCM) e controle individual dos meios de pagamento do Checkout Transparente.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/pagamentos" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar para Pagamentos
        </a>
    </div>

    <?php if (empty($hasExplicitKey)): ?>
    <div class="p-4 rounded-xl border border-amber-300 bg-amber-50 text-amber-900 text-sm">
        <p class="font-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Recomendação de Segurança: defina <code>APP_ENCRYPTION_KEY</code> no arquivo <code>.env</code></p>
        <p class="text-xs leading-relaxed">
            As credenciais já estão sendo criptografadas com AES-256-GCM usando derivação do servidor, mas para máxima portabilidade e isolamento em produção recomendamos definir uma chave dedicada de 256 bits no <code>.env</code>:<br>
            <code class="inline-block mt-1 px-2 py-1 bg-amber-100 rounded text-[11px]">php -r "echo 'APP_ENCRYPTION_KEY=base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"</code>
        </p>
    </div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/m/pagamentos/salvarConfiguracoes" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

        <!-- 1. Ambiente -->
        <div>
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-3">1. Ambiente da Integração</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition <?= $ambiente === 'sandbox' ? 'border-amber-500 bg-amber-50/50' : 'border-gray-200 hover:border-gray-300' ?>">
                    <input type="radio" name="ambiente" value="sandbox" <?= $ambiente === 'sandbox' ? 'checked' : '' ?> class="mt-1">
                    <div>
                        <span class="font-bold text-gray-800 block">Sandbox / Teste</span>
                        <span class="text-xs text-gray-600">Utilize as <strong>Credenciais de Teste</strong> da aplicação (<code>APP_USR-...</code> de Conta de Teste em Checkout Transparente 2026 / Orders API ou <code>TEST-...</code> em Payments API) com cartões de teste (<code>APRO</code> / <code>FUND</code>).</span>
                    </div>
                </label>
                <label class="flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition <?= $ambiente === 'production' ? 'border-red-500 bg-red-50/50' : 'border-gray-200 hover:border-gray-300' ?>">
                    <input type="radio" name="ambiente" value="production" <?= $ambiente === 'production' ? 'checked' : '' ?> class="mt-1">
                    <div>
                        <span class="font-bold text-gray-800 block">Produção (Cobranças Reais)</span>
                        <span class="text-xs text-gray-600">Utilize credenciais produtivas (<code>APP_USR-...</code> da conta real). Todas as cobranças e baixas via Webhook serão reais.</span>
                    </div>
                </label>
            </div>
        </div>

        <!-- 2. Credenciais -->
        <div class="border-t border-gray-100 pt-6 space-y-4">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">2. Credenciais Mercado Pago Developers</h3>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Public Key (Chave Pública para SDK JS v2 / Payment Brick) *</label>
                <input type="text" name="public_key" value="<?= Security::esc($config['public_key'] ?? '') ?>" placeholder="APP_USR-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx ou TEST-..." autocomplete="off"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                <p class="text-xs text-gray-500 mt-1">Usada apenas no browser para tokenização segura de cartões e renderização do Payment Brick.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-gray-700">Access Token (Chave Privada API)</label>
                        <?php if (!empty($config['has_access_token'])): ?>
                            <span class="text-xs font-mono px-2 py-0.5 rounded bg-green-100 text-green-800">
                                <i class="fas fa-lock mr-1"></i> <?= Security::esc($config['access_token_mask'] ?? '****') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">Não configurado</span>
                        <?php endif; ?>
                    </div>
                    <input type="password" name="access_token" value="" autocomplete="new-password"
                           placeholder="<?= !empty($config['has_access_token']) ? 'Deixe em branco para manter o token atual' : 'APP_USR-... ou TEST-...' ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    <p class="text-xs text-gray-500 mt-1">Criptografado em AES-256-GCM no banco. Nunca é retornado completo para o frontend após salvo.</p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-gray-700">Webhook Secret (Assinatura Secreta x-signature)</label>
                        <?php if (!empty($config['has_webhook_secret'])): ?>
                            <span class="text-xs font-mono px-2 py-0.5 rounded bg-green-100 text-green-800">
                                <i class="fas fa-lock mr-1"></i> <?= Security::esc($config['webhook_secret_mask'] ?? '****') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800">Obrigatório para Webhook</span>
                        <?php endif; ?>
                    </div>
                    <input type="password" name="webhook_secret" value="" autocomplete="new-password"
                           placeholder="<?= !empty($config['has_webhook_secret']) ? 'Deixe em branco para manter o segredo atual' : 'Cole a assinatura secreta do painel Webhooks MP' ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    <p class="text-xs text-gray-500 mt-1">Usado para validar o HMAC-SHA256 do cabeçalho <code>x-signature</code> antes de processar qualquer baixa.</p>
                </div>
            </div>

            <!-- URL oficial do Webhook -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase text-slate-600">URL Oficial do Webhook (cadastrar em Mercado Pago Developers → Webhooks)</p>
                        <code id="webhook-url-text" class="text-sm font-mono text-corpBlue-700 break-all"><?= Security::esc($webhookUrl ?? '') ?></code>
                        <p class="text-xs text-slate-500 mt-1">Habilite os eventos de <strong>Pagamentos</strong> (<code>payment</code>) e <strong>Pedidos / Orders</strong> (<code>order</code>) e copie a Assinatura Secreta gerada para o campo acima.</p>
                    </div>
                    <button type="button" id="btn-copy-webhook" class="shrink-0 px-3 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-semibold text-slate-700">
                        <i class="fas fa-copy mr-1"></i> Copiar URL
                    </button>
                </div>
            </div>
        </div>

        <!-- 3. Toggles de Meios de Pagamento -->
        <div class="border-t border-gray-100 pt-6 space-y-4">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">3. Meios de Pagamento Habilitados no Checkout Transparente</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <label class="flex items-start justify-between gap-3 p-4 rounded-xl border border-gray-200 hover:border-corpBlue-300 cursor-pointer">
                    <div>
                        <div class="font-bold text-gray-800 text-sm"><i class="fas fa-qrcode text-emerald-600 mr-1"></i> Pix</div>
                        <p class="text-xs text-gray-500 mt-1">Pagamento instantâneo via API <code>/v1/payments</code> com QR Code, Copia e Cola e expiração.</p>
                    </div>
                    <input type="checkbox" name="enable_pix" value="1" <?= !empty($config['enable_pix']) ? 'checked' : '' ?> class="h-5 w-5 text-corpBlue-600 rounded mt-0.5">
                </label>

                <label class="flex items-start justify-between gap-3 p-4 rounded-xl border border-gray-200 hover:border-corpBlue-300 cursor-pointer">
                    <div>
                        <div class="font-bold text-gray-800 text-sm"><i class="fas fa-credit-card text-blue-600 mr-1"></i> Cartão de Crédito</div>
                        <p class="text-xs text-gray-500 mt-1">Tokenização PCI no navegador via Payment Brick (dados do cartão nunca trafegam no servidor).</p>
                    </div>
                    <input type="checkbox" name="enable_credit_card" value="1" <?= !empty($config['enable_credit_card']) ? 'checked' : '' ?> class="h-5 w-5 text-corpBlue-600 rounded mt-0.5">
                </label>

                <label class="flex items-start justify-between gap-3 p-4 rounded-xl border border-gray-200 hover:border-corpBlue-300 cursor-pointer">
                    <div>
                        <div class="font-bold text-gray-800 text-sm"><i class="fas fa-university text-indigo-600 mr-1"></i> Transferência / Outros</div>
                        <p class="text-xs text-gray-500 mt-1">Habilita Transferência via Conta Mercado Pago e Boleto Bancário / PEC no Payment Brick.</p>
                    </div>
                    <input type="checkbox" name="enable_bank_transfer" value="1" <?= !empty($config['enable_bank_transfer']) ? 'checked' : '' ?> class="h-5 w-5 text-corpBlue-600 rounded mt-0.5">
                </label>
            </div>

            <div class="max-w-xs">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tempo de Expiração do QR Code Pix (minutos)</label>
                <input type="number" name="pix_expiration_minutes" min="5" max="1440" value="<?= (int)($config['pix_expiration_minutes'] ?? 30) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
        </div>

        <!-- Ações -->
        <div class="border-t border-gray-100 pt-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" id="btn-test-connection" class="px-4 py-2 rounded-lg border border-corpBlue-600 text-corpBlue-700 hover:bg-corpBlue-50 text-sm font-semibold">
                        <i class="fas fa-stethoscope mr-1"></i> Testar Conexão &amp; Diagnosticar Credenciais
                    </button>
                    <span id="test-connection-status" class="text-xs text-gray-500"></span>
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-sm font-bold shadow">
                    <i class="fas fa-save mr-1"></i> Salvar Configurações com Criptografia
                </button>
            </div>
            <div id="test-diagnostic-panel" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs"></div>
        </div>
    </form>

    <!-- Log de Auditoria -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-800"><i class="fas fa-history text-purple-600 mr-2"></i> Log de Auditoria de Configurações</h3>
            <span class="text-xs text-gray-500">Últimos <?= count($auditLogs) ?> registros</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Data / Hora</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Superadmin</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Ação</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Ambiente</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Campos / Detalhes</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($auditLogs)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">Nenhuma alteração registrada ainda.</td>
                        </tr>
                    <?php else: foreach ($auditLogs as $log):
                        $campos = json_decode((string)($log['campos_alterados'] ?? '[]'), true);
                        $camposText = is_array($campos) ? implode(', ', $campos) : (string)($log['campos_alterados'] ?? '');
                    ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2.5 text-xs text-gray-600 whitespace-nowrap"><?= date('d/m/Y H:i:s', strtotime((string)$log['created_at'])) ?></td>
                            <td class="px-4 py-2.5 text-xs font-semibold text-gray-800">#<?= (int)$log['superadmin_id'] ?> — <?= Security::esc($log['superadmin_nome'] ?? 'Superadmin') ?></td>
                            <td class="px-4 py-2.5 text-xs font-mono text-purple-700"><?= Security::esc($log['acao']) ?></td>
                            <td class="px-4 py-2.5 text-xs uppercase font-semibold"><?= Security::esc($log['ambiente']) ?></td>
                            <td class="px-4 py-2.5 text-xs text-gray-600"><?= Security::esc($camposText) ?></td>
                            <td class="px-4 py-2.5 text-xs font-mono text-gray-500"><?= Security::esc($log['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const copyBtn = document.getElementById('btn-copy-webhook');
    const urlText = document.getElementById('webhook-url-text');
    if (copyBtn && urlText) {
        copyBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(urlText.textContent.trim()).then(function() {
                copyBtn.innerHTML = '<i class="fas fa-check text-green-600 mr-1"></i> Copiado!';
                setTimeout(function() {
                    copyBtn.innerHTML = '<i class="fas fa-copy mr-1"></i> Copiar URL';
                }, 2000);
            });
        });
    }

    const testBtn = document.getElementById('btn-test-connection');
    const statusEl = document.getElementById('test-connection-status');
    const diagPanel = document.getElementById('test-diagnostic-panel');
    if (testBtn && statusEl) {
        testBtn.addEventListener('click', async function() {
            testBtn.disabled = true;
            statusEl.className = 'text-xs text-gray-600';
            statusEl.textContent = 'Executando diagnóstico completo na API do Mercado Pago...';
            if (diagPanel) {
                diagPanel.innerHTML = '';
                diagPanel.classList.add('hidden');
            }

            try {
                const resp = await fetch('<?= BASE_URL ?>/m/pagamentos/testarConexao', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': <?= json_encode($csrf_token ?? '') ?>
                    }
                });
                const json = await resp.json();
                if (resp.ok && json.success && json.data) {
                    const hasWarnings = Array.isArray(json.data.warnings) && json.data.warnings.length > 0;
                    statusEl.className = hasWarnings ? 'text-xs font-semibold text-amber-700' : 'text-xs font-semibold text-green-700';
                    statusEl.textContent = json.data.message || 'Conexão validada!';

                    if (diagPanel) {
                        const checks = Array.isArray(json.data.checks) ? json.data.checks : [];
                        const warnings = Array.isArray(json.data.warnings) ? json.data.warnings : [];
                        diagPanel.innerHTML = '';

                        checks.forEach(function(c) {
                            const row = document.createElement('div');
                            row.className = 'flex items-start gap-2';
                            const badge = document.createElement('span');
                            badge.className = c.ok
                                ? 'px-1.5 py-0.5 rounded bg-green-100 text-green-800 font-bold shrink-0'
                                : 'px-1.5 py-0.5 rounded bg-red-100 text-red-800 font-bold shrink-0';
                            badge.textContent = c.ok ? 'OK' : 'ERRO';
                            const text = document.createElement('span');
                            text.className = 'text-slate-700';
                            text.textContent = c.item + ': ' + c.detail;
                            row.appendChild(badge);
                            row.appendChild(text);
                            diagPanel.appendChild(row);
                        });

                        warnings.forEach(function(w) {
                            const box = document.createElement('div');
                            box.className = 'mt-2 p-3 rounded-lg bg-amber-100 border border-amber-300 text-amber-950 font-medium leading-relaxed';
                            box.textContent = w;
                            diagPanel.appendChild(box);
                        });

                        diagPanel.classList.remove('hidden');
                    }
                } else {
                    statusEl.className = 'text-xs font-semibold text-red-700';
                    statusEl.textContent = json.message || 'Falha ao validar conexão.';
                }
            } catch (err) {
                statusEl.className = 'text-xs font-semibold text-red-700';
                statusEl.textContent = 'Erro de rede ao testar conexão.';
            } finally {
                testBtn.disabled = false;
            }
        });
    }
})();
</script>
