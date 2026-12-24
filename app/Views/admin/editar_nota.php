<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Editar Nota Fiscal #<?= Security::esc($nota['numero_nf']) ?></h2>
        <a href="<?= BASE_URL ?>/admin/financeiro" class="text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6">
        <form action="<?= BASE_URL ?>/admin/salvarEdicaoNota/<?= (int)$nota['id'] ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente (Leitura)</label>
                <input type="text" value="<?= Security::esc($nota['cliente_nome']) ?>" readonly class="w-full px-3 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg cursor-not-allowed">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                    <select name="tipo_nf" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="NFS-e" <?= ($nota['tipo_nf'] ?? 'NFS-e') === 'NFS-e' ? 'selected' : '' ?>>NFS-e</option>
                        <option value="NF-e" <?= ($nota['tipo_nf'] ?? '') === 'NF-e' ? 'selected' : '' ?>>NF-e</option>
                        <option value="Recibo" <?= ($nota['tipo_nf'] ?? '') === 'Recibo' ? 'selected' : '' ?>>Recibo</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Número da NF *</label>
                    <input type="text" name="numero_nf" value="<?= Security::esc($nota['numero_nf']) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor da Nota (R$) *</label>
                    <input type="text" name="valor" value="<?= number_format((float)$nota['valor'], 2, ',', '.') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Data de Emissão *</label>
                    <input type="date" name="data_emissao" value="<?= Security::esc($nota['data_emissao']) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Chave de Acesso</label>
                    <input type="text" name="chave_acesso" value="<?= Security::esc($nota['chave_acesso'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-xs">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Observações</label>
                <input type="text" name="observacoes" value="<?= Security::esc($nota['observacoes'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Substituir Arquivo PDF</label>
                    <input type="file" name="arquivo_nf" accept=".pdf,.xml" class="w-full text-sm border rounded-lg p-2 bg-gray-50">
                    <?php if (!empty($nota['arquivo_url'])): ?>
                        <a href="<?= BASE_URL . '/' . Security::esc($nota['arquivo_url']) ?>" target="_blank" class="inline-block mt-1 text-xs text-corpBlue-600 hover:underline">Ver PDF atual</a>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Anexar/Substituir XML</label>
                    <input type="file" name="arquivo_xml" accept=".xml,text/xml,application/xml" class="w-full text-sm border rounded-lg p-2 bg-gray-50">
                    <?php if (!empty($nota['arquivo_xml_url'])): ?>
                        <a href="<?= BASE_URL . '/' . Security::esc($nota['arquivo_xml_url']) ?>" target="_blank" class="inline-block mt-1 text-xs text-corpBlue-600 hover:underline">Ver XML atual</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold">
                    Salvar Alterações
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
