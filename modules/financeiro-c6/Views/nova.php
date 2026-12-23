<?php
use app\Helpers\Security;
?>

<div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Emitir Cobrança Pix — Banco C6</h2>
            <p class="text-sm text-gray-500">Gera cobrança Pix (QR Code + Copia e Cola) vinculada a mensalidade de marketing, OS ou serviço.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/financeiro-c6" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/m/financeiro-c6/criar" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <option value="">Selecione...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $prefillClienteId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= Security::esc($c['nome']) ?> (<?= Security::esc($c['cpf_cnpj']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Origem da Cobrança</label>
                <select name="origem_tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <option value="marketing_mensalidade" <?= $prefillOrigem === 'marketing_mensalidade' ? 'selected' : '' ?>>Mensalidade de Marketing</option>
                    <option value="os" <?= $prefillOrigem === 'os' ? 'selected' : '' ?>>Ordem de Serviço (Assistência Técnica)</option>
                    <option value="contrato" <?= $prefillOrigem === 'contrato' ? 'selected' : '' ?>>Contrato SLA</option>
                    <option value="avulso" <?= $prefillOrigem === 'avulso' ? 'selected' : '' ?>>Serviço Avulso</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ID de Referência (OS / Projeto)</label>
                <input type="number" name="origem_id" value="<?= $prefillOrigemId > 0 ? (int)$prefillOrigemId : '' ?>" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Descrição da Cobrança *</label>
                <input type="text" name="descricao" required maxlength="255" placeholder="Ex: Mensalidade Marketing Digital - Dez/2026 ou OS #2026..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$) *</label>
                <input type="text" name="valor" required value="<?= Security::esc($prefillValor) ?>" placeholder="0,00" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Vencimento *</label>
                <input type="date" name="vencimento" required value="<?= date('Y-m-d', strtotime('+3 days')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Competência (AAAA-MM)</label>
                <input type="text" name="competencia" value="<?= date('Y-m') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>

        <div class="flex justify-end pt-4 border-t">
            <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold text-sm">
                <i class="fas fa-qrcode mr-2"></i> Gerar Cobrança Pix C6
            </button>
        </div>
    </form>
</div>
