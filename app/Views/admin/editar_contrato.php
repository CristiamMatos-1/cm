<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Editar Contrato #<?= (int)$contrato['id'] ?></h2>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL ?>/admin/imprimirContrato/<?= (int)$contrato['id'] ?>" target="_blank" class="bg-corpBlue-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-corpBlue-700">
                <i class="fas fa-print mr-1"></i> Imprimir (A4)
            </a>
            <a href="<?= BASE_URL ?>/admin/pdfContrato/<?= (int)$contrato['id'] ?>" class="bg-emerald-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-emerald-700">
                <i class="fas fa-file-pdf mr-1"></i> Baixar PDF
            </a>
            <a href="<?= BASE_URL ?>/admin/financeiro" class="text-gray-500 hover:text-gray-700 text-sm ml-2">
                <i class="fas fa-arrow-left mr-1"></i> Voltar
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6">
        <form action="<?= BASE_URL ?>/admin/salvarEdicaoContrato/<?= (int)$contrato['id'] ?>" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente (Leitura)</label>
                <input type="text" value="<?= Security::esc($contrato['cliente_nome']) ?>" readonly class="w-full px-3 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg cursor-not-allowed">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Objeto do Contrato</label>
                <input type="text" name="objeto_contrato" value="<?= Security::esc($contrato['objeto_contrato'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor Mensal (R$) *</label>
                    <input type="text" name="valor_mensal" value="<?= number_format((float)$contrato['valor_mensal'], 2, ',', '.') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Dia de Vencimento *</label>
                    <input type="number" name="dia_vencimento" min="1" max="28" value="<?= (int)($contrato['dia_vencimento'] ?? 10) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status do Contrato</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="ativo" <?= ($contrato['status'] ?? 'ativo') === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                        <option value="inativo" <?= ($contrato['status'] ?? '') === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                        <option value="cancelado" <?= ($contrato['status'] ?? '') === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Data de Início *</label>
                    <input type="date" name="data_inicio" value="<?= Security::esc($contrato['data_inicio']) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Data de Validade/Fim *</label>
                    <input type="date" name="data_validade" value="<?= Security::esc($contrato['data_validade']) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Renovação (Anos)</label>
                    <input type="number" name="prazo_renovacao_anos" value="<?= (int)$contrato['prazo_renovacao_anos'] ?>" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>

            <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-lg">
                <label class="flex items-center gap-2.5 cursor-pointer text-sm text-blue-950 font-semibold">
                    <input type="checkbox" name="auto_cobrar" value="1" <?= !isset($contrato['auto_cobrar']) || (int)$contrato['auto_cobrar'] === 1 ? 'checked' : '' ?> class="h-4 w-4 rounded text-corpBlue-600">
                    <span>Cobrança recorrente automática mensal (E-mail + WhatsApp)</span>
                </label>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Conteúdo do Contrato / SLA</label>
                <textarea name="conteudo_sla" rows="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?= Security::esc($contrato['conteudo_sla']) ?></textarea>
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
