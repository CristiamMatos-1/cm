<?php
use app\Helpers\Security;
use app\Helpers\UI;
$mensagens = $mensagens ?? [];
$smtpConfigured = !empty($smtpConfigured);
$whatsappActive = !empty($whatsappActive);
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Agente de Notificações e Cobrança</h2>
        <p class="text-sm text-gray-500">Automação via Cron Job (CLI) com prevenção de spam (cooldown padrão de <?= (int)$cooldownHours ?>h).</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/admin/mensagensAutomaticas" class="bg-white border border-gray-300 text-gray-700 px-3.5 py-2 rounded-lg hover:bg-gray-50 text-sm font-semibold">
            <i class="fas fa-comment-dots mr-1 text-corpBlue-600"></i> Tela Mensagens
        </a>
        <form action="<?= BASE_URL ?>/m/agente-notificacoes/executarAgora" method="POST">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
            <button type="submit" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-semibold">
                <i class="fas fa-play mr-1"></i> Executar Varredura Agora
            </button>
        </form>
    </div>
</div>

<!-- KPIs de Pendências Detectadas -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl shadow-sm border-l-4 border-amber-500">
        <p class="text-[11px] font-semibold uppercase text-gray-500">Propostas Mkt</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?= (int)($pendencias['mkt_propostas'] ?? 0) ?></p>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border-l-4 border-indigo-500">
        <p class="text-[11px] font-semibold uppercase text-gray-500">Etapas Aguard. Cliente</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?= (int)($pendencias['mkt_etapas'] ?? 0) ?></p>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border-l-4 border-blue-500">
        <p class="text-[11px] font-semibold uppercase text-gray-500">Orçamentos OS</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?= (int)($pendencias['os_orcamentos'] ?? 0) ?></p>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border-l-4 border-purple-500">
        <p class="text-[11px] font-semibold uppercase text-gray-500">Orçamentos Abertos</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?= (int)($pendencias['orcamentos_pendentes'] ?? 0) ?></p>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border-l-4 border-emerald-500">
        <p class="text-[11px] font-semibold uppercase text-gray-500">Contratos Auto</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?= (int)($pendencias['contratos_recorrentes'] ?? 0) ?></p>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border-l-4 border-red-500">
        <p class="text-[11px] font-semibold uppercase text-gray-500">Faturas (≤ <?= (int)$daysBefore ?>d / Atraso)</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?= (int)($pendencias['faturas'] ?? 0) ?></p>
    </div>
</div>

<!-- Status dos Canais e Comando Cron Job -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-terminal text-corpBlue-600 mr-2"></i> Agendamento Cron Job (cPanel — Ex.: a cada hora: <code>0 * * * *</code>)</h3>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold <?= $smtpConfigured ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' ?>">
                <i class="fas fa-envelope mr-1"></i> E-mail SMTP: <?= $smtpConfigured ? 'Configurado' : 'Pendente no .env' ?>
            </span>
            <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold <?= $whatsappActive ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>">
                <i class="fab fa-whatsapp mr-1"></i> WhatsApp API: <?= $whatsappActive ? 'Ativo' : 'Desativado (.env)' ?>
            </span>
        </div>
    </div>
    <div class="flex items-stretch gap-2">
        <code id="cron-cmd-text" class="flex-1 bg-slate-900 text-emerald-300 px-3.5 py-2.5 rounded-lg text-xs font-mono overflow-x-auto break-all"><?= Security::esc($cronCommand) ?></code>
        <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('cron-cmd-text').textContent.trim()); this.innerHTML='<i class=\'fas fa-check mr-1\'></i> Copiado';" class="shrink-0 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200">
            <i class="fas fa-copy mr-1"></i> Copiar
        </button>
    </div>
</div>

<!-- Mensagens Automáticas Configuráveis -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="px-6 py-4 bg-gray-50 border-b flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-bold text-gray-800"><i class="fas fa-comment-dots text-corpBlue-600 mr-2"></i> Mensagens Automáticas (E-mail e WhatsApp)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Placeholders disponíveis: <code>{{nome_cliente}}</code>, <code>{{titulo_orcamento}}</code>, <code>{{valor}}</code>, <code>{{link_orcamento}}</code>, <code>{{contrato_id}}</code>, <code>{{descricao}}</code>, <code>{{vencimento}}</code>, <code>{{link_pagamento}}</code></p>
        </div>
    </div>
    <div class="divide-y divide-gray-200">
        <?php if (empty($mensagens)): ?>
            <div class="p-6 text-center text-sm text-gray-500">Nenhum modelo de mensagem cadastrado.</div>
        <?php else: foreach ($mensagens as $m): ?>
            <form action="<?= BASE_URL ?>/m/agente-notificacoes/salvarMensagem" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                <input type="hidden" name="chave" value="<?= Security::esc($m['chave']) ?>">

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="font-bold text-gray-900 text-sm"><?= Security::esc($m['titulo']) ?></h4>
                        <span class="text-[11px] font-mono text-gray-500">Chave: <?= Security::esc($m['chave']) ?></span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= !empty($m['ativo']) ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' ?>">
                        <?= !empty($m['ativo']) ? 'Ativo' : 'Pausado' ?>
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Assunto do E-mail *</label>
                        <input type="text" name="assunto_email" required value="<?= Security::esc($m['assunto_email'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Cooldown (horas)</label>
                        <input type="number" name="cooldown_horas" min="1" max="720" required value="<?= (int)($m['cooldown_horas'] ?? 48) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Corpo da Mensagem *</label>
                    <textarea name="corpo_mensagem" rows="3" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm leading-relaxed"><?= Security::esc($m['template_mensagem'] ?? '') ?></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                        <input type="checkbox" name="ativo" value="1" <?= !empty($m['ativo']) ? 'checked' : '' ?> class="h-4 w-4 rounded text-corpBlue-600">
                        <span>Manter disparo automático ativo</span>
                    </label>
                    <button type="submit" class="px-4 py-2 bg-corpBlue-600 hover:bg-corpBlue-700 text-white rounded-lg text-xs font-bold shadow">
                        <i class="fas fa-save mr-1"></i> Salvar Mensagem
                    </button>
                </div>
            </form>
        <?php endforeach; endif; ?>
    </div>
</div>

<!-- Logs de Disparos (notificacoes_log) -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 bg-gray-50 border-b">
        <h3 class="font-bold text-gray-800">Histórico de Disparos (<code>notificacoes_log</code>)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-white">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Data/Hora</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Destinatário</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tipo Pendência</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Canal</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status / Detalhe</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Nenhum disparo registrado ainda.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $lg): ?>
                    <tr>
                        <td class="px-5 py-3 text-xs text-gray-600 whitespace-nowrap"><?= UI::date($lg['enviado_em'], true) ?></td>
                        <td class="px-5 py-3">
                            <div class="font-medium text-gray-900"><?= Security::esc($lg['destinatario_nome'] ?: '-') ?></div>
                            <div class="text-xs text-gray-500 break-all"><?= Security::esc($lg['destinatario_contato']) ?></div>
                        </td>
                        <td class="px-5 py-3 text-xs font-mono"><?= Security::esc($lg['tipo_pendencia']) ?> (#<?= (int)$lg['entidade_id'] ?>)</td>
                        <td class="px-5 py-3 text-xs uppercase font-semibold"><?= Security::esc($lg['canal']) ?></td>
                        <td class="px-5 py-3">
                            <?php if ($lg['status'] === 'enviado'): ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">Enviado</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">Erro</span>
                                <?php if (!empty($lg['detalhes_erro'])): ?>
                                    <div class="text-[11px] text-red-700 mt-1 max-w-xs break-words"><?= Security::esc($lg['detalhes_erro']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
