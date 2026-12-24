<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="mb-6">
    <a href="<?= BASE_URL ?>/admin/financeiro" class="text-corpBlue-600 hover:text-corpBlue-800 font-medium text-sm">
        <i class="fas fa-arrow-left mr-1"></i> Voltar para Gestão Financeira
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 max-w-3xl mx-auto">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Criar Novo Contrato de Prestação de Serviço</h2>

    <form action="<?= BASE_URL ?>/admin/salvarContrato" method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cliente (com dados fiscais para NF) *</label>
            <select name="cliente_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
                <option value="">Selecione o Cliente...</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= Security::esc($c['nome']) ?> (<?= Security::esc($c['cpf_cnpj']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Objeto do Contrato *</label>
            <input type="text" name="objeto_contrato" required placeholder="Ex: Suporte Técnico Preventivo/Corretivo, Gestão de TI e Hospedagem Mensal" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor Mensal (R$) *</label>
                <input type="text" name="valor_mensal" required placeholder="Ex: 1500,00" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Dia de Vencimento *</label>
                <input type="number" name="dia_vencimento" min="1" max="28" value="10" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Prazo de Renovação</label>
                <select name="prazo_renovacao_anos" required class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="1">1 Ano</option>
                    <option value="2">2 Anos</option>
                    <option value="3">3 Anos</option>
                    <option value="4">4 Anos</option>
                    <option value="5">5 Anos</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Início *</label>
                <input type="date" name="data_inicio" value="<?= date('Y-m-d') ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Validade *</label>
                <input type="date" name="data_validade" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>

        <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-lg">
            <label class="flex items-center gap-2.5 cursor-pointer text-sm text-blue-950 font-semibold">
                <input type="checkbox" name="auto_cobrar" value="1" checked class="h-4 w-4 rounded text-corpBlue-600">
                <span>Gerar cobrança mensal e disparar lembrete automático (E-mail + WhatsApp) antes e no dia do vencimento</span>
            </label>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cláusulas / Conteúdo do Contrato (SLA)</label>
            <textarea name="conteudo_sla" rows="6" placeholder="Redija as cláusulas principais do contrato e SLA..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"></textarea>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="bg-indigo-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-indigo-700 transition-colors">
                <i class="fas fa-save mr-2"></i> Salvar Contrato e Notificar Cliente
            </button>
        </div>
    </form>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>