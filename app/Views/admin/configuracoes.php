<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <h2 class="text-2xl font-bold text-gray-800">Configurações e Patrimônio</h2>
    <div class="flex gap-2">
        <a href="<?= BASE_URL ?>/admin/novoAtivo" class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700 transition-colors text-sm font-medium">
            <i class="fas fa-desktop mr-1"></i> Cadastrar Ativo
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Dados da Empresa -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="font-bold text-gray-800"><i class="fas fa-building mr-2 text-corpBlue-500"></i> Dados da Minha Empresa</h3>
        </div>
        <div class="p-6">
            <form id="form-minha-empresa" action="<?= BASE_URL ?>/admin/salvarEmpresa" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?? '' ?>">
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">CNPJ <span class="text-xs font-normal text-corpBlue-600">(preenche automático)</span></label>
                        <input type="text" id="emp_cnpj" name="cnpj" value="<?= htmlspecialchars($empresa['cnpj'] ?? '') ?>" required placeholder="00.000.000/0001-00" class="w-full px-4 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-corpBlue-500 outline-none">
                        <p id="emp_cnpj_status" class="hidden"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                        <select id="emp_matriz_filial" name="matriz_filial" class="w-full px-4 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-corpBlue-500 outline-none">
                            <option value="matriz" <?= ($empresa['matriz_filial'] ?? '') === 'matriz' ? 'selected' : '' ?>>Matriz</option>
                            <option value="filial" <?= ($empresa['matriz_filial'] ?? '') === 'filial' ? 'selected' : '' ?>>Filial</option>
                            <option value="parceira" <?= ($empresa['matriz_filial'] ?? '') === 'parceira' ? 'selected' : '' ?>>Parceira</option>
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Razão Social</label>
                    <input type="text" id="emp_razao_social" name="razao_social" value="<?= htmlspecialchars($empresa['razao_social'] ?? '') ?>" required class="w-full px-4 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-corpBlue-500 outline-none">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Logo (JPG ou PNG, até 5 MB)</label>
                    <input type="file" name="logo" accept="image/jpeg,image/png" class="w-full text-sm text-gray-600">
                </div>
                <button type="submit" class="bg-corpBlue-600 text-white py-2 px-4 rounded hover:bg-corpBlue-700 text-sm font-medium">Salvar Empresa</button>
            </form>
        </div>
    </div>

    <!-- Fornecedores -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="font-bold text-gray-800"><i class="fas fa-truck mr-2 text-green-500"></i> Cadastrar Fornecedor</h3>
        </div>
        <div class="p-6">
            <form id="form-novo-fornecedor" action="<?= BASE_URL ?>/admin/salvarFornecedor" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?? '' ?>">
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">CNPJ <span class="text-xs font-normal text-green-600">(preenche automático)</span></label>
                        <input type="text" id="forn_cnpj" name="cnpj" placeholder="00.000.000/0001-00" class="w-full px-4 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500 outline-none">
                        <p id="forn_cnpj_status" class="hidden"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Telefone</label>
                        <input type="text" id="forn_telefone" name="telefone" class="w-full px-4 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500 outline-none">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Fornecedor</label>
                        <input type="text" id="forn_nome" name="nome" required class="w-full px-4 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500 outline-none">
                    </div>
                </div>
                <button type="submit" class="bg-green-600 text-white py-2 px-4 rounded hover:bg-green-700 text-sm font-medium">Adicionar Fornecedor</button>
            </form>
        </div>
    </div>
</div>

<!-- Gestão Dinâmica de Papel Timbrado (A4) -->
<?php
    $lhMeta = $letterhead ?? ['is_custom' => false, 'relative' => 'public/images/papel-timbrado.jpeg'];
    $lhUrl  = $letterhead_url ?? (BASE_URL . '/public/images/papel-timbrado.jpeg');
?>
<div class="bg-white rounded-lg shadow-sm overflow-hidden mb-6 border border-gray-100" id="secao-papel-timbrado">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-bold text-gray-800"><i class="fas fa-file-image mr-2 text-corpBlue-600"></i> Papel Timbrado (Documentos Impressos e PDFs A4)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Ao enviar uma nova imagem (PNG, JPG ou JPEG em proporção A4), todos os documentos impressos e PDFs do sistema assumem automaticamente o novo timbrado.</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold <?= !empty($lhMeta['is_custom']) ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-corpBlue-800' ?>">
            <?= !empty($lhMeta['is_custom']) ? 'Papel Timbrado Personalizado Ativo' : 'Padrão Oficial DevSolutio' ?>
        </span>
    </div>
    <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-4 flex flex-col items-center">
            <div class="w-full max-w-[230px] aspect-[210/297] rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 overflow-hidden shadow-inner flex items-center justify-center">
                <img id="letterhead-preview-img" src="<?= \app\Helpers\Security::esc($lhUrl) ?>" alt="Preview do Papel Timbrado A4" class="w-full h-full object-contain">
            </div>
            <p id="letterhead-preview-caption" class="text-xs text-gray-500 mt-2 text-center">
                Arquivo ativo: <code class="text-[11px] bg-gray-100 px-1.5 py-0.5 rounded"><?= \app\Helpers\Security::esc(basename((string)($lhMeta['relative'] ?? 'papel-timbrado.jpeg'))) ?></code>
            </p>
        </div>
        <div class="lg:col-span-8 space-y-4">
            <div class="p-4 rounded-lg bg-blue-50 border border-blue-100 text-xs text-blue-900 space-y-1">
                <p class="font-bold"><i class="fas fa-info-circle mr-1"></i> Recomendações para máxima nitidez em impressão A4:</p>
                <p>• Formatos aceitos: <strong>PNG, JPG ou JPEG</strong> (até 10 MB).</p>
                <p>• Proporção recomendada: <strong>A4 Retrato</strong> (ex.: 1240×1754 px a 150 DPI ou 2480×3508 px a 300 DPI).</p>
                <p>• Aplicado automaticamente em: Orçamentos, Laudos Técnicos, Contratos, Ordens de Serviço, Marketing Digital, Engenharia de Software, Vendas, Serviços Avulsos, Chamados e Informações/Senhas.</p>
            </div>

            <form action="<?= BASE_URL ?>/admin/salvarPapelTimbrado" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= \app\Helpers\Security::esc($csrf_token ?? '') ?>">
                <div>
                    <label for="papel_timbrado_file" class="block text-sm font-semibold text-gray-700 mb-1">Selecionar Nova Imagem de Papel Timbrado (A4)</label>
                    <input type="file" id="papel_timbrado_file" name="papel_timbrado" accept="image/png,image/jpeg,.png,.jpg,.jpeg" required
                           class="w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-corpBlue-50 file:text-corpBlue-700 hover:file:bg-corpBlue-100 border border-gray-300 rounded-lg p-1.5">
                    <p id="letterhead-dim-info" class="text-xs text-gray-500 mt-1 hidden"></p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="bg-corpBlue-600 hover:bg-corpBlue-700 text-white px-5 py-2.5 rounded-lg text-sm font-bold shadow">
                        <i class="fas fa-upload mr-1"></i> Salvar e Aplicar Novo Papel Timbrado
                    </button>
                </div>
            </form>

            <?php if (!empty($lhMeta['is_custom'])): ?>
            <form action="<?= BASE_URL ?>/admin/restaurarPapelTimbrado" method="POST" class="pt-3 border-t border-gray-100"
                  data-confirm="O papel timbrado personalizado será removido e o sistema voltará a utilizar o arquivo padrão oficial da DevSolutio."
                  data-confirm-title="Restaurar papel timbrado padrão?" data-confirm-button="Sim, restaurar padrão">
                <input type="hidden" name="csrf_token" value="<?= \app\Helpers\Security::esc($csrf_token ?? '') ?>">
                <button type="submit" data-no-loading class="px-4 py-2 rounded-lg border border-amber-400 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold">
                    <i class="fas fa-undo mr-1"></i> Restaurar Papel Timbrado Padrão da DevSolutio
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
(function() {
    var input = document.getElementById('papel_timbrado_file');
    var img = document.getElementById('letterhead-preview-img');
    var caption = document.getElementById('letterhead-preview-caption');
    var dimInfo = document.getElementById('letterhead-dim-info');
    if (!input || !img) return;
    input.addEventListener('change', function() {
        var file = input.files && input.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function(ev) {
            img.src = ev.target.result;
            if (caption) caption.textContent = 'Pré-visualização (ainda não salvo): ' + file.name;
            var probe = new Image();
            probe.onload = function() {
                if (dimInfo) {
                    var ratio = (probe.width / probe.height).toFixed(2);
                    var okA4 = Math.abs((probe.width / probe.height) - (210 / 297)) <= 0.12;
                    dimInfo.className = 'text-xs mt-1 font-medium ' + (okA4 ? 'text-emerald-700' : 'text-amber-700');
                    dimInfo.textContent = 'Dimensões detectadas: ' + probe.width + '×' + probe.height + ' px (proporção ' + ratio + (okA4 ? ' — ideal para A4' : ' — atenção: proporção ideal A4 retrato é ~0,71') + ').';
                }
            };
            probe.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
})();
</script>

<!-- Tabela de Ativos -->
<div class="bg-white rounded-lg shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <h3 class="font-bold text-gray-800"><i class="fas fa-server mr-2 text-indigo-500"></i> Gestão de Patrimônio e Ativos</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-white">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Equipamento / Categoria</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tag / Nº Série</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Proprietário (Cliente)</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Localização / Setor</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Garantia / Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($ativos)): ?>
                    <tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">Nenhum equipamento cadastrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($ativos as $a): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($a['nome_equipamento']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars(ucfirst($a['categoria'] ?? 'outro')) ?><?= (!empty($a['marca']) || !empty($a['modelo'])) ? ' · ' . htmlspecialchars(trim(($a['marca'] ?? '') . ' ' . ($a['modelo'] ?? ''))) : '' ?></div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 font-mono">
                            <?php if (!empty($a['tag_patrimonio'])): ?><span class="bg-blue-50 text-blue-700 px-1.5 py-0.5 rounded font-semibold"><?= htmlspecialchars($a['tag_patrimonio']) ?></span><br><?php endif; ?>
                            <?= htmlspecialchars($a['numero_serie'] ?: '-') ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?= empty($a['cliente_id']) ? '<span class="text-corpBlue-600 font-medium">Patrimônio Próprio</span>' : htmlspecialchars($a['cliente_nome']) ?></td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?= htmlspecialchars($a['localizacao_setor'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-xs text-gray-600">
                            <?php
                            if (!empty($a['data_compra'])) {
                                $compra = strtotime($a['data_compra']);
                                $vencimento = strtotime("+" . (int)$a['garantia_meses'] . " months", $compra);
                                if (time() > $vencimento) {
                                    echo '<span class="text-red-500 font-semibold">Expirada</span>';
                                } else {
                                    echo '<span class="text-green-600 font-semibold">Até ' . date('m/Y', $vencimento) . '</span>';
                                }
                            } else {
                                echo '<span class="text-gray-400">-</span>';
                            }
                            ?>
                            <div class="text-[11px] uppercase font-semibold text-gray-500"><?= htmlspecialchars($a['status'] ?? 'ativo') ?></div>
                        </td>
                        <td class="px-4 py-3 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="<?= BASE_URL ?>/admin/editarAtivo/<?= (int)$a['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Editar</a>
                            <form action="<?= BASE_URL ?>/admin/excluirAtivo/<?= (int)$a['id'] ?>" method="POST" class="inline" onsubmit="return confirm('Excluir este equipamento do patrimônio?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                                <button type="submit" class="text-red-600 hover:underline font-semibold">Excluir</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.DevSolutioCnpj) return;

    window.DevSolutioCnpj.attach('#emp_cnpj', {
        baseUrl: '<?= BASE_URL ?>',
        root: document.getElementById('form-minha-empresa'),
        statusEl: '#emp_cnpj_status',
        cnpjOnly: true,
        overwrite: true,
        fields: {
            razao_social: '#emp_razao_social',
            matriz_filial: '#emp_matriz_filial'
        }
    });

    window.DevSolutioCnpj.attach('#forn_cnpj', {
        baseUrl: '<?= BASE_URL ?>',
        root: document.getElementById('form-novo-fornecedor'),
        statusEl: '#forn_cnpj_status',
        cnpjOnly: true,
        overwrite: true,
        fields: {
            razao_social: '#forn_nome',
            telefone: '#forn_telefone'
        }
    });
});
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>