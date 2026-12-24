<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-tools text-corpBlue-600 mr-2"></i> Serviços Avulsos</h2>
    <p class="text-sm text-gray-500">Visualize, imprima ou aprove e pague seus serviços avulsos (via Pix, Cartão, Boleto ou Pagar Depois).</p>
</div>

<?php if (empty($servicos)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 text-center text-gray-500 py-12">
        <i class="fas fa-clipboard-list text-4xl mb-3 text-gray-300"></i>
        <p>Nenhum serviço avulso registrado para sua conta.</p>
    </div>
<?php else: ?>
    <div class="space-y-4">
        <?php foreach ($servicos as $s):
            $isAprovado = !empty($s['aprovado_em']) || ($s['status'] ?? '') === 'concluido';
            $mpId = !empty($s['mp_pagamento_id']) ? (int)$s['mp_pagamento_id'] : 0;
        ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-lg font-bold text-gray-900">Serviço Avulso #<?= (int)$s['id'] ?></h3>
                        <?php if (($s['status'] ?? '') === 'concluido'): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">Concluído / Pago</span>
                        <?php elseif ($isAprovado): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">Aprovado <?= !empty($s['pagar_depois']) ? '(Pagar Depois)' : '' ?></span>
                        <?php elseif (($s['status'] ?? '') === 'cancelado'): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700">Cancelado</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Pendente de Aprovação</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Data do Serviço: <?= date('d/m/Y', strtotime((string)$s['data_servico'])) ?></p>
                    <p class="text-sm text-gray-700 mt-3 whitespace-pre-wrap"><?= Security::esc($s['descricao']) ?></p>
                </div>
                <div class="text-left sm:text-right shrink-0">
                    <p class="text-2xl font-extrabold text-gray-900">R$ <?= number_format((float)$s['valor'], 2, ',', '.') ?></p>
                    <div class="flex flex-wrap sm:justify-end gap-2 mt-3">
                        <a href="<?= BASE_URL ?>/client/imprimirAvulso/<?= (int)$s['id'] ?>" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1.5 rounded-lg text-xs font-semibold">
                            <i class="fas fa-print mr-1"></i> Imprimir
                        </a>
                        <a href="<?= BASE_URL ?>/client/pdfAvulso/<?= (int)$s['id'] ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1.5 rounded-lg text-xs font-semibold">
                            <i class="fas fa-file-pdf text-red-600 mr-1"></i> PDF
                        </a>
                        <?php if (!$isAprovado && ($s['status'] ?? '') !== 'cancelado' && !empty($podeAprovar)): ?>
                            <button type="button" onclick="abrirModalAprovarAvulso(<?= (int)$s['id'] ?>, 'R$ <?= number_format((float)$s['valor'], 2, ',', '.') ?>')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-1.5 rounded-lg text-xs font-bold shadow-sm">
                                <i class="fas fa-check-circle mr-1"></i> Aprovar / Pagar
                            </button>
                        <?php elseif ($mpId > 0 && ($s['status'] ?? '') !== 'concluido'): ?>
                            <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= $mpId ?>" class="bg-corpBlue-600 hover:bg-corpBlue-700 text-white px-4 py-1.5 rounded-lg text-xs font-bold shadow-sm">
                                <i class="fas fa-credit-card mr-1"></i> Pagar Agora
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Aprovar Serviço Avulso (Formas de Pagamento ou Pagar Depois) -->
<div id="modal-aprovar-avulso" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-1"><i class="fas fa-check-circle text-emerald-600 mr-2"></i> Aprovar Serviço Avulso</h3>
        <p class="text-sm text-gray-600 mb-4">Valor: <strong id="avulso-modal-valor"></strong>. Escolha como deseja prosseguir com o pagamento:</p>

        <form id="form-aprovar-avulso" method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
            <button type="submit" name="modo_pagamento" value="agora" class="w-full flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-4 rounded-xl text-sm shadow">
                <i class="fas fa-qrcode"></i> Aprovar e Pagar Agora (Pix, Cartão ou Boleto)
            </button>
            <button type="submit" name="modo_pagamento" value="depois" class="w-full flex items-center justify-center gap-2 bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 font-semibold py-2.5 px-4 rounded-xl text-sm">
                <i class="fas fa-clock"></i> Aprovar e Pagar Depois (manter em aberto)
            </button>
            <button type="button" onclick="document.getElementById('modal-aprovar-avulso').classList.add('hidden')" class="w-full text-xs text-gray-500 hover:text-gray-800 py-1.5">Cancelar</button>
        </form>
    </div>
</div>

<script>
function abrirModalAprovarAvulso(id, valorFmt) {
    document.getElementById('avulso-modal-valor').textContent = valorFmt;
    document.getElementById('form-aprovar-avulso').action = '<?= BASE_URL ?>/client/aprovarAvulso/' + id;
    document.getElementById('modal-aprovar-avulso').classList.remove('hidden');
}
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
