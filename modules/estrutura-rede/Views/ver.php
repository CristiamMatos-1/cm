<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$p = $projeto;
$pid = (int)$p['id'];
$isStaff = !empty($isStaff);
$materiais = $materiais ?? [];
$servicos = $servicos ?? [];
$catalogoItens = $catalogoItens ?? [];
$kits = $kits ?? [];
$funcionarios = $funcionarios ?? [];
$ordens = $ordens ?? [];
$contadores = $contadores ?? ['diagnosticos' => 0, 'topologia' => 0, 'racks' => 0, 'portas' => 0, 'fotos' => 0];
$statusLabels = $statusLabels ?? [];
$tipoLabels = $tipoLabels ?? [];
$alturaLabels = $alturaLabels ?? [];
$unidades = $unidades ?? [];
$csrf = Security::esc($csrf_token ?? '');

$perda = (float)($p['percentual_perda_cabo'] ?? 15.0);
$bdi = (float)($p['percentual_bdi'] ?? 0.0);
$desconto = (float)($p['desconto_valor'] ?? 0.0);
$totMat = (float)($p['total_materiais'] ?? 0.0);
$totSrv = (float)($p['total_servicos'] ?? 0.0);
$totGer = (float)($p['total_geral'] ?? 0.0);

$fmtMoney = static fn($v): string => 'R$ ' . number_format((float)$v, 2, ',', '.');
$fmtQtd = static fn($q): string => rtrim(rtrim(number_format((float)$q, 2, ',', '.'), '0'), ',');
?>

<div class="max-w-7xl mx-auto space-y-5 pb-10">
    <?php $activeSubTab = 'orcamento'; require __DIR__ . '/_projeto_tabs.php'; ?>

    <!-- KPIs Financeiros Separados (NF-e vs NFS-e) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-blue-600 p-4">
            <p class="text-[11px] font-bold uppercase text-blue-700">Bloco 1 — Materiais (NF-e)</p>
            <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= $fmtMoney($totMat) ?></p>
            <p class="text-[11px] text-gray-500 mt-0.5"><?= count($materiais) ?> item(ns) • Perda cabo: <?= $fmtQtd($perda) ?>%</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-emerald-600 p-4">
            <p class="text-[11px] font-bold uppercase text-emerald-700">Bloco 2 — Mão de Obra (NFS-e)</p>
            <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= $fmtMoney($totSrv) ?></p>
            <p class="text-[11px] text-gray-500 mt-0.5"><?= count($servicos) ?> serviço(s) • ISS / Mão de obra</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-indigo-600 p-4">
            <p class="text-[11px] font-bold uppercase text-indigo-700">BDI & Desconto</p>
            <p class="text-2xl font-extrabold text-gray-900 mt-1">BDI <?= $fmtQtd($bdi) ?>%</p>
            <p class="text-[11px] text-gray-500 mt-0.5">Desconto: <?= $fmtMoney($desconto) ?></p>
        </div>
        <div class="bg-corpBlue-900 rounded-xl shadow-sm p-4 text-white">
            <p class="text-[11px] font-bold uppercase text-blue-200">Total Geral da Proposta</p>
            <p class="text-2xl font-extrabold mt-1"><?= $fmtMoney($totGer) ?></p>
            <p class="text-[11px] text-blue-200 mt-0.5">Materiais + Mão de Obra<?= $desconto > 0 ? ' - Desc.' : '' ?></p>
        </div>
    </div>

    <!-- SEÇÃO: ORÇAMENTO TÉCNICO (APLICAR KIT OU ITEM AVULSO) -->
    <div id="orcamento" class="space-y-5">
        <?php if ($isStaff): ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Aplicar Kit Pronto (Explosão Automática) -->
                <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-indigo-200 p-5 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-indigo-950 flex items-center gap-2">
                            <i class="fas fa-cubes text-indigo-600"></i> Aplicar Kit / Composição Pronta
                        </h2>
                        <a href="<?= BASE_URL ?>/m/estrutura-rede/catalogo#kits" class="text-[11px] font-semibold text-indigo-700 hover:underline">Gerenciar Kits</a>
                    </div>
                    <p class="text-gray-600">Ao aplicar um Kit, o sistema explode automaticamente todos os <strong>Materiais</strong> (aplicando <?= $fmtQtd($perda) ?>% de perda nos cabos) e <strong>Serviços</strong>.</p>
                    <form action="<?= BASE_URL ?>/m/estrutura-rede/adicionarKitOrcamento/<?= $pid ?>" method="POST" class="space-y-3">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Selecione o Kit *</label>
                            <select name="kit_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <option value="">Escolha um Kit pronto...</option>
                                <?php foreach ($kits as $k): ?>
                                    <option value="<?= (int)$k['id'] ?>">
                                        <?= Security::esc($k['nome']) ?> (<?= count($k['componentes']) ?> itens — <?= $fmtMoney($k['venda_total_calculada']) ?>/<?= Security::esc($k['unidade']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex gap-2 items-end">
                            <div class="w-32">
                                <label class="block font-semibold text-gray-700 mb-1">Quantidade (ex.: Pontos)</label>
                                <input type="text" name="quantidade_kits" value="<?= max(1, (int)($p['qtd_pontos_estimada'] ?? 1)) ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg font-bold">
                            </div>
                            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow cursor-pointer">
                                <i class="fas fa-bolt mr-1"></i> Explodir Kit no Orçamento
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Adicionar Item Individual ou Personalizado -->
                <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-5 space-y-3 text-xs">
                    <h2 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-plus-circle text-corpBlue-600"></i> Adicionar Item do Catálogo ou Personalizado
                    </h2>
                    <form action="<?= BASE_URL ?>/m/estrutura-rede/adicionarItemOrcamento/<?= $pid ?>" method="POST" class="space-y-3">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                            <div class="sm:col-span-8">
                                <label class="block font-semibold text-gray-700 mb-1">Item do Catálogo (ou deixe vazio para digitar abaixo)</label>
                                <select name="catalogo_item_id" id="orc_cat_select" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                    <option value="">-- Digitar item personalizado --</option>
                                    <?php foreach ($catalogoItens as $ci): ?>
                                        <option value="<?= (int)$ci['id'] ?>" data-preco="<?= number_format((float)$ci['preco_venda'], 2, ',', '.') ?>">
                                            [<?= $ci['tipo'] ?>] <?= Security::esc($ci['nome']) ?> (<?= Security::esc($ci['unidade']) ?> — <?= $fmtMoney($ci['preco_venda']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-gray-700 mb-1">Qtd. Base *</label>
                                <input type="text" name="quantidade_base" value="1" required class="w-full px-3 py-2 border border-gray-300 rounded-lg font-bold">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-gray-700 mb-1">Unit. (R$)</label>
                                <input type="text" name="preco_unitario" id="orc_preco_unit" placeholder="Automático" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            </div>
                        </div>

                        <div id="orc_custom_fields" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 pt-2 border-t border-gray-100">
                            <div class="sm:col-span-5">
                                <input type="text" name="descricao" placeholder="Descrição do item avulso..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            </div>
                            <div class="sm:col-span-3">
                                <select name="tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                    <option value="MATERIAL">MATERIAL (NF-e)</option>
                                    <option value="SERVICO">SERVIÇO (NFS-e)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <select name="unidade" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                    <?php foreach ($unidades as $uKey => $uLbl): ?>
                                        <option value="<?= $uKey ?>"><?= $uKey ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="sm:col-span-2 flex items-center">
                                <label class="inline-flex items-center gap-1 text-[11px] text-amber-800 font-semibold cursor-pointer">
                                    <input type="checkbox" name="aplica_perda_cabo" value="1"> +% Perda
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer">
                                <i class="fas fa-plus mr-1"></i> Incluir no Orçamento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- TABELA BLOCO 1: MATERIAIS (NF-e) -->
        <div class="bg-white rounded-2xl shadow-sm border border-blue-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-blue-50 border-b border-blue-200 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-blue-950 flex items-center gap-2">
                    <i class="fas fa-box-open text-blue-600"></i> Bloco 1 — Materiais e Insumos (NF-e)
                </h3>
                <span class="text-sm font-extrabold text-blue-900">Subtotal Materiais: <?= $fmtMoney($totMat) ?></span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-gray-600 uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Material / Especificação</th>
                            <th class="px-3 py-2.5 text-center">Un.</th>
                            <th class="px-3 py-2.5 text-right">Qtd. Base</th>
                            <th class="px-3 py-2.5 text-right">Qtd. Final (c/ Perda)</th>
                            <th class="px-3 py-2.5 text-right">Unit. (c/ BDI)</th>
                            <th class="px-4 py-2.5 text-right">Subtotal</th>
                            <?php if ($isStaff): ?><th class="px-3 py-2.5 text-right">Ação</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <?php if (empty($materiais)): ?>
                            <tr><td colspan="<?= $isStaff ? 7 : 6 ?>" class="px-4 py-6 text-center text-gray-400">Nenhum material adicionado ao orçamento ainda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($materiais as $m): ?>
                                <?php $unitBdi = round((float)$m['preco_unitario'] * (1 + ($bdi / 100)), 2); ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2.5 font-medium text-gray-900">
                                        <?= Security::esc($m['descricao']) ?>
                                        <?php if (!empty($m['aplica_perda_cabo']) && $perda > 0): ?>
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">+<?= $fmtQtd($perda) ?>% perda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-mono text-gray-600"><?= Security::esc($m['unidade']) ?></td>
                                    <td class="px-3 py-2.5 text-right text-gray-600"><?= $fmtQtd($m['quantidade_base']) ?></td>
                                    <td class="px-3 py-2.5 text-right font-bold text-gray-900"><?= $fmtQtd($m['quantidade_final']) ?></td>
                                    <td class="px-3 py-2.5 text-right text-gray-700 whitespace-nowrap"><?= $fmtMoney($unitBdi) ?></td>
                                    <td class="px-4 py-2.5 text-right font-bold text-blue-900 whitespace-nowrap"><?= $fmtMoney($m['subtotal']) ?></td>
                                    <?php if ($isStaff): ?>
                                        <td class="px-3 py-2.5 text-right">
                                            <form action="<?= BASE_URL ?>/m/estrutura-rede/removerItemOrcamento/<?= $pid ?>/<?= (int)$m['id'] ?>" method="POST" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Remover</button>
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

        <!-- TABELA BLOCO 2: MÃO DE OBRA / SERVIÇOS (NFS-e) -->
        <div class="bg-white rounded-2xl shadow-sm border border-emerald-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-emerald-50 border-b border-emerald-200 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-emerald-950 flex items-center gap-2">
                    <i class="fas fa-tools text-emerald-600"></i> Bloco 2 — Mão de Obra e Serviços Técnicos (NFS-e / ISS)
                </h3>
                <span class="text-sm font-extrabold text-emerald-900">Subtotal Serviços: <?= $fmtMoney($totSrv) ?></span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-gray-600 uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Serviço / Escopo Técnico</th>
                            <th class="px-3 py-2.5 text-center">Un.</th>
                            <th class="px-3 py-2.5 text-right">Quantidade</th>
                            <th class="px-3 py-2.5 text-right">Unit. (c/ BDI)</th>
                            <th class="px-4 py-2.5 text-right">Subtotal</th>
                            <?php if ($isStaff): ?><th class="px-3 py-2.5 text-right">Ação</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <?php if (empty($servicos)): ?>
                            <tr><td colspan="<?= $isStaff ? 6 : 5 ?>" class="px-4 py-6 text-center text-gray-400">Nenhum serviço / mão de obra adicionado ainda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($servicos as $s): ?>
                                <?php $unitBdi = round((float)$s['preco_unitario'] * (1 + ($bdi / 100)), 2); ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2.5 font-medium text-gray-900"><?= Security::esc($s['descricao']) ?></td>
                                    <td class="px-3 py-2.5 text-center font-mono text-gray-600"><?= Security::esc($s['unidade']) ?></td>
                                    <td class="px-3 py-2.5 text-right font-bold text-gray-900"><?= $fmtQtd($s['quantidade_final']) ?></td>
                                    <td class="px-3 py-2.5 text-right text-gray-700 whitespace-nowrap"><?= $fmtMoney($unitBdi) ?></td>
                                    <td class="px-4 py-2.5 text-right font-bold text-emerald-900 whitespace-nowrap"><?= $fmtMoney($s['subtotal']) ?></td>
                                    <?php if ($isStaff): ?>
                                        <td class="px-3 py-2.5 text-right">
                                            <form action="<?= BASE_URL ?>/m/estrutura-rede/removerItemOrcamento/<?= $pid ?>/<?= (int)$s['id'] ?>" method="POST" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Remover</button>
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

        <!-- CHECKLIST DE LEVANTAMENTO & PARÂMETROS EDITÁVEIS -->
        <?php if ($isStaff): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 md:p-6 text-xs">
                <h2 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide mb-4 flex items-center gap-2">
                    <i class="fas fa-clipboard-list text-corpBlue-600"></i> Checklist de Visita Técnica, Perda de Cabo, BDI & Status
                </h2>
                <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarLevantamento/<?= $pid ?>" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="lg:col-span-2">
                            <label class="block font-semibold text-gray-700 mb-1">Título</label>
                            <input type="text" name="titulo" required value="<?= Security::esc($p['titulo']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Modalidade</label>
                            <select name="tipo_projeto" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <?php foreach ($tipoLabels as $k => $lbl): ?>
                                    <option value="<?= $k ?>" <?= $p['tipo_projeto'] === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Status</label>
                            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-semibold">
                                <?php foreach ($statusLabels as $k => $lbl): ?>
                                    <option value="<?= $k ?>" <?= $p['status'] === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Distância Média Rack (m)</label>
                            <input type="text" name="distancia_media_rack_m" value="<?= Security::esc((string)($p['distancia_media_rack_m'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Infraestrutura</label>
                            <input type="text" name="tipo_infraestrutura" value="<?= Security::esc($p['tipo_infraestrutura'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Trabalho em Altura</label>
                            <select name="trabalho_altura" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <?php foreach ($alturaLabels as $k => $lbl): ?>
                                    <option value="<?= $k ?>" <?= ($p['trabalho_altura'] ?? 'NAO') === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Pontos Estimados</label>
                            <input type="number" name="qtd_pontos_estimada" min="0" value="<?= (int)($p['qtd_pontos_estimada'] ?? 0) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>

                        <div>
                            <label class="block font-semibold text-amber-800 mb-1">% Perda / Sobra de Cabo</label>
                            <input type="text" name="percentual_perda_cabo" value="<?= number_format($perda, 2, ',', '.') ?>" class="w-full px-3 py-2 border border-amber-300 bg-amber-50/40 rounded-lg font-bold">
                        </div>
                        <div>
                            <label class="block font-semibold text-indigo-800 mb-1">% BDI (Impostos/Indiretos)</label>
                            <input type="text" name="percentual_bdi" value="<?= number_format($bdi, 2, ',', '.') ?>" class="w-full px-3 py-2 border border-indigo-300 bg-indigo-50/40 rounded-lg font-bold">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Desconto Comercial (R$)</label>
                            <input type="text" name="desconto_valor" value="<?= number_format($desconto, 2, ',', '.') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Validade da Proposta</label>
                            <input type="date" name="validade_orcamento" value="<?= Security::esc((string)($p['validade_orcamento'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block font-semibold text-gray-700 mb-1">Endereço da Obra</label>
                            <input type="text" name="endereco_obra" value="<?= Security::esc($p['endereco_obra'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Responsável Técnico</label>
                            <select name="responsavel_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <option value="">Selecione...</option>
                                <?php foreach ($funcionarios as $f): ?>
                                    <option value="<?= (int)$f['id'] ?>" <?= (int)($p['responsavel_id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>><?= Security::esc($f['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">OS Vinculada</label>
                            <select name="os_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <option value="">Sem vínculo</option>
                                <?php foreach ($ordens as $o): ?>
                                    <option value="<?= (int)$o['id'] ?>" <?= (int)($p['os_id'] ?? 0) === (int)$o['id'] ? 'selected' : '' ?>><?= Security::esc($o['codigo_os']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Observações do Levantamento</label>
                            <textarea name="observacoes_levantamento" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?= Security::esc($p['observacoes_levantamento'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Condições Comerciais (Proposta PDF)</label>
                            <textarea name="condicoes_comerciais" rows="2" placeholder="Deixe vazio para usar condições padrão DevSolutio" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?= Security::esc($p['condicoes_comerciais'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer">
                            <i class="fas fa-sync-alt mr-1"></i> Salvar & Recalcular Orçamento
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('orc_cat_select');
    const customBox = document.getElementById('orc_custom_fields');
    const precoInput = document.getElementById('orc_preco_unit');
    if (sel && customBox) {
        const sync = function () {
            const hasCat = sel.value !== '';
            customBox.classList.toggle('hidden', hasCat);
            if (hasCat && precoInput) {
                const opt = sel.options[sel.selectedIndex];
                precoInput.value = opt ? (opt.getAttribute('data-preco') || '') : '';
            }
        };
        sel.addEventListener('change', sync);
        sync();
    }
});
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
