<?php
use app\Helpers\Security;
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Abertura de Ordem de Serviço (OS)</h2>
            <p class="text-sm text-gray-500">Registro de entrada de Notebook/Desktop com checklist físico e fotos seguras.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/m/assistencia-tecnica/salvar" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <option value="">Selecione o cliente...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= Security::esc($c['nome']) ?> (<?= Security::esc($c['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Técnico Responsável</label>
                <select name="tecnico_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <option value="">Atribuir a mim</option>
                    <?php foreach ($tecnicos as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= Security::esc($t['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Equipamento *</label>
                <select name="tipo_equipamento" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    <option value="notebook">Notebook</option>
                    <option value="desktop">Desktop</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Número de Série (S/N)</label>
                <input type="text" name="numero_serie" maxlength="120" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Marca *</label>
                <input type="text" name="marca" required maxlength="100" placeholder="Ex: Dell, Lenovo, Apple, Montado" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Modelo *</label>
                <input type="text" name="modelo" required maxlength="120" placeholder="Ex: Latitude 5420 / Workstation i7" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Acessórios Deixados</label>
                <input type="text" name="acessorios_deixados" placeholder="Ex: Carregador original 65W, bolsa preta, cabo de força" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Defeito Relatado pelo Cliente *</label>
                <textarea name="defeito_relatado" rows="3" required placeholder="Descreva os sintomas relatados na entrega do equipamento..." class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
            </div>
        </div>

        <!-- Checklist de Entrada -->
        <div class="border-t pt-5">
            <h3 class="font-bold text-gray-800 mb-3">Checklist Físico de Entrada</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <?php foreach ($checklistItems as $key => $label): ?>
                    <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border cursor-pointer hover:bg-gray-100 text-sm">
                        <input type="checkbox" name="checklist[]" value="<?= Security::esc($key) ?>" class="rounded text-corpBlue-600">
                        <span><?= Security::esc($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Fotos de Entrada -->
        <div class="border-t pt-5">
            <h3 class="font-bold text-gray-800 mb-2">Fotos do Estado Físico (JPG, PNG ou WEBP)</h3>
            <p class="text-xs text-gray-500 mb-3">Armazenadas com segurança em <code>/storage/uploads</code> (acesso protegido por autenticação).</p>
            <input type="file" name="fotos[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full text-sm border rounded-lg p-2 bg-gray-50">
        </div>

        <div class="flex justify-end pt-4 border-t">
            <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold text-sm">
                <i class="fas fa-check-circle mr-2"></i> Abrir Ordem de Serviço
            </button>
        </div>
    </form>
</div>
