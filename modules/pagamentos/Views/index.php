<?php
use app\Helpers\Security;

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
    'pendente'   => 'Em Aberto',
    'em_analise' => 'Em Análise',
    'pago'       => 'Pago',
    'rejeitado'  => 'Rejeitado',
    'vencido'    => 'Vencido',
    'cancelado'  => 'Cancelado',
    'estornado'  => 'Estornado',
];
$publicConfig = $publicConfig ?? [];
$csrf = Security::esc($csrf_token ?? '');
?>

<?php if (!empty($isCliente)):
    $abertos = $recebiveisAbertos ?? [];
    $pagos = $recebiveisPagos ?? [];
    $resumo = $recebiveisResumo ?? ['total_pendente' => 0, 'qtd_pendente' => 0];
?>
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Valores em Aberto &amp; Pagamentos</h2>
        <p class="text-sm text-gray-500">Realize seus pagamentos via Pix ou Cartão. Para consultar todos os detalhes da execução, clique em <strong>Maiores detalhes</strong>.</p>
    </div>
    <div class="bg-white rounded-xl border border-amber-200 px-5 py-3 shadow-sm shrink-0">
        <p class="text-[11px] font-bold uppercase text-amber-700">Total em Aberto</p>
        <p class="text-2xl font-extrabold text-gray-900">R$ <?= number_format((float)($resumo['total_pendente'] ?? 0), 2, ',', '.') ?></p>
        <p class="text-xs text-gray-500"><?= count($abertos) ?> pagamento(s) pendente(s)</p>
    </div>
</div>

<!-- VALORES EM ABERTO (APENAS PAGAMENTO, SEM DESCRIÇÃO INLINE + BOTÃO MAIORES DETALHES) -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
        <h3 class="font-bold text-gray-800"><i class="fas fa-wallet text-corpBlue-600 mr-2"></i> Valores em Aberto</h3>
        <span class="text-xs font-semibold text-gray-500"><?= count($abertos) ?> item(ns)</span>
    </div>

    <?php if (empty($abertos)): ?>
        <div class="p-10 text-center text-gray-500">
            <i class="fas fa-check-circle text-4xl text-emerald-400 mb-3 block"></i>
            <p class="font-semibold text-gray-700">Você não possui valores em aberto no momento.</p>
        </div>
    <?php else: ?>
        <div class="divide-y divide-gray-100">
            <?php foreach ($abertos as $item):
                $st = (string)($item['status'] ?? 'pendente');
                $badge = $statusColors[$st] ?? 'bg-amber-100 text-amber-800';
                $label = $statusLabels[$st] ?? ucfirst($st);
                $vencFmt = !empty($item['vencimento']) ? date('d/m/Y', strtotime((string)$item['vencimento'])) : '-';
                $valorFmt = 'R$ ' . number_format((float)$item['valor'], 2, ',', '.');
                $mpId = !empty($item['mp_pagamento_id']) ? (int)$item['mp_pagamento_id'] : 0;
            ?>
            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-gray-50/70 transition-colors">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-corpBlue-50 text-corpBlue-700">
                            <?= Security::esc($item['origem_label']) ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $badge ?>">
                            <?= Security::esc($label) ?>
                        </span>
                    </div>
                    <div class="font-bold text-gray-900 text-base">
                        <?= Security::esc($item['titulo_curto']) ?>
                    </div>
                    <div class="text-xs text-gray-500">
                        <i class="far fa-calendar-alt mr-1"></i> Vencimento:
                        <strong class="<?= $st === 'vencido' ? 'text-rose-600' : 'text-gray-700' ?>"><?= Security::esc($vencFmt) ?></strong>
                    </div>
                </div>

                <div class="flex flex-col sm:items-end gap-2.5 shrink-0">
                    <div class="sm:text-right">
                        <div class="text-2xl font-extrabold text-gray-900 whitespace-nowrap"><?= Security::esc($valorFmt) ?></div>
                        <?php if (!empty($item['juros_isentos']) && (int)($item['dias_atraso'] ?? 0) > 0): ?>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                <i class="fas fa-handshake mr-1"></i> Negociação · Sem juros
                            </span>
                        <?php elseif ((float)($item['total_encargos'] ?? 0) > 0): ?>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800">
                                Inclui multa/juros (<?= (int)$item['dias_atraso'] ?>d de atraso)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                onclick="abrirMaioresDetalhes(<?= htmlspecialchars(json_encode($item['entidade']), ENT_QUOTES, 'UTF-8') ?>, <?= (int)$item['entidade_id'] ?>)"
                                class="inline-flex items-center px-3.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold">
                            <i class="fas fa-info-circle mr-1.5 text-corpBlue-600"></i> Maiores detalhes
                        </button>

                        <?php if ($mpId > 0): ?>
                            <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= $mpId ?>"
                               class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                                <i class="fas fa-credit-card mr-1.5"></i> Pagar
                            </a>
                        <?php else: ?>
                            <form action="<?= BASE_URL ?>/m/pagamentos/iniciarCliente" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="entidade" value="<?= Security::esc($item['entidade']) ?>">
                                <input type="hidden" name="entidade_id" value="<?= (int)$item['entidade_id'] ?>">
                                <input type="hidden" name="competencia" value="<?= Security::esc((string)($item['competencia'] ?? date('Y-m'))) ?>">
                                <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                                    <i class="fas fa-credit-card mr-1.5"></i> Pagar
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- HISTÓRICO DE PAGAMENTOS REALIZADOS -->
<?php if (!empty($pagos)): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
        <h3 class="font-bold text-gray-800"><i class="fas fa-history text-emerald-600 mr-2"></i> Pagamentos Realizados</h3>
        <span class="text-xs text-gray-500"><?= count($pagos) ?> registro(s)</span>
    </div>
    <div class="divide-y divide-gray-100">
        <?php foreach ($pagos as $p):
            $mpId = !empty($p['mp_pagamento_id']) ? (int)$p['mp_pagamento_id'] : 0;
            $pagoEmFmt = !empty($p['pago_em']) ? date('d/m/Y', strtotime((string)$p['pago_em'])) : date('d/m/Y', strtotime((string)$p['vencimento']));
        ?>
        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-semibold text-gray-800 text-sm"><?= Security::esc($p['titulo_curto']) ?></span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-green-100 text-green-800">Pago</span>
                </div>
                <div class="text-xs text-gray-500 mt-0.5">
                    Quitado em <?= Security::esc($pagoEmFmt) ?>
                    <?php if (!empty($p['forma_pagamento'])): ?>
                        · <?= Security::esc($p['forma_pagamento']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <span class="font-bold text-gray-900">R$ <?= number_format((float)$p['valor'], 2, ',', '.') ?></span>
                <button type="button"
                        onclick="abrirMaioresDetalhes(<?= htmlspecialchars(json_encode($p['entidade']), ENT_QUOTES, 'UTF-8') ?>, <?= (int)$p['entidade_id'] ?>)"
                        class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold">
                    Maiores detalhes
                </button>
                <?php if ($mpId > 0): ?>
                    <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= $mpId ?>" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold">
                        <i class="fas fa-receipt mr-1"></i> Comprovante
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- MODAL MAIORES DETALHES (PORTAL DO CLIENTE) -->
<div id="modal-maiores-detalhes" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[88vh] flex flex-col overflow-hidden">
        <div class="bg-corpBlue-900 text-white px-5 py-4 flex items-center justify-between shrink-0">
            <div>
                <p class="text-[11px] uppercase text-blue-200" id="det-origem">Detalhamento Completo</p>
                <h3 class="text-base font-bold" id="det-titulo">Carregando...</h3>
            </div>
            <button type="button" onclick="fecharMaioresDetalhes()" class="text-white/80 hover:text-white text-2xl leading-none">&times;</button>
        </div>
        <div id="det-body" class="p-5 overflow-y-auto space-y-4 text-sm text-gray-700">
            <div class="py-8 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i> Carregando detalhes completos...</div>
        </div>
        <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div id="det-links" class="flex flex-wrap gap-2"></div>
            <button type="button" onclick="fecharMaioresDetalhes()" class="px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs font-bold">
                Fechar
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('modal-maiores-detalhes');
    const origemEl = document.getElementById('det-origem');
    const tituloEl = document.getElementById('det-titulo');
    const bodyEl = document.getElementById('det-body');
    const linksEl = document.getElementById('det-links');

    function escHtml(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '' : String(s);
        return div.innerHTML;
    }

    function fmtMoney(v) {
        return 'R$ ' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    window.abrirMaioresDetalhes = async function(entidade, id) {
        modal.classList.remove('hidden');
        origemEl.textContent = 'Detalhamento Completo';
        tituloEl.textContent = 'Carregando...';
        bodyEl.innerHTML = '<div class="py-8 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i> Carregando detalhes completos...</div>';
        linksEl.innerHTML = '';

        try {
            const resp = await fetch('<?= BASE_URL ?>/m/pagamentos/detalhes/' + encodeURIComponent(entidade) + '/' + encodeURIComponent(id), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await resp.json();
            if (!resp.ok || !json.success || !json.data) {
                throw new Error((json && json.message) || 'Não foi possível carregar os detalhes.');
            }
            const d = json.data;
            origemEl.textContent = (d.origem_label || 'Pagamento') + (d.referencia ? ' · Ref. ' + d.referencia : '');
            tituloEl.textContent = d.titulo || 'Detalhes do Pagamento';

            let html = '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-xs">';
            html += '<div><span class="text-gray-500 block">Valor</span><strong class="text-base text-gray-900">' + escHtml(fmtMoney(d.valor)) + '</strong></div>';
            html += '<div><span class="text-gray-500 block">Status</span><strong class="text-gray-900">' + escHtml(d.status_label || d.status || '-') + '</strong></div>';
            if (d.vencimento) {
                const pts = String(d.vencimento).split('-');
                const vFmt = pts.length === 3 ? (pts[2] + '/' + pts[1] + '/' + pts[0]) : d.vencimento;
                html += '<div><span class="text-gray-500 block">Vencimento</span><strong class="text-gray-900">' + escHtml(vFmt) + '</strong></div>';
            }
            html += '</div>';

            if (d.campos_extras && Object.keys(d.campos_extras).length > 0) {
                html += '<div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">';
                for (const [k, v] of Object.entries(d.campos_extras)) {
                    if (v) {
                        html += '<div class="p-2.5 rounded-lg bg-blue-50/60 border border-blue-100"><span class="text-gray-500">' + escHtml(k) + ':</span> <strong class="text-gray-800">' + escHtml(v) + '</strong></div>';
                    }
                }
                html += '</div>';
            }

            if (d.descricao) {
                html += '<div><h4 class="text-xs font-bold uppercase text-gray-500 mb-1.5">Descrição Completa da Execução / Serviço</h4>';
                html += '<div class="p-4 rounded-xl bg-white border border-gray-200 whitespace-pre-wrap break-words leading-relaxed">' + escHtml(d.descricao) + '</div></div>';
            }

            if (Array.isArray(d.itens) && d.itens.length > 0) {
                html += '<div><h4 class="text-xs font-bold uppercase text-gray-500 mb-1.5">Itens Discriminados</h4>';
                html += '<div class="overflow-x-auto border border-gray-200 rounded-xl"><table class="min-w-full divide-y divide-gray-200 text-xs">';
                html += '<thead class="bg-gray-50"><tr><th class="px-3 py-2 text-left">Item</th><th class="px-3 py-2 text-center">Qtd</th><th class="px-3 py-2 text-right">Unit.</th><th class="px-3 py-2 text-right">Subtotal</th></tr></thead><tbody class="divide-y divide-gray-100">';
                for (const it of d.itens) {
                    html += '<tr><td class="px-3 py-2 font-medium text-gray-800">' + escHtml(it.descricao || '-') + '</td>';
                    html += '<td class="px-3 py-2 text-center">' + escHtml(it.quantidade ?? 1) + '</td>';
                    html += '<td class="px-3 py-2 text-right whitespace-nowrap">' + escHtml(fmtMoney(it.valor_unitario)) + '</td>';
                    html += '<td class="px-3 py-2 text-right font-bold whitespace-nowrap">' + escHtml(fmtMoney(it.subtotal)) + '</td></tr>';
                }
                html += '</tbody></table></div></div>';
            }

            bodyEl.innerHTML = html;

            if (d.print_url) {
                linksEl.innerHTML += '<a href="<?= BASE_URL ?>' + escHtml(d.print_url) + '" target="_blank" class="px-3 py-1.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold"><i class="fas fa-print mr-1"></i> Imprimir (A4)</a>';
            }
            if (d.pdf_url) {
                linksEl.innerHTML += '<a href="<?= BASE_URL ?>' + escHtml(d.pdf_url) + '" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold"><i class="fas fa-file-pdf mr-1"></i> Baixar em PDF</a>';
            }
        } catch (err) {
            bodyEl.innerHTML = '<div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">' + escHtml(err.message || 'Erro ao carregar detalhes.') + '</div>';
        }
    };

    window.fecharMaioresDetalhes = function() {
        modal.classList.add('hidden');
    };
})();
</script>

<?php else: ?>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Pagamentos — Mercado Pago</h2>
        <p class="text-sm text-gray-500">Cobranças de mensalidades, orçamentos, vendas, OS e serviços com Checkout Transparente (Pix e Cartão) e baixa automática via Webhook.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/admin/contabil" class="bg-amber-600 text-white px-4 py-2 rounded-lg shadow hover:bg-amber-700 text-sm font-medium">
            <i class="fas fa-hand-holding-usd mr-1"></i> Valores a Receber &amp; Baixa
        </a>
        <?php if (!empty($isSuperAdmin)): ?>
            <a href="<?= BASE_URL ?>/m/pagamentos/configuracoes" class="bg-purple-700 text-white px-4 py-2 rounded-lg shadow hover:bg-purple-800 text-sm font-medium">
                <i class="fas fa-key mr-1"></i> Config. Mercado Pago
            </a>
        <?php endif; ?>
        <?php if (!empty($isAdmin)): ?>
        <form action="<?= BASE_URL ?>/m/pagamentos/gerarRecorrentes" method="POST" class="inline">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="competencia" value="<?= date('Y-m') ?>">
            <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 text-sm font-medium">
                <i class="fas fa-sync-alt mr-1"></i> Gerar Mensalidades (<?= date('m/Y') ?>)
            </button>
        </form>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/m/pagamentos/nova" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-medium">
            <i class="fas fa-plus mr-1"></i> Nova Cobrança
        </a>
    </div>
</div>

<div class="mb-6 p-4 rounded-xl border <?= !empty($mpConfigured) ? 'bg-green-50 border-green-200 text-green-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> text-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
        <strong>Status Gateway Mercado Pago (<?= ($mpAmbiente ?? 'sandbox') === 'production' ? 'Produção' : 'Sandbox / Teste' ?>):</strong>
        <?php if (!empty($mpConfigured)): ?>
            Integração ativa. Meios habilitados:
            <?php
            $ativos = [];
            if (!empty($publicConfig['enable_pix'])) { $ativos[] = 'Pix'; }
            if (!empty($publicConfig['enable_credit_card'])) { $ativos[] = 'Cartão de Crédito'; }
            if (!empty($publicConfig['enable_bank_transfer'])) { $ativos[] = 'Transferência / Conta MP'; }
            echo Security::esc(implode(', ', $ativos));
            ?>.
        <?php else: ?>
            Integração aguardando configuração das credenciais pelo <strong>Superadministrador</strong>.
        <?php endif; ?>
    </div>
    <?php if (!empty($isSuperAdmin)): ?>
        <a href="<?= BASE_URL ?>/m/pagamentos/configuracoes" class="text-xs font-bold underline whitespace-nowrap">Gerenciar Credenciais &rarr;</a>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Descrição / Referência</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th>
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
                        <td colspan="7" class="px-6 py-10 text-center text-gray-500">Nenhuma cobrança registrada até o momento.</td>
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
                                <?php if (!empty($c['baixa_plataforma'])): ?>
                                    · <span class="text-emerald-700 font-sans font-semibold"><?= Security::esc($c['baixa_plataforma']) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-gray-700"><?= Security::esc($c['cliente_nome']) ?></td>
                        <td class="px-5 py-4 text-xs text-gray-600">
                            <div class="uppercase font-semibold"><?= Security::esc($c['baixa_plataforma'] ?: ($c['payment_method_id'] ?: 'Checkout MP')) ?></div>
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
                                <i class="fas <?= $st === 'pago' ? 'fa-receipt' : 'fa-credit-card' ?> mr-1"></i> <?= $st === 'pago' ? 'Detalhes' : 'Pagar / Baixar' ?>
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

<?php endif; ?>
