<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\UI;
use app\Helpers\Security;
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Meus Orçamentos</h2>
    <p class="text-sm text-gray-500">Confira as propostas enviadas pela DevSolutio, imprima ou baixe em PDF timbrado e aprove com pagamento online ou "Pagar Depois".</p>
</div>

<?php if (empty($orcamentos)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 text-center text-gray-500 py-12">
        <i class="fas fa-file-invoice text-4xl mb-3 text-gray-300"></i>
        <p>Nenhum orçamento disponível no momento.</p>
    </div>
<?php else: ?>
    <div class="space-y-5">
        <?php foreach ($orcamentos as $o):
            $pendente = ($o['status'] ?? '') === 'pendente';
            $decisionText = UI::budgetDecisionText($o);
            $mpId = !empty($o['mp_pagamento_id']) ? (int)$o['mp_pagamento_id'] : 0;
        ?>
        <article data-budget-card data-budget-id="<?= (int)$o['id'] ?>" data-status="<?= Security::esc($o['status']) ?>"
                 class="bg-white rounded-xl shadow-sm border <?= $pendente ? 'border-indigo-200 bg-indigo-50/40' : 'border-gray-100' ?> p-5 hover:shadow-md transition-shadow">
            <div class="flex flex-col sm:flex-row justify-between items-start gap-4 mb-4">
                <div class="min-w-0">
                    <h3 class="text-lg font-bold text-gray-800 break-words"><?= Security::esc($o['titulo']) ?></h3>
                    <p class="text-sm text-gray-500">Orçamento #<?= (int)$o['id'] ?> &middot; Enviado em <?= UI::date($o['created_at']) ?></p>
                    <?php if (!empty($o['ticket_id'])): ?>
                        <p class="text-xs text-indigo-600 mt-1"><i class="fas fa-link"></i> Referente ao chamado #<?= (int)$o['ticket_id'] ?><?= !empty($o['tipo_servico']) ? ' (' . Security::esc($o['tipo_servico']) . ')' : '' ?></p>
                    <?php endif; ?>
                    <?php if (!empty($o['data_validade'])): ?>
                        <p class="text-xs text-gray-500 mt-1"><i class="far fa-calendar-alt"></i> Válido até <?= UI::date($o['data_validade']) ?></p>
                    <?php endif; ?>
                </div>
                <div class="sm:text-right flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-2">
                    <p class="text-2xl font-bold text-gray-800"><?= UI::money($o['valor_total']) ?></p>
                    <div class="flex flex-col items-end gap-1">
                        <span data-budget-status-badge><?= UI::budgetStatusBadge($o['status']) ?></span>
                        <span data-budget-decision-text class="text-xs text-gray-500 <?= $decisionText === '' ? 'hidden' : '' ?>"><?= Security::esc($decisionText) ?></span>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg border border-gray-200 text-sm text-gray-700 whitespace-pre-wrap break-words">
                <strong class="block mb-2 text-gray-800">Descrição do Serviço / Peças:</strong>
                <?= Security::esc($o['descricao']) ?>
            </div>

            <?php if (($o['status'] ?? '') === 'rejeitado' && !empty($o['motivo_rejeicao'])): ?>
                <p class="mt-3 text-sm text-red-700 bg-red-50 border border-red-100 rounded-lg p-3"><i class="fas fa-comment-dots mr-1"></i> <strong>Seu motivo:</strong> <?= Security::esc($o['motivo_rejeicao']) ?></p>
            <?php endif; ?>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 mt-4 pt-4">
                <div class="flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/client/imprimirOrcamento/<?= (int)$o['id'] ?>" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-2 rounded-lg text-xs font-semibold">
                        <i class="fas fa-print mr-1"></i> Imprimir (A4)
                    </a>
                    <a href="<?= BASE_URL ?>/client/pdfOrcamento/<?= (int)$o['id'] ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-2 rounded-lg text-xs font-semibold">
                        <i class="fas fa-file-pdf text-red-600 mr-1"></i> Baixar em PDF
                    </a>
                </div>

                <div class="flex flex-wrap gap-2">
                    <?php if ($pendente && !empty($podeAprovar)): ?>
                        <form action="<?= BASE_URL ?>/client/responderOrcamento/<?= (int)$o['id'] ?>" method="POST" onsubmit="return confirm('Confirma a recusa deste orçamento?');">
                            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                            <input type="hidden" name="acao" value="rejeitar">
                            <button type="submit" class="bg-white border border-red-500 text-red-600 hover:bg-red-50 px-4 py-2 rounded-lg text-sm font-semibold">
                                <i class="fas fa-times mr-1"></i> Recusar
                            </button>
                        </form>
                        <button type="button"
                                onclick="abrirModalAprovarOrcamento(<?= (int)$o['id'] ?>, <?= htmlspecialchars(json_encode($o['titulo']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode(UI::money($o['valor_total'])), ENT_QUOTES, 'UTF-8') ?>)"
                                class="bg-green-600 text-white hover:bg-green-700 px-5 py-2 rounded-lg text-sm font-bold shadow-sm">
                            <i class="fas fa-check mr-1"></i> Aprovar Orçamento
                        </button>
                    <?php elseif (($o['status'] ?? '') === 'aprovado' && $mpId > 0): ?>
                        <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= $mpId ?>" class="bg-corpBlue-600 hover:bg-corpBlue-700 text-white px-5 py-2 rounded-lg text-sm font-bold shadow-sm">
                            <i class="fas fa-credit-card mr-1"></i> Ir para Pagamento (Pix / Cartão / Boleto)
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal de Aprovação com Formas de Pagamento ou Pagar Depois -->
<div id="modal-aprovar-orcamento" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <div class="flex items-start justify-between gap-3 mb-2">
            <h3 class="text-lg font-bold text-gray-900"><i class="fas fa-check-circle text-green-600 mr-2"></i> Aprovar Orçamento</h3>
            <button type="button" onclick="fecharModalAprovarOrcamento()" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <p class="text-sm text-gray-600 mb-1" id="orc-modal-titulo"></p>
        <p class="text-2xl font-extrabold text-corpBlue-900 mb-4" id="orc-modal-valor"></p>

        <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 text-xs text-blue-900 mb-4">
            <i class="fas fa-shield-alt mr-1"></i> Ao aprovar, você pode pagar imediatamente via <strong>Pix, Cartão de Crédito ou Boleto (Mercado Pago)</strong> ou escolher <strong>Pagar Depois</strong> para manter a pendência em aberto.
        </div>

        <form id="form-aprovar-orcamento" method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
            <input type="hidden" name="acao" value="aprovar">
            <button type="submit" name="modo_pagamento" value="agora" class="w-full flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-xl text-sm shadow">
                <i class="fas fa-qrcode"></i> Aprovar e Pagar Agora (Pix / Cartão / Boleto)
            </button>
            <button type="submit" name="modo_pagamento" value="depois" class="w-full flex items-center justify-center gap-2 bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 font-semibold py-2.5 px-4 rounded-xl text-sm">
                <i class="fas fa-clock"></i> Aprovar e Pagar Depois
            </button>
            <button type="button" onclick="fecharModalAprovarOrcamento()" class="w-full text-xs text-gray-500 hover:text-gray-800 py-1.5">Cancelar</button>
        </form>
    </div>
</div>

<script>
function abrirModalAprovarOrcamento(id, titulo, valorFmt) {
    document.getElementById('orc-modal-titulo').textContent = 'Orçamento #' + id + ' — ' + titulo;
    document.getElementById('orc-modal-valor').textContent = valorFmt;
    document.getElementById('form-aprovar-orcamento').action = '<?= BASE_URL ?>/client/responderOrcamento/' + id;
    document.getElementById('modal-aprovar-orcamento').classList.remove('hidden');
}
function fecharModalAprovarOrcamento() {
    document.getElementById('modal-aprovar-orcamento').classList.add('hidden');
}
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
