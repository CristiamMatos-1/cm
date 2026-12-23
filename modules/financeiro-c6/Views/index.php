<?php
use app\Helpers\Security;
use app\Helpers\UI;

$statusBadge = [
    'pendente'  => 'bg-yellow-100 text-yellow-800',
    'pago'      => 'bg-green-100 text-green-800',
    'vencido'   => 'bg-red-100 text-red-800',
    'cancelado' => 'bg-gray-100 text-gray-700',
];
?>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Pagamentos Pix — Banco C6</h2>
        <p class="text-sm text-gray-500">Cobranças recorrentes (mensalidades), avulsas (OS) e baixa automática via Webhook.</p>
    </div>
    <?php if ($isStaff): ?>
        <div class="flex flex-wrap gap-2">
            <?php if (\Config\AuthMiddleware::isAdmin()): ?>
            <form action="<?= BASE_URL ?>/m/financeiro-c6/gerarRecorrentes" method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg shadow hover:bg-indigo-700 text-sm font-medium">
                    <i class="fas fa-sync-alt mr-1"></i> Gerar Mensalidades (<?= date('m/Y') ?>)
                </button>
            </form>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/financeiro-c6/nova" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-medium">
                <i class="fas fa-qrcode mr-1"></i> Nova Cobrança Pix
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($isStaff): ?>
<div class="mb-6 p-4 rounded-xl border <?= $c6Configured ? 'bg-green-50 border-green-200 text-green-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> text-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
        <strong>Status API C6 Bank (OAuth2 + mTLS):</strong>
        <?= $c6Configured ? 'Certificados mTLS e credenciais ativos no .env.' : 'Pendente configuração de C6_CLIENT_ID, C6_CLIENT_SECRET, C6_PIX_KEY e certificados (.crt/.key) em /storage/certs.' ?>
    </div>
    <div class="text-xs font-mono bg-white/80 px-3 py-1.5 rounded border">
        Webhook: <?= Security::esc($webhookUrl) ?>
    </div>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Descrição / Txid</th>
                    <?php if ($isStaff): ?>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th>
                    <?php endif; ?>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vencimento</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Valor</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ação</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($cobrancas)): ?>
                    <tr>
                        <td colspan="<?= $isStaff ? 6 : 5 ?>" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-qrcode text-3xl text-gray-300 mb-2 block"></i>
                            Nenhuma cobrança Pix encontrada.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($cobrancas as $c):
                        $cls = $statusBadge[$c['status']] ?? 'bg-gray-100 text-gray-800';
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= Security::esc($c['descricao']) ?></div>
                            <div class="text-xs font-mono text-gray-500">TXID: <?= Security::esc($c['txid']) ?></div>
                        </td>
                        <?php if ($isStaff): ?>
                            <td class="px-6 py-4 text-sm text-gray-700"><?= Security::esc($c['cliente_nome'] ?? '-') ?></td>
                        <?php endif; ?>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= UI::date($c['vencimento']) ?></td>
                        <td class="px-6 py-4 text-sm font-bold text-gray-900"><?= UI::money($c['valor']) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full <?= $cls ?>">
                                <?= Security::esc(ucfirst($c['status'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm font-medium">
                            <a href="<?= BASE_URL ?>/m/financeiro-c6/pagar/<?= (int)$c['id'] ?>" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold <?= $c['status'] === 'pago' ? 'bg-gray-100 text-gray-700 hover:bg-gray-200' : 'bg-corpBlue-600 text-white hover:bg-corpBlue-700' ?>">
                                <i class="fas fa-qrcode mr-1"></i> <?= $c['status'] === 'pago' ? 'Recibo' : 'Pagar / QR Code' ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isStaff && !empty($webhookLogs)): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h3 class="font-bold text-gray-800 mb-3"><i class="fas fa-satellite-dish text-corpBlue-600 mr-2"></i> Últimos Webhooks Recebidos (Banco C6)</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-xs">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left">Data</th>
                    <th class="px-3 py-2 text-left">Evento</th>
                    <th class="px-3 py-2 text-left">TXID</th>
                    <th class="px-3 py-2 text-left">Assinatura</th>
                    <th class="px-3 py-2 text-left">Processado</th>
                    <th class="px-3 py-2 text-left">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($webhookLogs as $wl): ?>
                <tr>
                    <td class="px-3 py-2"><?= UI::date($wl['created_at'], true) ?></td>
                    <td class="px-3 py-2 font-mono"><?= Security::esc($wl['evento']) ?></td>
                    <td class="px-3 py-2 font-mono"><?= Security::esc($wl['txid'] ?: '-') ?></td>
                    <td class="px-3 py-2"><?= !empty($wl['assinatura_valida']) ? '<span class="text-green-700 font-semibold">Válida</span>' : '<span class="text-red-700 font-semibold">Inválida</span>' ?></td>
                    <td class="px-3 py-2"><?= !empty($wl['processado']) ? '<span class="text-green-700">Sim</span>' : '<span class="text-orange-700">Não (' . Security::esc($wl['mensagem_erro'] ?: '-') . ')</span>' ?></td>
                    <td class="px-3 py-2 font-mono"><?= Security::esc($wl['ip_origem']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
