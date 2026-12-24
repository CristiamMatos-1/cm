<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';

$editAtivo = $editAtivo ?? null;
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
$statusMap = [
    'ativo'      => ['Ativo', 'bg-green-100 text-green-800'],
    'manutencao' => ['Em Manutenção', 'bg-amber-100 text-amber-800'],
    'inativo'    => ['Inativo', 'bg-gray-100 text-gray-700'],
    'baixado'    => ['Baixado', 'bg-red-100 text-red-700'],
];
?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Meu Patrimônio e Equipamentos</h2>
        <p class="text-sm text-gray-500">Cadastre e gerencie seus equipamentos, servidores, câmeras, roteadores e licenças para vincular rapidamente em Chamados e Ordens de Serviço.</p>
    </div>
    <button type="button" onclick="document.getElementById('form-patrimonio-box').classList.toggle('hidden')" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-semibold">
        <i class="fas fa-plus mr-1"></i> <?= $editAtivo ? 'Ocultar Formulário' : 'Novo Patrimônio' ?>
    </button>
</div>

<!-- Formulário de Cadastro / Edição -->
<div id="form-patrimonio-box" class="<?= $editAtivo ? '' : 'hidden' ?> bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between border-b pb-3 mb-4">
        <h3 class="text-lg font-bold text-gray-800">
            <i class="fas fa-laptop-house text-corpBlue-600 mr-2"></i>
            <?= $editAtivo ? 'Editar Equipamento #' . (int)$editAtivo['id'] : 'Cadastrar Novo Equipamento / Patrimônio' ?>
        </h3>
        <?php if ($editAtivo): ?>
            <a href="<?= BASE_URL ?>/client/patrimonio" class="text-xs text-gray-500 hover:underline">Cancelar edição</a>
        <?php endif; ?>
    </div>

    <form action="<?= BASE_URL ?>/client/<?= $editAtivo ? 'atualizarPatrimonio/' . (int)$editAtivo['id'] : 'salvarPatrimonio' ?>" method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Nome / Descrição do Equipamento *</label>
                <input type="text" name="nome_equipamento" required value="<?= Security::esc($editAtivo['nome_equipamento'] ?? '') ?>" placeholder="Ex: Notebook Recepção 01, Servidor ERP, Roteador MikroTik..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Categoria *</label>
                <select name="categoria" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    <?php foreach ($categorias as $k => $lbl): ?>
                        <option value="<?= $k ?>" <?= ($editAtivo['categoria'] ?? 'computador') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tag / Nº Patrimônio</label>
                <input type="text" name="tag_patrimonio" value="<?= Security::esc($editAtivo['tag_patrimonio'] ?? '') ?>" placeholder="PAT-001" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Marca</label>
                <input type="text" name="marca" value="<?= Security::esc($editAtivo['marca'] ?? '') ?>" placeholder="Dell, Lenovo, Hikvision..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Modelo</label>
                <input type="text" name="modelo" value="<?= Security::esc($editAtivo['modelo'] ?? '') ?>" placeholder="Latitude 5420, RB750Gr3..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nº de Série (S/N)</label>
                <input type="text" name="numero_serie" value="<?= Security::esc($editAtivo['numero_serie'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Aquisição</label>
                <input type="date" name="data_compra" value="<?= Security::esc($editAtivo['data_compra'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Garantia (Meses)</label>
                <input type="number" min="0" name="garantia_meses" value="<?= (int)($editAtivo['garantia_meses'] ?? 12) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Localização / Setor</label>
                <input type="text" name="localizacao_setor" value="<?= Security::esc($editAtivo['localizacao_setor'] ?? '') ?>" placeholder="Ex: Financeiro, Sala TI, Filial BH" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    <?php foreach ($statusMap as $sk => $sv): ?>
                        <option value="<?= $sk ?>" <?= ($editAtivo['status'] ?? 'ativo') === $sk ? 'selected' : '' ?>><?= $sv[0] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Observações Técnicas / Licenças</label>
            <textarea name="observacoes" rows="2" placeholder="Configurações, especificações, chave de licença, IP local..." class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?= Security::esc($editAtivo['observacoes'] ?? '') ?></textarea>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="submit" class="bg-corpBlue-600 text-white font-bold py-2 px-6 rounded-lg hover:bg-corpBlue-700 text-sm">
                <i class="fas fa-save mr-1"></i> <?= $editAtivo ? 'Salvar Alterações' : 'Cadastrar Equipamento' ?>
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden border-t-4 border-corpBlue-500">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Equipamento / Categoria</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tag / S/N</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Localização / Setor</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Aquisição / Garantia</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($ativos)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-desktop text-4xl mb-3 text-gray-300"></i>
                            <p class="font-medium">Você ainda não possui equipamentos registrados.</p>
                            <p class="text-xs mt-1">Clique em <strong>"Novo Patrimônio"</strong> acima para cadastrar computadores, servidores, câmeras ou licenças.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ativos as $a):
                        $cat = $categorias[$a['categoria'] ?? 'outro'] ?? ($a['categoria'] ?? 'Equipamento');
                        $st = $statusMap[$a['status'] ?? 'ativo'] ?? ['Ativo', 'bg-green-100 text-green-800'];
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm">
                            <div class="font-semibold text-gray-900"><?= Security::esc($a['nome_equipamento']) ?></div>
                            <div class="text-xs text-gray-500">
                                <?= Security::esc($cat) ?>
                                <?php if (!empty($a['marca']) || !empty($a['modelo'])): ?>
                                    &middot; <?= Security::esc(trim(($a['marca'] ?? '') . ' ' . ($a['modelo'] ?? ''))) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 font-mono">
                            <?php if (!empty($a['tag_patrimonio'])): ?>
                                <span class="inline-block bg-blue-50 text-blue-700 px-1.5 py-0.5 rounded font-semibold mr-1"><?= Security::esc($a['tag_patrimonio']) ?></span><br>
                            <?php endif; ?>
                            <?= Security::esc($a['numero_serie'] ?: '-') ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?= Security::esc($a['localizacao_setor'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-xs text-gray-600">
                            <?= !empty($a['data_compra']) ? date('d/m/Y', strtotime($a['data_compra'])) : '-' ?><br>
                            <?php
                            if (!empty($a['data_compra'])) {
                                $venc = strtotime('+' . (int)$a['garantia_meses'] . ' months', strtotime($a['data_compra']));
                                if (time() > $venc) {
                                    echo '<span class="text-red-600 font-semibold">Garantia expirada</span>';
                                } else {
                                    echo '<span class="text-green-600 font-semibold">Garantia até ' . date('m/Y', $venc) . '</span>';
                                }
                            }
                            ?>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="px-2 py-1 rounded-full font-semibold <?= $st[1] ?>"><?= $st[0] ?></span>
                        </td>
                        <td class="px-4 py-3 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="<?= BASE_URL ?>/client/novoChamado?asset_id=<?= (int)$a['id'] ?>" class="text-emerald-700 hover:underline font-semibold" title="Abrir chamado para este equipamento">
                                <i class="fas fa-headset"></i> Chamado
                            </a>
                            <a href="<?= BASE_URL ?>/client/patrimonio?editar=<?= (int)$a['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">
                                <i class="fas fa-edit"></i> Editar
                            </a>
                            <form action="<?= BASE_URL ?>/client/excluirPatrimonio/<?= (int)$a['id'] ?>" method="POST" class="inline" onsubmit="return confirm('Remover este equipamento do seu patrimônio?');">
                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                                <button type="submit" class="text-red-600 hover:underline font-semibold"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>