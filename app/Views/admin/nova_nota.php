<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="mb-6">
    <a href="<?= BASE_URL ?>/admin/financeiro" class="text-corpBlue-600 hover:text-corpBlue-800 font-medium text-sm">
        <i class="fas fa-arrow-left mr-1"></i> Voltar para Gestão Financeira
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 max-w-2xl mx-auto">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Enviar Nota Fiscal (PDF + XML)</h2>

    <form action="<?= BASE_URL ?>/admin/salvarNota" method="POST" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
            <select name="cliente_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <option value="">Selecione o Cliente...</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= Security::esc($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Vincular a um Contrato (Opcional)</label>
            <select name="contrato_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <option value="">Nota Avulsa (Sem Contrato)</option>
                <?php foreach ($contratos as $c): ?>
                    <option value="<?= (int)$c['id'] ?>">Contrato #<?= (int)$c['id'] ?> - <?= Security::esc($c['cliente_nome']) ?> (R$ <?= number_format((float)$c['valor_mensal'], 2, ',', '.') ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipo *</label>
                <select name="tipo_nf" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="NFS-e">NFS-e (Serviço)</option>
                    <option value="NF-e">NF-e (Produto)</option>
                    <option value="Recibo">Recibo</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Número da NF *</label>
                <input type="text" name="numero_nf" required placeholder="Ex: 2026-001" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor da NF (R$) *</label>
                <input type="text" name="valor" required placeholder="Ex: 500,00" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Emissão *</label>
                <input type="date" name="data_emissao" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Chave de Acesso / Código Verificação</label>
                <input type="text" name="chave_acesso" maxlength="80" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-xs">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Observações / Referência</label>
            <input type="text" name="observacoes" placeholder="Ex: Referente à mensalidade de Dezembro/2026" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Arquivo Principal (PDF) *</label>
                <input type="file" name="arquivo_nf" required accept="application/pdf, text/xml, application/xml" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Arquivo XML (Opcional)</label>
                <input type="file" name="arquivo_xml" accept="text/xml, application/xml, .xml" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-sm">
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="bg-green-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-green-700 transition-colors">
                <i class="fas fa-upload mr-2"></i> Disponibilizar NF para o Cliente
            </button>
        </div>
    </form>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>