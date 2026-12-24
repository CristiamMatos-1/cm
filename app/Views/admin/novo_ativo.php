<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';

$ativo = $ativo ?? null;
$isEdit = !empty($ativo);
$categorias = [
    'computador' => 'Computador (Desktop)',
    'notebook'   => 'Notebook',
    'servidor'   => 'Servidor',
    'camera'     => 'Câmera / CFTV',
    'rede'       => 'Roteador / Switch / Rede',
    'impressora' => 'Impressora / Periférico',
    'licenca'    => 'Licença / Software',
    'outro'      => 'Outro Equipamento',
];
?>

<div class="mb-6">
    <a href="<?= BASE_URL ?>/admin/configuracoes" class="text-corpBlue-600 hover:text-corpBlue-800 font-medium text-sm">
        <i class="fas fa-arrow-left mr-1"></i> Voltar para Configurações e Patrimônio
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 max-w-3xl mx-auto">
    <h2 class="text-2xl font-bold text-gray-800 mb-6"><?= $isEdit ? 'Editar Equipamento / Patrimônio #' . (int)$ativo['id'] : 'Cadastrar Equipamento / Patrimônio' ?></h2>

    <form action="<?= BASE_URL ?>/admin/<?= $isEdit ? 'salvarEdicaoAtivo/' . (int)$ativo['id'] : 'salvarAtivo' ?>" method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Nome / Descrição do Equipamento *</label>
                <input type="text" name="nome_equipamento" required value="<?= Security::esc($ativo['nome_equipamento'] ?? '') ?>" placeholder="Ex: Servidor Dell PowerEdge R740" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Categoria</label>
                <select name="categoria" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <?php foreach ($categorias as $k => $lbl): ?>
                        <option value="<?= $k ?>" <?= ($ativo['categoria'] ?? 'computador') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tag / Patrimônio</label>
                <input type="text" name="tag_patrimonio" value="<?= Security::esc($ativo['tag_patrimonio'] ?? '') ?>" placeholder="PAT-001" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Marca</label>
                <input type="text" name="marca" value="<?= Security::esc($ativo['marca'] ?? '') ?>" placeholder="Dell, HP, Lenovo..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Modelo</label>
                <input type="text" name="modelo" value="<?= Security::esc($ativo['modelo'] ?? '') ?>" placeholder="Inspiron 15..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nº de Série</label>
                <input type="text" name="numero_serie" value="<?= Security::esc($ativo['numero_serie'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Aquisição</label>
                <input type="date" name="data_compra" value="<?= Security::esc($ativo['data_compra'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Garantia (Meses)</label>
                <input type="number" min="0" name="garantia_meses" value="<?= (int)($ativo['garantia_meses'] ?? 12) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Localização / Setor</label>
                <input type="text" name="localizacao_setor" value="<?= Security::esc($ativo['localizacao_setor'] ?? '') ?>" placeholder="Sala TI, Recepção..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="ativo" <?= ($ativo['status'] ?? 'ativo') === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                    <option value="manutencao" <?= ($ativo['status'] ?? '') === 'manutencao' ? 'selected' : '' ?>>Em Manutenção</option>
                    <option value="inativo" <?= ($ativo['status'] ?? '') === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                    <option value="baixado" <?= ($ativo['status'] ?? '') === 'baixado' ? 'selected' : '' ?>>Baixado</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Fornecedor</label>
                <select name="fornecedor_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <option value="">Não especificado...</option>
                    <?php foreach ($fornecedores as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= (int)($ativo['fornecedor_id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>><?= Security::esc($f['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Proprietário (Cliente)</label>
                <select name="cliente_id" class="w-full px-3 py-2 border border-blue-300 rounded-lg bg-white">
                    <option value="">Nossa Empresa (Patrimônio Próprio)</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)($ativo['cliente_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>Cliente: <?= Security::esc($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Observações Técnicas / Licenças</label>
            <textarea name="observacoes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?= Security::esc($ativo['observacoes'] ?? '') ?></textarea>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="bg-indigo-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-indigo-700 transition-colors">
                <i class="fas fa-save mr-2"></i> <?= $isEdit ? 'Atualizar Equipamento' : 'Salvar Equipamento' ?>
            </button>
        </div>
    </form>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>