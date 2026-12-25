<?php
use app\Helpers\Security;
use app\Helpers\UI;
$csrf = Security::esc($csrf_token ?? '');
$isPaid = in_array($venda['status'] ?? '', ['paga', 'entregue'], true);
?>
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Venda <?= Security::esc($venda['codigo_venda']) ?></h2>
            <p class="text-sm text-gray-500">Cliente: <strong><?= Security::esc($venda['cliente_nome']) ?></strong> · <?= UI::date($venda['created_at'], true) ?></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if (!empty($isAdmin) && !$isPaid): ?>
            <a href="<?= BASE_URL ?>/m/vendas/editar/<?= (int)$venda['id'] ?>" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow">
                <i class="fas fa-edit mr-1"></i> Editar Venda
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/vendas/imprimir/<?= (int)$venda['id'] ?>" target="_blank" class="px-3.5 py-2 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-bold shadow">
                <i class="fas fa-print mr-1"></i> Imprimir (A4 Timbrado)
            </a>
            <a href="<?= BASE_URL ?>/m/vendas/pdf/<?= (int)$venda['id'] ?>" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
            </a>
            <?php if (!empty($waLink) && !empty($isAdmin)): ?>
            <a href="<?= Security::esc($waLink) ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-bold shadow">
                <i class="fab fa-whatsapp mr-1"></i> Enviar WhatsApp
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/vendas" class="px-3 py-2 text-sm text-gray-600 hover:text-gray-900">&larr; Voltar</a>
        </div>
    </div>

    <!-- Fluxo de Aprovação e Pagamento Integrado (com Pagar Depois) -->
    <?php if (!$isPaid && $venda['status'] !== 'cancelada'): ?>
    <div class="bg-gradient-to-r from-emerald-50 to-blue-50 border border-emerald-200 rounded-xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-emerald-950"><i class="fas fa-credit-card mr-1"></i> Aprovação e Pagamento Online</h3>
            <p class="text-xs text-emerald-800 mt-1">Aprove este pedido escolhendo <strong>Pix ou Cartão</strong> (Mercado Pago) ou marque <strong>Pagar Depois</strong> para manter a pendência em aberto.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <?php if (!empty($venda['mp_pagamento_id'])): ?>
                <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= (int)$venda['mp_pagamento_id'] ?>" class="px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                    <i class="fas fa-bolt mr-1"></i> Pagar Agora (Pix / Cartão)
                </a>
            <?php else: ?>
                <button type="button" onclick="document.getElementById('modal-aprovar-venda').classList.remove('hidden')" class="px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                    <i class="fas fa-check-circle mr-1"></i> Aprovar e Escolher Pagamento
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Tipo</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Descrição</th>
                        <th class="px-4 py-2 text-center text-xs font-semibold text-gray-500 uppercase">Qtd</th>
                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">Unitário</th>
                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($itens as $it): ?>
                    <tr>
                        <td class="px-4 py-2.5 text-xs uppercase font-bold text-gray-500"><?= $it['tipo'] === 'servico' ? 'Serviço' : 'Produto' ?></td>
                        <td class="px-4 py-2.5 font-medium text-gray-900">
                            <?= Security::esc($it['descricao']) ?>
                            <?php if (!empty($it['ncm'])): ?>
                                <div class="text-[11px] font-mono text-amber-900 mt-0.5">
                                    NCM: <?= Security::esc($it['ncm']) ?>
                                    <?= !empty($it['cest']) ? (' · CEST: ' . Security::esc($it['cest'])) : '' ?>
                                    <?= !empty($it['cfop']) ? (' · CFOP: ' . Security::esc($it['cfop'])) : '' ?>
                                    <?= !empty($it['csosn_cst']) ? (' · CSOSN: ' . Security::esc($it['csosn_cst'])) : '' ?>
                                    · Origem: <?= (int)($it['origem_mercadoria'] ?? 0) ?>
                                    · <?= Security::esc($it['ean_gtin'] ?? 'SEM GTIN') ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-2.5 text-center text-xs"><?= rtrim(rtrim(number_format((float)$it['quantidade'], 2, ',', '.'), '0'), ',') ?> <?= Security::esc($it['unidade']) ?></td>
                        <td class="px-4 py-2.5 text-right"><?= UI::money($it['valor_unitario']) ?></td>
                        <td class="px-4 py-2.5 text-right font-bold"><?= UI::money($it['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pt-4 border-t border-gray-100">
            <div class="text-xs text-gray-600">
                <?php if (!empty($venda['observacoes'])): ?>
                    <strong>Observações:</strong> <?= nl2br(Security::esc($venda['observacoes'])) ?>
                <?php endif; ?>
            </div>
            <div class="text-right space-y-1">
                <div class="text-xs text-gray-500">Subtotal: <?= UI::money($venda['valor_subtotal']) ?> · Desconto: <?= UI::money($venda['valor_desconto']) ?></div>
                <div class="text-2xl font-extrabold text-corpBlue-900">Total: <?= UI::money($venda['valor_total']) ?></div>
            </div>
        </div>

        <?php if (!empty($isAdmin)): ?>
        <form action="<?= BASE_URL ?>/m/vendas/alterarStatus/<?= (int)$venda['id'] ?>" method="POST" class="pt-4 border-t border-gray-100 flex items-center justify-end gap-2">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <label class="text-xs font-semibold text-gray-600">Alterar Status:</label>
            <select name="status" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs bg-white">
                <?php foreach ($statuses as $k => $lbl): ?>
                    <option value="<?= Security::esc($k) ?>" <?= $venda['status'] === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 bg-slate-700 hover:bg-slate-800 text-white rounded-lg text-xs font-bold">Atualizar</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Aprovar Venda: Formas de Pagamento + Pagar Depois -->
<div id="modal-aprovar-venda" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="bg-emerald-700 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="text-sm font-bold"><i class="fas fa-check-circle mr-2"></i> Aprovar Pedido — Forma de Pagamento</h3>
            <button type="button" onclick="document.getElementById('modal-aprovar-venda').classList.add('hidden')" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/m/vendas/aprovar/<?= (int)$venda['id'] ?>" method="POST" class="p-5 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <p class="text-xs text-gray-600">Valor total do pedido: <strong class="text-gray-900"><?= UI::money($venda['valor_total']) ?></strong>. Escolha como deseja prosseguir:</p>
            <div class="space-y-2 text-sm">
                <label class="flex items-center gap-3 p-3 rounded-xl border border-gray-200 hover:border-emerald-400 cursor-pointer">
                    <input type="radio" name="forma_pagamento" value="pix" checked>
                    <div><strong class="block text-gray-800">Pix / Cartão (Pagar Agora)</strong><span class="text-xs text-gray-500">Abre imediatamente o Checkout Transparente Mercado Pago.</span></div>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-gray-200 hover:border-amber-400 cursor-pointer">
                    <input type="radio" name="forma_pagamento" value="pagar_depois">
                    <div><strong class="block text-gray-800">Pagar Depois</strong><span class="text-xs text-gray-500">Registra sua aprovação agora e mantém a fatura em aberto no portal.</span></div>
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-aprovar-venda').classList.add('hidden')" class="px-4 py-2 border border-gray-300 rounded-lg text-xs font-semibold">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow">Confirmar Aprovação</button>
            </div>
        </form>
    </div>
</div>
