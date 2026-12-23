<?php
use app\Helpers\Security;

require_once APP_PATH . '/Views/layout/header.php';
$prefill = $prefill ?? [];
?>

<div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Emitir Cobrança — Mercado Pago</h2>
            <p class="text-sm text-gray-500">Crie uma cobrança vinculada ao cliente para pagamento via Checkout Transparente (Cartão de Crédito, Pix ou Transferência).</p>
        </div>
        <a href="<?= BASE_URL ?>/m/pagamentos" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/m/pagamentos/criar" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
        <input type="hidden" name="origem_id" value="<?= (int)($prefill['origem_id'] ?? 0) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="">Selecione...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)($prefill['cliente_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= Security::esc($c['nome']) ?> (<?= Security::esc($c['cpf_cnpj'] ?: 'sem doc') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Origem da Cobrança</label>
                <select name="origem_tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="avulso" <?= ($prefill['origem_tipo'] ?? '') === 'avulso' ? 'selected' : '' ?>>Avulso / Serviço</option>
                    <option value="marketing_mensalidade" <?= ($prefill['origem_tipo'] ?? '') === 'marketing_mensalidade' ? 'selected' : '' ?>>Mensalidade Marketing Digital</option>
                    <option value="os" <?= ($prefill['origem_tipo'] ?? '') === 'os' ? 'selected' : '' ?>>Ordem de Serviço (Assistência Técnica)</option>
                    <option value="contrato" <?= ($prefill['origem_tipo'] ?? '') === 'contrato' ? 'selected' : '' ?>>Contrato ITSM</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Descrição da Cobrança *</label>
            <input type="text" name="descricao" required maxlength="255"
                   value="<?= Security::esc($prefill['descricao'] ?: (!empty($prefill['origem_id']) ? 'Cobrança referente a ' . $prefill['origem_tipo'] . ' #' . $prefill['origem_id'] : '')) ?>"
                   placeholder="Ex.: Mensalidade Marketing Digital — Dezembro/2026"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$) *</label>
                <input type="number" step="0.01" min="1" name="valor" required value="<?= Security::esc($prefill['valor'] ?? '') ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Vencimento *</label>
                <input type="date" name="vencimento" required value="<?= date('Y-m-d', strtotime('+5 days')) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Competência (YYYY-MM)</label>
                <input type="text" name="competencia" value="<?= date('Y-m') ?>" pattern="\d{4}-\d{2}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>

        <div class="flex justify-end pt-3 border-t border-gray-100">
            <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-corpBlue-700 shadow">
                <i class="fas fa-credit-card mr-2"></i> Gerar Cobrança (Mercado Pago)
            </button>
        </div>
    </form>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
