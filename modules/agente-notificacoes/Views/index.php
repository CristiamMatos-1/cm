<?php
use app\Helpers\Security;
use app\Helpers\UI;
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Agente de Notificações e Cobrança</h2>
        <p class="text-sm text-gray-500">Automação via Cron Job (CLI) com prevenção de spam (cooldown de <?= (int)$cooldownHours ?>h).</p>
    </div>
    <form action="<?= BASE_URL ?>/m/agente-notificacoes/executarAgora" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
        <button type="submit" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-semibold">
            <i class="fas fa-play mr-1"></i> Executar Varredura Agora
        </button>
    </form>
</div>

<!-- KPIs de Pendências Detectadas -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-amber-500">
        <p class="text-xs font-semibold uppercase text-gray-500">Propostas Mkt Pendentes</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?= (int)$pendencias['mkt_propostas'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-indigo-500">
        <p class="text-xs font-semibold uppercase text-gray-500">Etapas Aguard. Cliente</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?= (int)$pendencias['mkt_etapas'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-blue-500">
        <p class="text-xs font-semibold uppercase text-gray-500">Orçamentos OS Pendentes</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?= (int)$pendencias['os_orcamentos'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-red-500">
        <p class="text-xs font-semibold uppercase text-gray-500">Faturas (≤ <?= (int)$daysBefore ?>d / Atraso)</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?= (int)$pendencias['faturas'] ?></p>
    </div>
</div>

<!-- Comando Cron Job cPanel -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6 space-y-2">
    <div class="flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-terminal text-corpBlue-600 mr-2"></i> Comando Cron Job (cPanel — Ex.: a cada 1 hora: <code>0 * * * *</code>)</h3>
        <span class="text-xs px-2.5 py-0.5 rounded-full <?= $whatsappActive ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>">
            WhatsApp Webhook: <?= $whatsappActive ? 'Ativo' : 'Desativado (.env)' ?>
        </span>
    </div>
    <pre class="bg-gray-900 text-green-400 p-3 rounded-lg text-xs overflow-x-auto"><?= Security::esc($cronCommand) ?></pre>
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
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Nenhum disparo registrado ainda.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $lg): ?>
                    <tr>
                        <td class="px-5 py-3 text-xs text-gray-600"><?= UI::date($lg['enviado_em'], true) ?></td>
                        <td class="px-5 py-3">
                            <div class="font-medium text-gray-900"><?= Security::esc($lg['destinatario_nome'] ?: '-') ?></div>
                            <div class="text-xs text-gray-500"><?= Security::esc($lg['destinatario_contato']) ?></div>
                        </td>
                        <td class="px-5 py-3 text-xs font-mono"><?= Security::esc($lg['tipo_pendencia']) ?> (#<?= (int)$lg['entidade_id'] ?>)</td>
                        <td class="px-5 py-3 text-xs uppercase font-semibold"><?= Security::esc($lg['canal']) ?></td>
                        <td class="px-5 py-3">
                            <?php if ($lg['status'] === 'enviado'): ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">Enviado</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800" title="<?= Security::esc($lg['detalhes_erro'] ?? '') ?>">Erro</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
