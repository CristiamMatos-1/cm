<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-comment-dots text-corpBlue-600 mr-2"></i> Configurações de Mensagens Automáticas</h2>
            <p class="text-sm text-gray-500">Personalize os textos enviados automaticamente pelo Cron Job via <strong>E-mail e WhatsApp</strong> para orçamentos em aberto e vencimentos de contratos.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/agente-notificacoes" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-gray-900">
            <i class="fas fa-robot mr-1"></i> Painel do Agente / Logs
        </a>
    </div>

    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 text-xs text-blue-900">
        <p class="font-bold mb-1"><i class="fas fa-info-circle mr-1"></i> Variáveis (Placeholders) disponíveis nos textos:</p>
        <div class="flex flex-wrap gap-2 mt-1.5">
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{nome_cliente}}</code>
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{titulo_orcamento}}</code>
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{valor}}</code>
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{link_orcamento}}</code>
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{contrato_id}}</code>
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{vencimento}}</code>
            <code class="bg-white border border-blue-200 px-2 py-0.5 rounded">{{link_pagamento}}</code>
        </div>
    </div>

    <?php if (empty($mensagens)): ?>
        <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">
            Nenhuma configuração de mensagem encontrada. Recarregue a página para executar a migration automática.
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($mensagens as $m): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-gray-900"><?= Security::esc($m['titulo']) ?></h3>
                        <p class="text-xs text-gray-500 font-mono">Chave: <?= Security::esc($m['chave']) ?></p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= !empty($m['ativo']) ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' ?>">
                        <?= !empty($m['ativo']) ? 'Disparo Automático ATIVO' : 'Pausado' ?>
                    </span>
                </div>

                <form action="<?= BASE_URL ?>/admin/salvarMensagensAutomaticas" method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                    <input type="hidden" name="chave" value="<?= Security::esc($m['chave']) ?>">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assunto do E-mail</label>
                            <input type="text" name="assunto_email" value="<?= Security::esc($m['assunto_email'] ?? '') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Intervalo entre reenvios (horas)</label>
                            <input type="number" name="cooldown_horas" min="1" max="720" value="<?= (int)($m['cooldown_horas'] ?? 48) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Texto da Mensagem (enviada por E-mail e WhatsApp)</label>
                        <textarea name="corpo_mensagem" rows="5" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm leading-relaxed focus:ring-2 focus:ring-corpBlue-500 outline-none"><?= Security::esc($m['template_mensagem'] ?? '') ?></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t">
                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-700 cursor-pointer">
                            <input type="checkbox" name="ativo" value="1" <?= !empty($m['ativo']) ? 'checked' : '' ?> class="h-4 w-4 rounded text-corpBlue-600">
                            <span>Manter envio automático ativado no Cron Job</span>
                        </label>
                        <button type="submit" class="bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold px-5 py-2 rounded-lg text-sm shadow">
                            <i class="fas fa-save mr-1"></i> Salvar Mensagem
                        </button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php
        $phpBin = (defined('PHP_BINARY') && PHP_BINARY !== '' && stripos(PHP_BINARY, 'fpm') === false) ? PHP_BINARY : '/usr/local/bin/php';
        $cronCmdAuto = '0 9 * * * ' . $phpBin . ' ' . \Config\Env::rootPath('cron/agente_pendencias.php') . ' >> ' . \Config\Env::rootPath('storage/logs/cron_agente.log') . ' 2>&1';
    ?>
    <div class="mt-6 bg-gray-900 text-gray-100 rounded-xl p-5 text-xs">
        <p class="font-bold text-amber-300 mb-2"><i class="fas fa-terminal mr-1"></i> Comando Cron Job (cPanel) — Execução Diária/Periódica Automática</p>
        <code class="block bg-black/50 p-3 rounded font-mono text-emerald-300 overflow-x-auto break-all"><?= Security::esc($cronCmdAuto) ?></code>
        <p class="text-gray-400 mt-2">Executa automaticamente todos os dias às 09:00: gera mensalidades de contratos, envia lembretes de vencimento (E-mail + WhatsApp) e dispara a mensagem personalizada para todos os orçamentos em aberto sem necessidade de login manual.</p>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
