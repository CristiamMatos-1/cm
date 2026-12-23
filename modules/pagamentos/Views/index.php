<?php
use app\Helpers\Security;

require_once APP_PATH . '/Views/layout/header.php';

$statusColors = [
    'pendente'   => 'bg-amber-100 text-amber-800',
    'em_analise' => 'bg-blue-100 text-blue-800',
    'pago'       => 'bg-green-100 text-green-800',
    'rejeitado'  => 'bg-red-100 text-red-800',
    'vencido'    => 'bg-rose-100 text-rose-800',
    'cancelado'  => 'bg-gray-200 text-gray-700',
    'estornado'  => 'bg-purple-100 text-purple-800',
];
$statusLabels = [
    'pendente'   => 'Pendente',
    'em_analise' => 'Em Análise',
    'pago'       => 'Pago',
    'rejeitado'  => 'Rejeitado',
    'vencido'    => 'Vencido',
    'cancelado'  => 'Cancelado',
    'estornado'  => 'Estornado',
];
$publicConfig = $publicConfig ?? [];
?>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Pagamentos — Mercado Pago</h2>
        <p class="text-sm text-gray-500">Cobranças de mensalidades, OS e serviços com Checkout Transparente (Cartão, Pix e Transferência) e baixa automática via Webhook.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if (!empty($isSuperAdmin)): ?>
            <a href="<?= BASE_URL ?>/m/pagamentos/configuracoes" class="bg-purple-700 text-white px-4 py-2 rounded-lg shadow hover:bg-purple-800 text-sm font-medium">
                <i class="fas fa-key mr-1"></i> Config. Mercado Pago
            </a>
        <?php endif; ?>
        <?php if (!$isCliente): ?>
            <?php if (!empty($isAdmin)): ?>
            <form action="<?= BASE_URL ?>/m/pagamentos/gerarRecorrentes" method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                <input type="hidden" name="competencia" value="<?= date('Y-m') ?>">
                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 text-sm font-medium">
                    <i class="fas fa-sync-alt mr-1"></i> Gerar Mensalidades (<?= date('m/Y') ?>)
                </button>
            </form>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/pagamentos/nova" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-medium">
                <i class="fas fa-plus mr-1"></i> Nova Cobrança
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$isCliente): ?>
<div class="mb-6 p-4 rounded-xl border <?= !empty($mpConfigured) ? 'bg-green-50 border-green-200 text-green-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> text-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
        <strong>Status Gateway Mercado Pago (<?= ($mpAmbiente ?? 'sandbox') === 'production' ? 'Produção' : 'Sandbox / Teste' ?>):</strong>
        <?php if (!empty($mpConfigured)): ?>
            Integração ativa. Meios habilitados:
            <?php
            $ativos = [];
            if (!empty($publicConfig['enable_pix'])) { $ativos[] = 'Pix'; }
            if (!empty($publicConfig['enable_credit_card'])) { $ativos[] = 'Cartão de Crédito'; }
            if (!empty($publicConfig['enable_bank_transfer'])) { $ativos[] = 'Transferência / Outros'; }
            echo Security::esc(implode(', ', $ativos));
            ?>.
        <?php else: ?>
            Integração aguardando configuração das credenciais pelo <strong>Superadministrador</strong>.
        <?php endif; ?>
    </div>
    <?php if (!empty($isSuperAdmin)): ?>
        <a href="<?= BASE_URL ?>/m/pagamentos/configuracoes" class="text-xs font-bold underline whitespace-nowrap">Gerenciar Credenciais →</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Descrição / Referência</th>
                    <?php if (!$isCliente): ?><th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th><?php endif; ?>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Meio / Origem</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vencimento</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Valor</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ação</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($cobrancas)): ?>
                    <tr>
                        <td colspan="<?= $isCliente ? 6 : 7 ?>" class="px-6 py-10 text-center text-gray-500">Nenhuma cobrança registrada até o momento.</td>
                    </tr>
                <?php else: foreach ($cobrancas as $c):
                    $st = (string)$c['status'];
                    $badge = $statusColors[$st] ?? 'bg-gray-100 text-gray-700';
                    $label = $statusLabels[$st] ?? ucfirst($st);
                ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-gray-800"><?= Security::esc($c['descricao']) ?></div>
                            <div class="text-xs font-mono text-gray-400 mt-0.5">
                                Ref: <?= Security::esc($c['external_reference']) ?>
                                <?php if (!empty($c['mp_payment_id'])): ?>
                                    · MP #<?= Security::esc($c['mp_payment_id']) ?>
                                <?php endif; ?>
                                <?php if (($c['gateway'] ?? '') === 'legado'): ?>
                                    · <span class="text-amber-600 font-sans font-semibold">Histórico Legado</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <?php if (!$isCliente): ?>
                            <td class="px-5 py-4 text-gray-700"><?= Security::esc($c['cliente_nome']) ?></td>
                        <?php endif; ?>
                        <td class="px-5 py-4 text-xs text-gray-600">
                            <div class="uppercase font-semibold"><?= Security::esc($c['payment_method_id'] ?: 'Checkout MP') ?></div>
                            <div class="text-gray-400"><?= Security::esc(str_replace('_', ' ', (string)$c['origem_tipo'])) ?></div>
                        </td>
                        <td class="px-5 py-4 text-gray-700 whitespace-nowrap"><?= date('d/m/Y', strtotime((string)$c['vencimento'])) ?></td>
                        <td class="px-5 py-4 font-bold text-gray-900 whitespace-nowrap">R$ <?= number_format((float)$c['valor'], 2, ',', '.') ?></td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $badge ?>">
                                <?= Security::esc($label) ?>
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= (int)$c['id'] ?>" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold <?= $st === 'pago' ? 'bg-gray-100 text-gray-700 hover:bg-gray-200' : 'bg-corpBlue-600 text-white hover:bg-corpBlue-700' ?>">
                                <i class="fas <?= $st === 'pago' ? 'fa-receipt' : 'fa-credit-card' ?> mr-1"></i> <?= $st === 'pago' ? 'Detalhes' : 'Pagar / Checkout' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($isAdmin) && !empty($webhooks)): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h3 class="font-bold text-gray-800 mb-3"><i class="fas fa-satellite-dish text-corpBlue-600 mr-2"></i> Últimos Webhooks Recebidos (Mercado Pago)</h3>
    <div class="space-y-2 text-xs">
        <?php foreach ($webhooks as $w): ?>
            <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-gray-50 border border-gray-100">
                <div>
                    <span class="font-mono font-bold text-gray-700">ID: <?= Security::esc($w['mp_data_id'] ?: '-') ?></span>
                    <span class="text-gray-500 ml-2"><?= Security::esc($w['event_action'] ?: $w['event_type']) ?> · <?= Security::esc($w['ip_origem']) ?> · <?= date('d/m/Y H:i:s', strtotime((string)$w['created_at'])) ?></span>
                    <?php if (!empty($w['mensagem_erro'])): ?>
                        <div class="text-[11px] text-red-600 mt-0.5"><?= Security::esc($w['mensagem_erro']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="flex gap-2">
                    <span class="px-2 py-0.5 rounded font-semibold <?= $w['assinatura_valida'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= $w['assinatura_valida'] ? 'x-signature OK' : 'x-signature Inválida' ?>
                    </span>
                    <span class="px-2 py-0.5 rounded font-semibold <?= $w['processado'] ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' ?>">
                        <?= $w['processado'] ? 'Processado' : 'Pendente/Erro' ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
