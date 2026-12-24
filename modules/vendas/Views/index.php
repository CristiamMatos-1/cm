<?php
use app\Helpers\Security;
use app\Helpers\UI;
$statuses = $statuses ?? [];
?>
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><?= !empty($isCliente) ? 'Minhas Compras / Pedidos' : 'Módulo de Vendas & Catálogo' ?></h2>
            <p class="text-sm text-gray-500">Gestão de vendas de produtos, equipamentos e licenças integradas ao Checkout Mercado Pago e PDF timbrado.</p>
        </div>
        <?php if (empty($isCliente)): ?>
        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/m/vendas/catalogo" class="px-4 py-2 rounded-lg bg-slate-700 hover:bg-slate-800 text-white text-sm font-semibold shadow">
                <i class="fas fa-boxes mr-1"></i> Catálogo (Produtos / Serviços)
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/nova" class="px-4 py-2 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-sm font-bold shadow">
                <i class="fas fa-plus mr-1"></i> Nova Venda
            </a>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Código</th>
                        <?php if (empty($isCliente)): ?>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th>
                        <?php endif; ?>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Data</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Valor Total</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($vendas)): ?>
                        <tr><td colspan="<?= empty($isCliente) ? 6 : 5 ?>" class="px-6 py-10 text-center text-gray-400">Nenhuma venda registrada ainda.</td></tr>
                    <?php else: foreach ($vendas as $v):
                        $badge = match ($v['status']) {
                            'paga', 'entregue' => 'bg-green-100 text-green-800',
                            'aprovada'         => 'bg-blue-100 text-blue-800',
                            'cancelada'        => 'bg-red-100 text-red-700',
                            default            => 'bg-amber-100 text-amber-800',
                        };
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3.5 font-mono font-bold text-corpBlue-700"><?= Security::esc($v['codigo_venda']) ?></td>
                        <?php if (empty($isCliente)): ?>
                        <td class="px-5 py-3.5 font-medium text-gray-900"><?= Security::esc($v['cliente_nome']) ?></td>
                        <?php endif; ?>
                        <td class="px-5 py-3.5 text-xs text-gray-500"><?= UI::date($v['created_at'], true) ?></td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $badge ?>"><?= Security::esc($statuses[$v['status']] ?? $v['status']) ?></span>
                            <?php if (!empty($v['pagar_depois']) && !in_array($v['status'], ['paga', 'entregue'], true)): ?>
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Pagar Depois</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3.5 text-right font-bold text-gray-900"><?= UI::money($v['valor_total']) ?></td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            <a href="<?= BASE_URL ?>/m/vendas/ver/<?= (int)$v['id'] ?>" class="px-2.5 py-1.5 rounded bg-corpBlue-50 text-corpBlue-700 hover:bg-corpBlue-100 text-xs font-semibold">Detalhes / Pagar</a>
                            <a href="<?= BASE_URL ?>/m/vendas/imprimir/<?= (int)$v['id'] ?>" target="_blank" class="px-2.5 py-1.5 rounded bg-gray-100 text-gray-700 hover:bg-gray-200 text-xs font-semibold" title="Imprimir A4"><i class="fas fa-print"></i></a>
                            <a href="<?= BASE_URL ?>/m/vendas/pdf/<?= (int)$v['id'] ?>" class="px-2.5 py-1.5 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold" title="Baixar PDF"><i class="fas fa-file-pdf"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
