<?php
use app\Helpers\Security;
use app\Helpers\UI;

$isPaid = $cobranca['status'] === 'pago';
$qrImg = (string)($cobranca['pix_qrcode_base64'] ?? '');
if ($qrImg !== '' && strpos($qrImg, 'data:image') !== 0) {
    $qrImg = 'data:image/png;base64,' . $qrImg;
}
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Pagamento via Pix (Banco C6)</h2>
            <p class="text-sm text-gray-500"><?= Security::esc($cobranca['descricao']) ?></p>
        </div>
        <a href="<?= BASE_URL ?>/m/financeiro-c6" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b">
            <div>
                <p class="text-xs uppercase text-gray-500">Valor da Cobrança</p>
                <p class="text-3xl font-extrabold text-corpBlue-900"><?= UI::money($cobranca['valor']) ?></p>
                <p class="text-xs text-gray-500 mt-1">Vencimento: <?= UI::date($cobranca['vencimento']) ?> &middot; TXID: <span class="font-mono"><?= Security::esc($cobranca['txid']) ?></span></p>
            </div>
            <span class="px-4 py-1.5 rounded-full text-sm font-bold <?= $isPaid ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                <?= $isPaid ? 'PAGO' : strtoupper(Security::esc($cobranca['status'])) ?>
            </span>
        </div>

        <?php if ($isPaid): ?>
            <div class="p-5 rounded-xl bg-green-50 border border-green-200 text-green-900 text-center space-y-1">
                <i class="fas fa-check-circle text-4xl text-green-600 mb-2"></i>
                <p class="font-bold text-lg">Pagamento Confirmado!</p>
                <p class="text-sm">Baixado em <?= UI::date($cobranca['pago_em'], true) ?></p>
                <?php if (!empty($cobranca['c6_e2e_id'])): ?>
                    <p class="text-xs font-mono text-green-700">E2E ID: <?= Security::esc($cobranca['c6_e2e_id']) ?></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                <div class="flex flex-col items-center justify-center p-5 bg-gray-50 rounded-xl border">
                    <?php if ($qrImg !== ''): ?>
                        <img src="<?= Security::esc($qrImg) ?>" alt="QR Code Pix Banco C6" class="w-56 h-56 object-contain bg-white p-2 rounded-lg shadow-sm">
                    <?php else: ?>
                        <div class="w-56 h-56 flex flex-col items-center justify-center bg-white border-2 border-dashed border-gray-300 rounded-lg p-4 text-center text-gray-500">
                            <i class="fas fa-qrcode text-5xl text-gray-400 mb-3"></i>
                            <span class="text-xs">QR Code em imagem será exibido automaticamente assim que o certificado mTLS C6 estiver ativo. Use o Pix Copia e Cola ao lado.</span>
                        </div>
                    <?php endif; ?>
                    <p class="text-xs text-gray-500 mt-3 text-center">Abra o app do seu banco e aponte a câmera para o QR Code Pix.</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Pix Copia e Cola</label>
                        <textarea id="pix-copia-cola" readonly rows="5" class="w-full p-3 text-xs font-mono bg-gray-50 border rounded-lg"><?= Security::esc($cobranca['pix_copia_cola'] ?? '') ?></textarea>
                    </div>
                    <button type="button" id="btn-copy-pix" class="w-full bg-corpBlue-600 text-white py-2.5 px-4 rounded-lg font-semibold hover:bg-corpBlue-700 transition-colors">
                        <i class="fas fa-copy mr-2"></i> Copiar Código Pix
                    </button>
                    <p class="text-xs text-gray-500">Assim que o pagamento for compensado pelo Banco C6, a baixa ocorre automaticamente via Webhook.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isStaff && !$isPaid): ?>
            <div class="pt-4 border-t flex flex-wrap justify-end gap-3">
                <form action="<?= BASE_URL ?>/m/financeiro-c6/sincronizar/<?= (int)$cobranca['id'] ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-indigo-700">
                        <i class="fas fa-sync mr-1"></i> Consultar Status na API C6
                    </button>
                </form>
                <?php if (\Config\AuthMiddleware::isAdmin()): ?>
                <form action="<?= BASE_URL ?>/m/financeiro-c6/baixarManual/<?= (int)$cobranca['id'] ?>" method="POST" data-confirm="Confirmar baixa manual desta cobrança como PAGA?">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-emerald-700">
                        <i class="fas fa-check mr-1"></i> Dar Baixa Manual
                    </button>
                </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('btn-copy-pix')?.addEventListener('click', function () {
    const el = document.getElementById('pix-copia-cola');
    el.select();
    navigator.clipboard?.writeText(el.value);
    window.UI?.toast('success', 'Código Pix Copia e Cola copiado!');
});
</script>
