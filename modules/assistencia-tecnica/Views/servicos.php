<?php
use app\Helpers\Security;
use app\Helpers\UI;

$isEditing = !empty($editing);
$fId    = $isEditing ? (int)$editing['id'] : 0;
$fNome  = $isEditing ? (string)$editing['nome'] : '';
$fCat   = $isEditing ? (string)$editing['categoria'] : 'Manutenção Geral';
$fDesc  = $isEditing ? (string)($editing['descricao_tecnica'] ?? '') : '';
$fValor = $isEditing ? number_format((float)$editing['valor_padrao'], 2, ',', '.') : '';
$fCusto = $isEditing ? number_format((float)$editing['custo_operacional'], 2, ',', '.') : '0,00';
$fIss   = $isEditing ? number_format((float)$editing['aliquota_iss'], 2, ',', '.') : number_format((float)$issPadrao, 2, ',', '.');
$fFed   = $isEditing ? number_format((float)$editing['aliquota_federal'], 2, ',', '.') : number_format((float)$federalPadrao, 2, ',', '.');
$fLc    = $isEditing ? (string)$editing['codigo_servico_lc116'] : '14.01';
$fAtivo = $isEditing ? (int)$editing['ativo'] : 1;
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-tools text-corpBlue-600 mr-2"></i>Tabela de Mão de Obra Especializada — Nova Lima / MG
            </h2>
            <p class="text-sm text-gray-500">
                Preços de referência praticados por especialistas técnicos (editáveis), análise automática de mercado e incidência tributária de <strong>Nova Lima - MG</strong> (ISSQN + Federais).
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/nova" class="inline-flex items-center bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-medium">
                <i class="fas fa-plus mr-2"></i> Abrir Nova OS
            </a>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="inline-flex items-center bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50 text-sm font-medium">
                <i class="fas fa-arrow-left mr-2"></i> Voltar às OS
            </a>
        </div>
    </div>

    <!-- Formulário de Cadastro / Edição + Analisador Inteligente de Preço de Mercado -->
    <div class="bg-white rounded-xl shadow-sm border-2 <?= $isEditing ? 'border-amber-300' : 'border-corpBlue-100' ?> p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-3">
            <div>
                <h3 class="text-base font-bold text-gray-800">
                    <?= $isEditing ? '<i class="fas fa-edit text-amber-600 mr-2"></i>Editando Serviço de Mão de Obra #' . $fId : '<i class="fas fa-plus-circle text-corpBlue-600 mr-2"></i>Cadastrar Novo Serviço de Mão de Obra' ?>
                </h3>
                <p class="text-xs text-gray-500">
                    Digite o nome/descrição do serviço e clique em <strong>Analisar e Sugerir Preço</strong> para receber a faixa de mercado praticada por especialistas em Nova Lima / Grande BH - MG e o cálculo tributário.
                </p>
            </div>
            <?php if ($isEditing): ?>
                <a href="<?= BASE_URL ?>/m/assistencia-tecnica/servicos" class="text-xs font-semibold text-gray-600 hover:text-gray-900 underline">
                    Cancelar Edição
                </a>
            <?php endif; ?>
        </div>

        <form action="<?= BASE_URL ?>/m/assistencia-tecnica/salvarServico" method="POST" id="form-servico-mao-obra" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
            <input type="hidden" name="id" value="<?= $fId ?>">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nome / Descrição da Mão de Obra *</label>
                    <input type="text" id="srv-nome" name="nome" required maxlength="180" value="<?= Security::esc($fNome) ?>"
                           placeholder="Ex: Reparo em Placa-Mãe de MacBook / Formatação Windows 11 + Backup"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Categoria</label>
                    <select id="srv-categoria" name="categoria" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= Security::esc($cat) ?>" <?= $fCat === $cat ? 'selected' : '' ?>><?= Security::esc($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Item LC 116/2003 (Nova Lima - MG)</label>
                    <select id="srv-lc116" name="codigo_servico_lc116" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                        <?php foreach ($codigosLc116 as $cod => $descCod): ?>
                            <option value="<?= Security::esc($cod) ?>" <?= $fLc === $cod ? 'selected' : '' ?>><?= Security::esc($descCod) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-12">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Escopo Técnico / Detalhes do Procedimento</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="srv-descricao" name="descricao_tecnica" value="<?= Security::esc($fDesc) ?>"
                               placeholder="Descreva os procedimentos inclusos para ajudar o motor de análise de mercado..."
                               class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-lg">
                        <button type="button" id="btn-sugerir-preco" class="inline-flex items-center justify-center bg-indigo-600 text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-indigo-700 shadow-sm shrink-0">
                            <i class="fas fa-magic mr-2"></i> Analisar e Sugerir Preço de Mercado
                        </button>
                    </div>
                </div>
            </div>

            <!-- Painel de Sugestão Inteligente de Mercado -->
            <div id="box-sugestao-mercado" class="hidden p-4 rounded-xl bg-indigo-50 border border-indigo-200 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase text-indigo-800">
                            <i class="fas fa-chart-line mr-1"></i> Análise de Preço de Mercado — Especialistas em Nova Lima / BH - MG
                        </p>
                        <p id="sug-justificativa" class="text-xs text-indigo-900 mt-0.5"></p>
                    </div>
                    <button type="button" id="btn-aplicar-sugestao" class="bg-indigo-700 text-white px-3.5 py-2 rounded-lg text-xs font-bold hover:bg-indigo-800 shrink-0">
                        <i class="fas fa-check mr-1"></i> Aplicar Preço Sugerido
                    </button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-<?= $isAdmin ? '5' : '4' ?> gap-2.5 text-xs">
                    <div class="p-2.5 bg-white rounded-lg border border-indigo-100">
                        <span class="block text-gray-500">Faixa Mínima</span>
                        <strong id="sug-min" class="text-sm text-gray-800">R$ 0,00</strong>
                    </div>
                    <div class="p-2.5 bg-white rounded-lg border-2 border-indigo-400">
                        <span class="block text-indigo-700 font-semibold">Preço Sugerido</span>
                        <strong id="sug-preco" class="text-base text-indigo-900">R$ 0,00</strong>
                    </div>
                    <div class="p-2.5 bg-white rounded-lg border border-indigo-100">
                        <span class="block text-gray-500">Faixa Máxima</span>
                        <strong id="sug-max" class="text-sm text-gray-800">R$ 0,00</strong>
                    </div>
                    <div class="p-2.5 bg-amber-50 rounded-lg border border-amber-200">
                        <span class="block text-amber-800 font-semibold">Imposto (Nova Lima/MG)</span>
                        <strong id="sug-imposto" class="text-sm text-amber-900">R$ 0,00</strong>
                        <span id="sug-imposto-det" class="block text-[10px] text-amber-700"></span>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="p-2.5 bg-emerald-50 rounded-lg border border-emerald-300">
                        <span class="block text-emerald-800 font-semibold">Lucro Líquido (Admin)</span>
                        <strong id="sug-lucro" class="text-sm text-emerald-900">R$ 0,00</strong>
                        <span id="sug-margem" class="block text-[10px] text-emerald-700"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Valores e Tributos Nova Lima - MG -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-<?= $isAdmin ? '5' : '4' ?> gap-4 pt-2 border-t">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Preço da Mão de Obra (R$) *</label>
                    <input type="text" id="srv-valor" name="valor_padrao" required value="<?= Security::esc($fValor) ?>" placeholder="180,00"
                           class="w-full px-3 py-2 text-sm font-bold text-corpBlue-900 border border-corpBlue-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">ISSQN Nova Lima - MG (%)</label>
                    <input type="text" id="srv-iss" name="aliquota_iss" value="<?= Security::esc($fIss) ?>"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tributos Federais (%)</label>
                    <input type="text" id="srv-fed" name="aliquota_federal" value="<?= Security::esc($fFed) ?>"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                </div>
                <?php if ($isAdmin): ?>
                <div>
                    <label class="block text-xs font-semibold text-emerald-800 mb-1">Custo Operacional (R$ — Admin)</label>
                    <input type="text" id="srv-custo" name="custo_operacional" value="<?= Security::esc($fCusto) ?>" placeholder="30,00"
                           class="w-full px-3 py-2 text-sm font-semibold border border-emerald-300 rounded-lg bg-emerald-50/40">
                </div>
                <?php endif; ?>
                <div class="flex flex-col justify-end">
                    <?php if ($isEditing): ?>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 mb-2">
                        <input type="checkbox" name="ativo" value="1" <?= $fAtivo ? 'checked' : '' ?> class="rounded text-corpBlue-600">
                        Serviço ativo para seleção em OS
                    </label>
                    <?php endif; ?>
                    <button type="submit" class="w-full bg-corpBlue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-corpBlue-700 shadow-sm">
                        <i class="fas fa-save mr-1"></i> <?= $isEditing ? 'Salvar Alterações' : 'Cadastrar Serviço' ?>
                    </button>
                </div>
            </div>

            <!-- Simulador em Tempo Real do Serviço -->
            <div class="grid grid-cols-1 sm:grid-cols-<?= $isAdmin ? '3' : '2' ?> gap-3 pt-2 text-xs">
                <div class="p-3 rounded-lg bg-blue-50 border border-blue-100">
                    <span class="block text-blue-700 font-semibold uppercase">Preço para o Cliente</span>
                    <strong id="sim-preco" class="text-base text-blue-900">R$ 0,00</strong>
                </div>
                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200">
                    <span class="block text-amber-800 font-semibold uppercase">Incidência de Impostos (Nova Lima - MG)</span>
                    <strong id="sim-imposto" class="text-base text-amber-900">R$ 0,00</strong>
                    <span id="sim-imposto-pct" class="ml-1 text-amber-700"></span>
                </div>
                <?php if ($isAdmin): ?>
                <div class="p-3 rounded-lg bg-emerald-50 border-2 border-emerald-300">
                    <span class="block text-emerald-800 font-semibold uppercase"><i class="fas fa-lock mr-1"></i>Lucro Líquido Final (Exclusivo Admin)</span>
                    <strong id="sim-lucro" class="text-base text-emerald-900">R$ 0,00</strong>
                    <span id="sim-margem" class="ml-1 text-emerald-700 font-semibold"></span>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista Editável dos Serviços de Mão de Obra Especializada -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800">Serviços Cadastrados (<?= count($servicos) ?>)</h3>
                <p class="text-xs text-gray-500">Todos os preços são editáveis e ficam disponíveis para seleção rápida na abertura e manutenção das OS.</p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/m/assistencia-tecnica/servicos" class="flex gap-2">
                <input type="text" name="q" value="<?= Security::esc($busca) ?>" placeholder="Buscar serviço ou categoria..."
                       class="px-3 py-1.5 text-xs border border-gray-300 rounded-lg w-56">
                <button type="submit" class="px-3 py-1.5 bg-gray-800 text-white rounded-lg text-xs font-semibold hover:bg-gray-900">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Serviço Especializado</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Categoria / LC 116</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Preço Cliente</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Imposto Nova Lima/MG</th>
                        <?php if ($isAdmin): ?>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-emerald-700 uppercase">Custo Op.</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-emerald-700 uppercase">Lucro Líquido (Admin)</th>
                        <?php endif; ?>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php if (empty($servicos)): ?>
                        <tr>
                            <td colspan="<?= $isAdmin ? 8 : 6 ?>" class="px-4 py-8 text-center text-gray-400">Nenhum serviço encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($servicos as $s):
                            $preco   = (float)$s['valor_padrao'];
                            $iss     = (float)$s['aliquota_iss'];
                            $fed     = (float)$s['aliquota_federal'];
                            $aliqTot = round($iss + $fed, 2);
                            $valImp  = round($preco * ($aliqTot / 100), 2);
                            $custo   = (float)$s['custo_operacional'];
                            $lucro   = round($preco - $valImp - $custo, 2);
                            $margem  = $preco > 0 ? round(($lucro / $preco) * 100, 1) : 0.0;
                        ?>
                        <tr class="hover:bg-gray-50 <?= empty($s['ativo']) ? 'opacity-60' : '' ?>">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900"><?= Security::esc($s['nome']) ?></div>
                                <?php if (!empty($s['descricao_tecnica'])): ?>
                                    <div class="text-xs text-gray-500 mt-0.5"><?= Security::esc($s['descricao_tecnica']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-800 font-semibold"><?= Security::esc($s['categoria']) ?></span>
                                <div class="text-gray-500 mt-1">LC 116: <?= Security::esc($s['codigo_servico_lc116']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 whitespace-nowrap">
                                <?= UI::money($preco) ?>
                            </td>
                            <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                                <div class="font-semibold text-amber-800"><?= UI::money($valImp) ?> (<?= number_format($aliqTot, 2, ',', '.') ?>%)</div>
                                <div class="text-[11px] text-gray-500">ISS <?= number_format($iss, 2, ',', '.') ?>% + Fed <?= number_format($fed, 2, ',', '.') ?>%</div>
                            </td>
                            <?php if ($isAdmin): ?>
                                <td class="px-4 py-3 text-right text-xs text-gray-600 whitespace-nowrap">
                                    <?= UI::money($custo) ?>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="font-bold <?= $lucro >= 0 ? 'text-emerald-700' : 'text-red-700' ?>"><?= UI::money($lucro) ?></div>
                                    <div class="text-[11px] text-emerald-600 font-semibold"><?= number_format($margem, 1, ',', '.') ?>% margem</div>
                                </td>
                            <?php endif; ?>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= !empty($s['ativo']) ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' ?>">
                                    <?= !empty($s['ativo']) ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="<?= BASE_URL ?>/m/assistencia-tecnica/servicos?editar=<?= (int)$s['id'] ?>" class="px-2.5 py-1 rounded bg-amber-50 text-amber-800 hover:bg-amber-100 text-xs font-semibold">
                                    <i class="fas fa-edit mr-1"></i> Editar
                                </a>
                                <?php if ($isAdmin): ?>
                                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/toggleServico/<?= (int)$s['id'] ?>" method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                                    <button type="submit" class="px-2 py-1 rounded bg-gray-100 text-gray-700 hover:bg-gray-200 text-xs font-semibold" title="Ativar/Inativar">
                                        <i class="fas <?= !empty($s['ativo']) ? 'fa-toggle-on text-green-600' : 'fa-toggle-off text-gray-400' ?>"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
    const fNome = document.getElementById('srv-nome');
    const fDesc = document.getElementById('srv-descricao');
    const fCat = document.getElementById('srv-categoria');
    const fLc = document.getElementById('srv-lc116');
    const fVal = document.getElementById('srv-valor');
    const fIss = document.getElementById('srv-iss');
    const fFed = document.getElementById('srv-fed');
    const fCusto = document.getElementById('srv-custo');
    const btnSug = document.getElementById('btn-sugerir-preco');
    const boxSug = document.getElementById('box-sugestao-mercado');
    const btnApply = document.getElementById('btn-aplicar-sugestao');

    let ultimaSugestao = null;

    function parseNum(v) {
        if (!v) return 0;
        let s = String(v).trim();
        if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
        const n = parseFloat(s.replace(/[^0-9.-]/g, ''));
        return Number.isFinite(n) && n >= 0 ? n : 0;
    }

    function fmtMoney(v) {
        return 'R$ ' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtInput(v) {
        return Number(v || 0).toFixed(2).replace('.', ',');
    }

    function updateLiveSim() {
        const preco = parseNum(fVal?.value);
        const iss = parseNum(fIss?.value);
        const fed = parseNum(fFed?.value);
        const aliq = iss + fed;
        const valImp = preco * (aliq / 100);

        document.getElementById('sim-preco').textContent = fmtMoney(preco);
        document.getElementById('sim-imposto').textContent = fmtMoney(valImp);
        document.getElementById('sim-imposto-pct').textContent = '(' + aliq.toFixed(2).replace('.', ',') + '% — ISS ' + iss.toFixed(2).replace('.', ',') + '% + Fed ' + fed.toFixed(2).replace('.', ',') + '%)';

        <?php if ($isAdmin): ?>
        const custo = parseNum(fCusto?.value);
        const lucro = preco - valImp - custo;
        const margem = preco > 0 ? (lucro / preco) * 100 : 0;
        const elLucro = document.getElementById('sim-lucro');
        const elMargem = document.getElementById('sim-margem');
        if (elLucro) elLucro.textContent = fmtMoney(lucro);
        if (elMargem) elMargem.textContent = '(' + margem.toFixed(1).replace('.', ',') + '% margem)';
        <?php endif; ?>
    }

    ['input', 'change'].forEach((ev) => {
        [fVal, fIss, fFed, fCusto].forEach((el) => el?.addEventListener(ev, updateLiveSim));
    });
    updateLiveSim();

    btnSug?.addEventListener('click', async () => {
        const nome = (fNome?.value || '').trim();
        if (!nome) {
            alert('Digite o nome do serviço antes de solicitar a análise de preço de mercado.');
            fNome?.focus();
            return;
        }
        btnSug.disabled = true;
        const origHtml = btnSug.innerHTML;
        btnSug.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Analisando mercado...';

        try {
            const params = new URLSearchParams();
            params.set('nome', nome);
            params.set('descricao', fDesc?.value || '');
            params.set('categoria', fCat?.value || '');
            params.set('aliquota_iss', fIss?.value || '2,00');
            params.set('aliquota_federal', fFed?.value || '4,00');
            <?php if ($isAdmin): ?>
            if (fCusto && fCusto.value.trim() !== '' && parseNum(fCusto.value) > 0) {
                params.set('custo_operacional', fCusto.value);
            }
            <?php endif; ?>

            const resp = await fetch('<?= BASE_URL ?>/m/assistencia-tecnica/sugerirPrecoServico?' + params.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!resp.ok) {
                throw new Error('HTTP ' + resp.status);
            }
            const data = await resp.json();
            if (!data.ok || !data.sugestao) {
                throw new Error('Falha ao obter sugestão.');
            }
            const s = data.sugestao;
            ultimaSugestao = s;

            document.getElementById('sug-justificativa').textContent = s.justificativa || '';
            document.getElementById('sug-min').textContent = fmtMoney(s.preco_minimo);
            document.getElementById('sug-preco').textContent = fmtMoney(s.preco_sugerido);
            document.getElementById('sug-max').textContent = fmtMoney(s.preco_maximo);
            document.getElementById('sug-imposto').textContent = fmtMoney(s.valor_imposto_total);
            document.getElementById('sug-imposto-det').textContent = 'ISS ' + Number(s.aliquota_iss).toFixed(2).replace('.', ',') + '% + Fed ' + Number(s.aliquota_federal).toFixed(2).replace('.', ',') + '% (' + Number(s.aliquota_total).toFixed(2).replace('.', ',') + '%)';

            <?php if ($isAdmin): ?>
            if (s.lucro_liquido !== undefined) {
                document.getElementById('sug-lucro').textContent = fmtMoney(s.lucro_liquido);
                document.getElementById('sug-margem').textContent = 'Margem: ' + Number(s.margem_lucro_pct).toFixed(1).replace('.', ',') + '% (Custo est.: ' + fmtMoney(s.custo_sugerido) + ')';
            }
            <?php endif; ?>

            boxSug.classList.remove('hidden');
        } catch (err) {
            alert('Não foi possível consultar a sugestão de preço de mercado.');
        } finally {
            btnSug.disabled = false;
            btnSug.innerHTML = origHtml;
        }
    });

    btnApply?.addEventListener('click', () => {
        if (!ultimaSugestao) return;
        if (fVal) fVal.value = fmtInput(ultimaSugestao.preco_sugerido);
        if (fCat && ultimaSugestao.categoria_sugerida) fCat.value = ultimaSugestao.categoria_sugerida;
        if (fLc && ultimaSugestao.codigo_lc116) fLc.value = ultimaSugestao.codigo_lc116;
        <?php if ($isAdmin): ?>
        if (fCusto && ultimaSugestao.custo_sugerido !== undefined) {
            fCusto.value = fmtInput(ultimaSugestao.custo_sugerido);
        }
        <?php endif; ?>
        updateLiveSim();
    });
})();
</script>
