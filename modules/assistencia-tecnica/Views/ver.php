<?php
use app\Helpers\Security;
use app\Helpers\UI;
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h2 class="text-2xl font-bold text-gray-800 font-mono"><?= Security::esc($os['codigo_os']) ?></h2>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                    <?= Security::esc($statusLabels[$os['status']] ?? $os['status']) ?>
                </span>
                <?php if (!empty($os['pago'])): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">PAGO</span>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 mt-1">
                <?= $os['tipo_equipamento'] === 'desktop' ? 'Desktop' : 'Notebook' ?>
                <strong><?= Security::esc($os['marca'] . ' ' . $os['modelo']) ?></strong>
                &middot; Cliente: <strong><?= Security::esc($os['cliente_nome']) ?></strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/relatorio/<?= (int)$os['id'] ?>" target="_blank" class="bg-corpBlue-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-corpBlue-700 shadow-sm">
                <i class="fas fa-print mr-1"></i> Imprimir (A4)
            </a>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/relatorioPdf/<?= (int)$os['id'] ?>" class="bg-red-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-red-700 shadow-sm">
                <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
            </a>
            <?php if ($isStaff): ?>
                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/enviarRelatorio/<?= (int)$os['id'] ?>" method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <button type="submit" class="bg-emerald-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-emerald-700">
                        <i class="fas fa-paper-plane mr-1"></i> Enviar Relatório ao Cliente
                    </button>
                </form>
                <a href="<?= BASE_URL ?>/m/pagamentos/nova?origem_tipo=os&origem_id=<?= (int)$os['id'] ?>&cliente_id=<?= (int)$os['cliente_id'] ?>&valor=<?= urlencode((string)$os['valor_total']) ?>"
                   class="bg-amber-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-amber-700">
                    <i class="fas fa-credit-card mr-1"></i> Cobrar (Mercado Pago)
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="bg-white border border-gray-300 text-gray-700 px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-gray-50">
                Voltar
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Principal -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Dados de Entrada + Descrição do Serviço + Checklist -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                <h3 class="font-bold text-gray-800 border-b pb-2">Dados do Equipamento e Serviço</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-500">Equipamento:</span> <strong><?= $os['tipo_equipamento'] === 'desktop' ? 'Computador (Desktop)' : 'Notebook' ?> — <?= Security::esc($os['marca'] . ' ' . $os['modelo']) ?></strong></div>
                    <div><span class="text-gray-500">Nº de Série:</span> <strong><?= Security::esc($os['numero_serie'] ?: '-') ?></strong></div>
                    <div class="sm:col-span-2"><span class="text-gray-500">Acessórios Deixados:</span> <strong><?= Security::esc($os['acessorios_deixados'] ?: 'Nenhum') ?></strong></div>
                    <?php if (!empty($os['descricao_servico'])): ?>
                    <div class="sm:col-span-2">
                        <p class="text-gray-500 font-semibold mb-1">Descrição do Serviço:</p>
                        <div class="p-3 bg-blue-50/70 rounded-lg border border-blue-100 whitespace-pre-wrap text-gray-800"><?= Security::esc($os['descricao_servico']) ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="sm:col-span-2">
                        <p class="text-gray-500 font-semibold mb-1">Defeito Apresentado pelo Cliente:</p>
                        <div class="p-3 bg-gray-50 rounded-lg border whitespace-pre-wrap"><?= Security::esc($os['defeito_relatado']) ?></div>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-2">Checklist de Entrada</p>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($checklistItems as $k => $lbl):
                            $ok = !empty($checklist[$k]);
                        ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $ok ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-gray-100 text-gray-500' ?>">
                                <i class="fas <?= $ok ? 'fa-check text-green-600' : 'fa-minus text-gray-400' ?> mr-1"></i>
                                <?= Security::esc($lbl) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php
            $laborItems = array_values(array_filter($itens, static fn(array $it): bool => ($it['tipo'] ?? '') === 'mao_obra'));
            $partItems  = array_values(array_filter($itens, static fn(array $it): bool => ($it['tipo'] ?? '') !== 'mao_obra'));
            $resFin = $resumoFinanceiro ?? [];
            $verCatalogForJs = [];
            if ($isStaff) {
                foreach (($laborCatalog ?? []) as $catItem) {
                    $row = [
                        'id'               => (int)$catItem['id'],
                        'nome'             => (string)$catItem['nome'],
                        'categoria'        => (string)$catItem['categoria'],
                        'valor_padrao'     => (float)$catItem['valor_padrao'],
                        'aliquota_iss'     => (float)$catItem['aliquota_iss'],
                        'aliquota_federal' => (float)$catItem['aliquota_federal'],
                        'codigo_lc116'     => (string)$catItem['codigo_servico_lc116'],
                    ];
                    if (!empty($isAdmin)) {
                        $row['custo_operacional'] = (float)$catItem['custo_operacional'];
                    }
                    $verCatalogForJs[] = $row;
                }
            }
            ?>

            <!-- Orçamento (Mão de Obra Separada, Peças / Hardware e Tributos Nova Lima - MG) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-2">
                    <h3 class="font-bold text-gray-800">Orçamento — Mão de Obra (Itens Separados) e Peças / Hardware</h3>
                    <div class="flex items-center gap-2">
                        <?php if ($isStaff): ?>
                            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/servicos" class="text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold hover:bg-emerald-100">
                                <i class="fas fa-tags mr-1"></i> Tabela de Serviços
                            </a>
                        <?php endif; ?>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-800 font-semibold">
                            Orçamento: <?= Security::esc(ucfirst(str_replace('_', ' ', (string)$os['orcamento_status']))) ?>
                        </span>
                    </div>
                </div>

                <!-- Tabela 1: Mão de Obra (Cada Serviço Separado) -->
                <div>
                    <h4 class="text-xs font-bold uppercase text-blue-800 mb-2">
                        <i class="fas fa-tools mr-1"></i> Mão de Obra Especializada (Serviços Discriminados)
                    </h4>
                    <div class="overflow-x-auto border border-blue-100 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-blue-50/70">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-blue-900">Descrição do Serviço</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-blue-900">Qtd</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-blue-900">Unitário</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-amber-800">Tributo (Nova Lima/MG)</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-blue-900">Subtotal</th>
                                    <?php if ($isStaff): ?><th class="px-3 py-2 text-right text-xs font-semibold text-blue-900">Ações</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <?php if (empty($laborItems)): ?>
                                    <tr><td colspan="<?= $isStaff ? 6 : 5 ?>" class="px-3 py-4 text-center text-gray-400 text-xs">Nenhum serviço de mão de obra discriminado ainda.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($laborItems as $it):
                                        $aliqIss = isset($it['aliquota_iss']) ? (float)$it['aliquota_iss'] : 2.00;
                                        $aliqFed = isset($it['aliquota_federal']) ? (float)$it['aliquota_federal'] : 4.00;
                                        $aliqTot = round($aliqIss + $aliqFed, 2);
                                        $valImp  = isset($it['valor_imposto']) && (float)$it['valor_imposto'] > 0
                                            ? (float)$it['valor_imposto']
                                            : round((float)$it['subtotal'] * ($aliqTot / 100), 2);
                                    ?>
                                    <tr>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium text-gray-900"><?= Security::esc($it['descricao']) ?></div>
                                            <div class="text-[11px] text-gray-500">
                                                LC 116/2003: <?= Security::esc((string)($it['codigo_servico_lc116'] ?? '14.01')) ?>
                                                · ISS Nova Lima <?= number_format($aliqIss, 2, ',', '.') ?>% + Fed <?= number_format($aliqFed, 2, ',', '.') ?>%
                                                <?php if (!empty($isAdmin)): ?>
                                                    · <span class="text-emerald-700 font-semibold">Custo Op.: <?= UI::money((float)($it['custo_unitario'] ?? 0) * (int)$it['quantidade']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-center"><?= (int)$it['quantidade'] ?></td>
                                        <td class="px-3 py-2.5 text-right text-gray-700 whitespace-nowrap"><?= UI::money($it['valor_unitario']) ?></td>
                                        <td class="px-3 py-2.5 text-right text-xs text-amber-800 whitespace-nowrap">
                                            <?= UI::money($valImp) ?> <span class="text-[10px]">(<?= number_format($aliqTot, 2, ',', '.') ?>%)</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-bold text-gray-900 whitespace-nowrap"><?= UI::money($it['subtotal']) ?></td>
                                        <?php if ($isStaff): ?>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
                                            <button type="button" onclick="document.getElementById('edit-item-<?= (int)$it['id'] ?>').classList.toggle('hidden')" class="text-amber-600 hover:text-amber-800 text-xs px-1" title="Editar valor/descrição">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="<?= BASE_URL ?>/m/assistencia-tecnica/removerItem/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                                                <button type="submit" class="text-red-500 hover:text-red-700 text-xs px-1" title="Remover"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php if ($isStaff): ?>
                                    <tr id="edit-item-<?= (int)$it['id'] ?>" class="hidden bg-amber-50/60">
                                        <td colspan="6" class="px-3 py-2.5">
                                            <form action="<?= BASE_URL ?>/m/assistencia-tecnica/editarItem/<?= (int)$it['id'] ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end text-xs">
                                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                                                <div class="sm:col-span-4">
                                                    <label class="block text-[10px] font-semibold text-gray-600">Descrição</label>
                                                    <input type="text" name="descricao" required value="<?= Security::esc($it['descricao']) ?>" class="w-full px-2 py-1 border rounded bg-white">
                                                </div>
                                                <div class="sm:col-span-1">
                                                    <label class="block text-[10px] font-semibold text-gray-600">Qtd</label>
                                                    <input type="number" name="quantidade" min="1" value="<?= (int)$it['quantidade'] ?>" class="w-full px-2 py-1 border rounded bg-white">
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label class="block text-[10px] font-semibold text-gray-600">Valor Unit. (R$)</label>
                                                    <input type="text" name="valor_unitario" required value="<?= number_format((float)$it['valor_unitario'], 2, ',', '.') ?>" class="w-full px-2 py-1 border rounded bg-white font-semibold">
                                                </div>
                                                <div class="sm:col-span-1">
                                                    <label class="block text-[10px] font-semibold text-amber-800">ISS %</label>
                                                    <input type="text" name="aliquota_iss" value="<?= number_format($aliqIss, 2, ',', '.') ?>" class="w-full px-2 py-1 border rounded bg-white">
                                                </div>
                                                <div class="sm:col-span-1">
                                                    <label class="block text-[10px] font-semibold text-amber-800">Fed %</label>
                                                    <input type="text" name="aliquota_federal" value="<?= number_format($aliqFed, 2, ',', '.') ?>" class="w-full px-2 py-1 border rounded bg-white">
                                                </div>
                                                <?php if (!empty($isAdmin)): ?>
                                                <div class="sm:col-span-2">
                                                    <label class="block text-[10px] font-semibold text-emerald-800">Custo Op. (Admin)</label>
                                                    <input type="text" name="custo_unitario" value="<?= number_format((float)($it['custo_unitario'] ?? 0), 2, ',', '.') ?>" class="w-full px-2 py-1 border border-emerald-300 rounded bg-white">
                                                </div>
                                                <?php endif; ?>
                                                <div class="sm:col-span-<?= !empty($isAdmin) ? '1' : '3' ?> text-right">
                                                    <button type="submit" class="bg-amber-600 text-white px-3 py-1 rounded font-semibold hover:bg-amber-700">Salvar</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tabela 2: Peças / Hardware Utilizados -->
                <?php if (!empty($partItems) || !empty($os['usou_pecas'])): ?>
                <div>
                    <h4 class="text-xs font-bold uppercase text-purple-800 mb-2">
                        <i class="fas fa-microchip mr-1"></i> Peças / Hardware Utilizados
                    </h4>
                    <div class="overflow-x-auto border border-purple-100 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-purple-50/70">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-purple-900">Descrição da Peça / Hardware</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-purple-900">Qtd</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-purple-900">Unitário</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-purple-900">Subtotal</th>
                                    <?php if ($isStaff): ?><th class="px-3 py-2 text-right text-xs font-semibold text-purple-900">Ações</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <?php if (empty($partItems)): ?>
                                    <tr><td colspan="<?= $isStaff ? 5 : 4 ?>" class="px-3 py-3 text-center text-gray-400 text-xs">Nenhuma peça com valor adicionada.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($partItems as $it): ?>
                                    <tr>
                                        <td class="px-3 py-2.5 font-medium text-gray-900">
                                            <?= Security::esc($it['descricao']) ?>
                                            <?php if (!empty($it['ncm'])): ?>
                                                <div class="text-[11px] font-mono text-amber-900">
                                                    NCM: <?= Security::esc($it['ncm']) ?><?= !empty($it['cfop']) ? ' · CFOP: ' . Security::esc($it['cfop']) : '' ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($isAdmin) && (float)($it['custo_unitario'] ?? 0) > 0): ?>
                                                <div class="text-[11px] text-emerald-700 font-semibold">Custo Peça (Admin): <?= UI::money((float)$it['custo_unitario'] * (int)$it['quantidade']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 py-2.5 text-center"><?= (int)$it['quantidade'] ?></td>
                                        <td class="px-3 py-2.5 text-right text-gray-700 whitespace-nowrap"><?= UI::money($it['valor_unitario']) ?></td>
                                        <td class="px-3 py-2.5 text-right font-bold text-gray-900 whitespace-nowrap"><?= UI::money($it['subtotal']) ?></td>
                                        <?php if ($isStaff): ?>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                            <form action="<?= BASE_URL ?>/m/assistencia-tecnica/removerItem/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                                                <button type="submit" class="text-red-500 hover:text-red-700 text-xs"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Totais da OS -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t text-sm">
                    <div class="p-3 rounded-lg bg-blue-50 border border-blue-100">
                        <span class="block text-xs text-blue-700 font-semibold uppercase">Total Mão de Obra</span>
                        <strong class="text-lg text-blue-900"><?= UI::money($os['valor_mao_obra']) ?></strong>
                    </div>
                    <div class="p-3 rounded-lg bg-purple-50 border border-purple-100">
                        <span class="block text-xs text-purple-700 font-semibold uppercase">Total Peças / Hardware</span>
                        <strong class="text-lg text-purple-900"><?= UI::money($os['valor_pecas']) ?></strong>
                    </div>
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                        <span class="block text-xs text-emerald-700 font-semibold uppercase">Total da OS</span>
                        <strong class="text-lg text-emerald-900"><?= UI::money($os['valor_total']) ?></strong>
                    </div>
                </div>

                <!-- Transparência Tributária — Município de Nova Lima - MG (Visível para Cliente e Equipe; SEM custo ou lucro) -->
                <?php if (($resFin['total_mao_obra'] ?? 0) > 0): ?>
                <div class="p-4 rounded-xl bg-amber-50/80 border border-amber-200 text-xs space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong class="text-amber-950 uppercase tracking-wide">
                            <i class="fas fa-landmark mr-1"></i> Incidência de Impostos sobre Serviços — <?= Security::esc($resFin['municipio'] ?? 'Nova Lima - MG') ?>
                        </strong>
                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-semibold">LC 116/2003: <?= Security::esc($resFin['codigos_lc116'] ?? '14.01') ?></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
                        <div class="bg-white/80 rounded-lg p-2.5 border border-amber-100">
                            <span class="block text-gray-500">ISSQN Municipal (Nova Lima - MG)</span>
                            <strong class="text-sm text-amber-950"><?= UI::money($resFin['iss_mao_obra'] ?? 0) ?></strong>
                            <span class="text-amber-700">(<?= number_format((float)($resFin['aliquota_iss_efetiva'] ?? 2.00), 2, ',', '.') ?>%)</span>
                        </div>
                        <div class="bg-white/80 rounded-lg p-2.5 border border-amber-100">
                            <span class="block text-gray-500">Tributos Federais sobre Serviços</span>
                            <strong class="text-sm text-amber-950"><?= UI::money($resFin['federal_mao_obra'] ?? 0) ?></strong>
                            <span class="text-amber-700">(<?= number_format((float)($resFin['aliquota_federal_efetiva'] ?? 4.00), 2, ',', '.') ?>%)</span>
                        </div>
                        <div class="bg-white rounded-lg p-2.5 border border-amber-300">
                            <span class="block text-amber-900 font-semibold">Total Imposto sobre Mão de Obra</span>
                            <strong class="text-sm text-amber-950"><?= UI::money($resFin['imposto_mao_obra'] ?? 0) ?></strong>
                            <span class="text-amber-800 font-semibold">(<?= number_format((float)($resFin['aliquota_servico_efetiva'] ?? 6.00), 2, ',', '.') ?>%)</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-amber-800">
                        Transparência fiscal conforme Lei nº 12.741/2012 (prestação em Nova Lima - MG). Os tributos incidentes já estão incluídos no valor total apresentado acima.
                    </p>
                </div>
                <?php endif; ?>

                <!-- PAINEL EXCLUSIVO ADMINISTRADOR: APURAÇÃO DE LUCRO LÍQUIDO FINAL -->
                <?php if (!empty($isAdmin)): ?>
                <div class="p-4 rounded-xl bg-slate-900 text-white border-2 border-emerald-500 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">
                            <i class="fas fa-lock mr-1"></i> Apuração de Lucro Líquido Final — Visível Apenas para Administrador
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                            Margem Líquida: <?= number_format((float)($resFin['margem_lucro_pct'] ?? 0), 1, ',', '.') ?>%
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1 text-xs">
                        <div class="bg-slate-800 rounded-lg p-2.5">
                            <span class="block text-slate-400">Receita Bruta OS</span>
                            <strong class="text-sm text-white"><?= UI::money($resFin['total_bruto'] ?? 0) ?></strong>
                        </div>
                        <div class="bg-slate-800 rounded-lg p-2.5">
                            <span class="block text-amber-300">(-) Impostos Totais</span>
                            <strong class="text-sm text-amber-300"><?= UI::money($resFin['imposto_total'] ?? 0) ?></strong>
                        </div>
                        <div class="bg-slate-800 rounded-lg p-2.5">
                            <span class="block text-rose-300">(-) Custos Op. / Peças</span>
                            <strong class="text-sm text-rose-300"><?= UI::money($resFin['custo_total'] ?? 0) ?></strong>
                        </div>
                        <div class="bg-emerald-900/70 rounded-lg p-2.5 border border-emerald-500">
                            <span class="block text-emerald-300 font-semibold">(=) Lucro Líquido Final</span>
                            <strong class="text-base text-emerald-300"><?= UI::money($resFin['lucro_liquido'] ?? 0) ?></strong>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Adicionar Novo Item Separado de Mão de Obra ou Peça / Hardware -->
                <?php if ($isStaff):
                    $verHwCatalogForJs = [];
                    foreach (($hardwareCatalog ?? []) as $hw) {
                        $hwRow = [
                            'id'           => (int)$hw['id'],
                            'plataforma'   => strtoupper((string)($hw['plataforma'] ?? 'AMBOS')),
                            'nome'         => (string)$hw['nome'],
                            'preco_padrao' => (float)$hw['preco_padrao'],
                            'ncm'          => (string)($hw['ncm'] ?? ''),
                        ];
                        if (!empty($isAdmin)) {
                            $hwRow['preco_custo'] = (float)($hw['preco_custo'] ?? 0);
                        }
                        $verHwCatalogForJs[] = $hwRow;
                    }
                ?>
                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/adicionarItem/<?= (int)$os['id'] ?>" method="POST" id="form-add-os-item" class="space-y-2.5 pt-3 border-t">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                        <select name="tipo" id="ver-item-tipo" class="sm:col-span-3 px-2 py-2 text-xs font-semibold border rounded-lg bg-white">
                            <option value="mao_obra">Mão de Obra (Serviço)</option>
                            <option value="peca">Peça / Hardware</option>
                        </select>
                        <select name="servico_catalogo_id" id="ver-item-catalog" class="sm:col-span-9 px-2 py-2 text-xs border border-blue-200 rounded-lg bg-blue-50/40">
                            <option value="">— Selecionar serviço da Tabela Especialista (ou digite abaixo) —</option>
                            <?php foreach ($verCatalogForJs as $srv): ?>
                                <option value="<?= (int)$srv['id'] ?>">
                                    [<?= Security::esc($srv['categoria']) ?>] <?= Security::esc($srv['nome']) ?> — R$ <?= number_format($srv['valor_padrao'], 2, ',', '.') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="catalogo_item_id" id="ver-item-hw-catalog" class="hidden sm:col-span-9 px-2 py-2 text-xs border border-purple-200 rounded-lg bg-purple-50/40">
                            <option value="">— Selecionar do Catálogo de Hardware Desktop/Notebook + NF-e (ou digite abaixo) —</option>
                            <?php foreach ($verHwCatalogForJs as $hw): ?>
                                <option value="<?= (int)$hw['id'] ?>">
                                    [<?= Security::esc($hw['plataforma']) ?>] <?= Security::esc($hw['nome']) ?><?= $hw['ncm'] ? ' (NCM ' . Security::esc($hw['ncm']) . ')' : '' ?> — R$ <?= number_format($hw['preco_padrao'], 2, ',', '.') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        <div class="sm:col-span-<?= !empty($isAdmin) ? '4' : '6' ?>">
                            <input type="text" id="ver-item-desc" name="descricao" required placeholder="Descrição individual da mão de obra ou peça..." class="w-full px-3 py-2 text-xs border rounded-lg">
                        </div>
                        <div class="sm:col-span-1">
                            <input type="number" name="quantidade" value="1" min="1" title="Quantidade" class="w-full px-2 py-2 text-xs border rounded-lg">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="text" id="ver-item-valor" name="valor_unitario" required placeholder="Preço R$" class="w-full px-2 py-2 text-xs font-semibold border rounded-lg">
                        </div>
                        <input type="hidden" id="ver-item-iss" name="aliquota_iss" value="<?= number_format((float)($issPadrao ?? 2.00), 2, ',', '.') ?>">
                        <input type="hidden" id="ver-item-fed" name="aliquota_federal" value="<?= number_format((float)($federalPadrao ?? 4.00), 2, ',', '.') ?>">
                        <input type="hidden" id="ver-item-lc" name="codigo_servico_lc116" value="14.01">
                        <?php if (!empty($isAdmin)): ?>
                        <div class="sm:col-span-2">
                            <input type="text" id="ver-item-custo" name="custo_unitario" placeholder="Custo (Admin)" class="w-full px-2 py-2 text-xs border border-emerald-300 rounded-lg bg-emerald-50/40">
                        </div>
                        <?php endif; ?>
                        <div class="sm:col-span-3">
                            <button type="submit" class="w-full bg-corpBlue-600 text-white px-3 py-2 rounded-lg text-xs font-semibold hover:bg-corpBlue-700">+ Adicionar Item</button>
                        </div>
                    </div>
                </form>
                <script>
                (function () {
                    const catList = <?= json_encode($verCatalogForJs, JSON_UNESCAPED_UNICODE) ?>;
                    const hwList = <?= json_encode($verHwCatalogForJs, JSON_UNESCAPED_UNICODE) ?>;
                    const catMap = {};
                    catList.forEach((c) => { catMap[String(c.id)] = c; });
                    const hwMap = {};
                    hwList.forEach((h) => { hwMap[String(h.id)] = h; });

                    const selTipo = document.getElementById('ver-item-tipo');
                    const selCat = document.getElementById('ver-item-catalog');
                    const selHw = document.getElementById('ver-item-hw-catalog');
                    const fDesc = document.getElementById('ver-item-desc');
                    const fVal = document.getElementById('ver-item-valor');
                    const fIss = document.getElementById('ver-item-iss');
                    const fFed = document.getElementById('ver-item-fed');
                    const fLc = document.getElementById('ver-item-lc');
                    const fCusto = document.getElementById('ver-item-custo');

                    selTipo?.addEventListener('change', () => {
                        if (selTipo.value === 'peca') {
                            selCat.classList.add('hidden');
                            selCat.value = '';
                            selHw.classList.remove('hidden');
                        } else {
                            selHw.classList.add('hidden');
                            selHw.value = '';
                            selCat.classList.remove('hidden');
                        }
                    });

                    selCat?.addEventListener('change', () => {
                        const it = catMap[String(selCat.value)];
                        if (!it) return;
                        if (fDesc) fDesc.value = it.nome;
                        if (fVal) fVal.value = Number(it.valor_padrao).toFixed(2).replace('.', ',');
                        if (fIss) fIss.value = Number(it.aliquota_iss).toFixed(2).replace('.', ',');
                        if (fFed) fFed.value = Number(it.aliquota_federal).toFixed(2).replace('.', ',');
                        if (fLc) fLc.value = it.codigo_lc116 || '14.01';
                        <?php if (!empty($isAdmin)): ?>
                        if (fCusto && it.custo_operacional !== undefined) {
                            fCusto.value = Number(it.custo_operacional).toFixed(2).replace('.', ',');
                        }
                        <?php endif; ?>
                    });

                    selHw?.addEventListener('change', () => {
                        const hw = hwMap[String(selHw.value)];
                        if (!hw) return;
                        if (fDesc) fDesc.value = hw.nome;
                        if (fVal) fVal.value = Number(hw.preco_padrao).toFixed(2).replace('.', ',');
                        <?php if (!empty($isAdmin)): ?>
                        if (fCusto && hw.preco_custo !== undefined) {
                            fCusto.value = Number(hw.preco_custo).toFixed(2).replace('.', ',');
                        }
                        <?php endif; ?>
                    });
                })();
                </script>
                <?php endif; ?>
            </div>

            <!-- Execução / Laudo Técnico, Serviço Executado e Hardware Utilizado -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">Controle de Bancada, Laudo Técnico e Serviço Executado</h3>

                <?php if ($isStaff): ?>
                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/atualizarBancada/<?= (int)$os['id'] ?>" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Status da Bancada</label>
                            <select name="status" class="w-full px-3 py-2 text-sm border rounded-lg">
                                <?php foreach ($statusLabels as $k => $lbl): ?>
                                    <option value="<?= Security::esc($k) ?>" <?= $os['status'] === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Status do Orçamento</label>
                            <select name="orcamento_status" class="w-full px-3 py-2 text-sm border rounded-lg">
                                <?php foreach (['rascunho' => 'Rascunho', 'aguardando_aprovacao' => 'Aguardando Aprovação', 'aprovado' => 'Aprovado', 'recusado' => 'Recusado'] as $ok => $ol): ?>
                                    <option value="<?= $ok ?>" <?= $os['orcamento_status'] === $ok ? 'selected' : '' ?>><?= $ol ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Garantia (dias)</label>
                            <input type="number" name="garantia_dias" min="0" value="<?= (int)$os['garantia_dias'] ?>" class="w-full px-3 py-2 text-sm border rounded-lg">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Resumo Geral do Serviço</label>
                        <input type="text" name="descricao_servico" value="<?= Security::esc($os['descricao_servico'] ?? '') ?>" placeholder="Ex: Manutenção corretiva, formatação, troca de SSD..." class="w-full px-3 py-2 text-sm border rounded-lg">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Defeito Apresentado pelo Cliente</label>
                        <textarea name="defeito_relatado" rows="2" required class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['defeito_relatado'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Laudo Técnico (Análise e Diagnóstico)</label>
                        <textarea name="laudo_inicial" rows="3" class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['laudo_inicial'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Diagnóstico Final / Testes Complementares</label>
                        <textarea name="diagnostico_final" rows="2" class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['diagnostico_final'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Serviço Executado</label>
                        <textarea name="solucao_aplicada" rows="3" class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['solucao_aplicada'] ?? '') ?></textarea>
                    </div>

                    <div class="p-4 rounded-lg bg-purple-50/70 border border-purple-200 space-y-3">
                        <label class="inline-flex items-center gap-2 text-sm font-bold text-purple-950 cursor-pointer">
                            <input type="checkbox" name="usou_pecas" value="1" <?= (!empty($os['usou_pecas']) || (float)$os['valor_pecas'] > 0) ? 'checked' : '' ?> class="h-4 w-4 rounded text-purple-600">
                            <span>Houve uso de peças / hardware nesta manutenção</span>
                        </label>
                        <div>
                            <label class="block text-xs font-semibold text-purple-900 mb-1">Descrição de Qual Hardware / Peças Foram Usados (modelo, capacidade, nº série)</label>
                            <textarea name="pecas_trocadas" rows="3" placeholder="Ex: 1x SSD NVMe 500GB Kingston NV2, 1x Memória RAM DDR4 8GB 3200MHz Crucial..." class="w-full px-3 py-2 text-sm border border-purple-200 rounded-lg bg-white"><?= Security::esc($os['pecas_trocadas'] ?? '') ?></textarea>
                            <p class="text-[11px] text-purple-700 mt-1">Para somar o preço de cada peça ao total da OS, adicione a peça no quadro "Valores — Mão de Obra e Peças" acima.</p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-corpBlue-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-corpBlue-700">
                            <i class="fas fa-save mr-1"></i> Salvar Ordem de Serviço
                        </button>
                    </div>
                </form>
                <?php else: ?>
                    <div class="space-y-3 text-sm">
                        <div><strong>Laudo Técnico:</strong><div class="p-3 bg-gray-50 rounded border mt-1 whitespace-pre-wrap"><?= Security::esc($os['diagnostico_final'] ?: ($os['laudo_inicial'] ?: 'Em análise técnica.')) ?></div></div>
                        <?php if (!empty($os['solucao_aplicada'])): ?>
                            <div><strong>Serviço Executado:</strong><div class="p-3 bg-blue-50 rounded border mt-1 whitespace-pre-wrap"><?= Security::esc($os['solucao_aplicada']) ?></div></div>
                        <?php endif; ?>
                        <?php if (!empty($os['pecas_trocadas']) || !empty($os['usou_pecas'])): ?>
                            <div><strong>Hardware / Peças Utilizadas:</strong><div class="p-3 bg-purple-50 rounded border border-purple-100 mt-1 whitespace-pre-wrap"><?= Security::esc($os['pecas_trocadas'] ?: 'Peças listadas no orçamento acima.') ?></div></div>
                        <?php endif; ?>
                        <div><strong>Garantia:</strong> <?= (int)$os['garantia_dias'] ?> dias</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Coluna Direita: Link de Aprovação, Log e Fotos -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                <h3 class="font-bold text-gray-800 border-b pb-2">Link de Aprovação do Orçamento</h3>
                <div class="flex gap-2">
                    <input type="text" readonly value="<?= Security::esc($approvalLink) ?>" id="os-approval-link" class="w-full px-2 py-1.5 text-xs font-mono border rounded bg-gray-50">
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('os-approval-link').value); window.UI?.toast('success','Link copiado!');" class="px-2.5 py-1.5 bg-corpBlue-600 text-white rounded text-xs">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
                <?php if (!empty($os['relatorio_enviado_em'])): ?>
                    <p class="text-xs text-green-700"><i class="fas fa-check-circle mr-1"></i> Relatório enviado em <?= UI::date($os['relatorio_enviado_em'], true) ?></p>
                <?php endif; ?>

                <?php if (!empty($logs)): ?>
                    <div class="pt-2 border-t space-y-2 text-xs">
                        <p class="font-semibold text-gray-700">Auditoria de Aprovação:</p>
                        <?php foreach ($logs as $lg): ?>
                            <div class="p-2 bg-gray-50 rounded border">
                                <strong class="<?= $lg['acao'] === 'aprovado' ? 'text-green-700' : 'text-red-700' ?>"><?= ucfirst(Security::esc($lg['acao'])) ?></strong>
                                em <?= UI::date($lg['created_at'], true) ?> (IP <?= Security::esc($lg['ip_address']) ?>)
                                <?php if (!empty($lg['observacao'])): ?>
                                    <p class="italic text-gray-600 mt-1">"<?= Security::esc($lg['observacao']) ?>"</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Fotos Seguras -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                <h3 class="font-bold text-gray-800 border-b pb-2">Fotos do Equipamento</h3>
                <?php if ($isStaff): ?>
                    <form action="<?= BASE_URL ?>/m/assistencia-tecnica/uploadFoto/<?= (int)$os['id'] ?>" method="POST" enctype="multipart/form-data" class="space-y-2">
                        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                        <div class="flex gap-2">
                            <select name="categoria" class="px-2 py-1.5 text-xs border rounded">
                                <option value="entrada">Entrada</option>
                                <option value="bancada">Bancada</option>
                                <option value="saida">Saída</option>
                            </select>
                            <input type="text" name="legenda" placeholder="Legenda opcional" class="flex-1 px-2 py-1.5 text-xs border rounded">
                        </div>
                        <input type="file" name="foto" required accept="image/jpeg,image/png,image/webp" class="w-full text-xs border rounded p-1">
                        <button type="submit" class="w-full bg-indigo-600 text-white py-1.5 rounded text-xs font-semibold hover:bg-indigo-700">Enviar Foto</button>
                    </form>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-2">
                    <?php if (empty($fotos)): ?>
                        <p class="col-span-2 text-xs text-gray-400 text-center py-4">Nenhuma foto registrada.</p>
                    <?php else: ?>
                        <?php foreach ($fotos as $ft): ?>
                            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/verFoto/<?= (int)$ft['id'] ?>" target="_blank" class="block border rounded-lg overflow-hidden hover:border-corpBlue-500">
                                <img src="<?= BASE_URL ?>/m/assistencia-tecnica/verFoto/<?= (int)$ft['id'] ?>" alt="<?= Security::esc($ft['legenda'] ?: 'Foto OS') ?>" class="w-full h-24 object-cover">
                                <div class="px-2 py-1 text-[10px] bg-gray-50 text-gray-600 truncate"><?= Security::esc(ucfirst($ft['categoria']) . ($ft['legenda'] ? ': ' . $ft['legenda'] : '')) ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
