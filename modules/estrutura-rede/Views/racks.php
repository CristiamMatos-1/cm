<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$p = $projeto;
$pid = (int)$p['id'];
$isStaff = !empty($isStaff);
$racks = $racks ?? [];
$selectedRack = $selectedRack ?? null;
$equipamentos = $equipamentos ?? [];
$patchPanels = $patchPanels ?? [];
$switches = $switches ?? [];
$portas = $portas ?? [];
$coresPatchCord = $coresPatchCord ?? [];
$tiposDispositivo = $tiposDispositivo ?? [];
$statusPorta = $statusPorta ?? [];
$statusTeste = $statusTeste ?? [];
$csrf = Security::esc($csrf_token ?? '');

// Agrupa portas por Patch Panel para exibir matriz visual estilo equipamento físico
$portasPorPp = [];
foreach ($portas as $pt) {
    $portasPorPp[(int)$pt['patch_panel_id']][] = $pt;
}

$portTileClass = static function (string $stPorta, string $stTeste): string {
    if ($stPorta === 'DEFEITO' || $stTeste === 'REPROVADO') {
        return 'bg-red-600 text-white border-red-700 hover:bg-red-700';
    }
    if ($stPorta === 'ATIVO') {
        return $stTeste === 'APROVADO'
            ? 'bg-emerald-600 text-white border-emerald-700 hover:bg-emerald-700 ring-2 ring-emerald-200'
            : 'bg-emerald-500 text-white border-emerald-600 hover:bg-emerald-600';
    }
    if ($stPorta === 'RESERVA') {
        return 'bg-amber-400 text-amber-950 border-amber-500 hover:bg-amber-500';
    }
    return 'bg-gray-200 text-gray-700 border-gray-300 hover:bg-gray-300';
};

$statusBadgeClass = static function (string $st): string {
    return match ($st) {
        'ATIVO'   => 'bg-emerald-100 text-emerald-800',
        'DEFEITO' => 'bg-red-100 text-red-800',
        'RESERVA' => 'bg-amber-100 text-amber-800',
        default   => 'bg-gray-100 text-gray-600',
    };
};
?>

<div class="max-w-7xl mx-auto space-y-5 pb-12">
    <?php $activeSubTab = 'racks'; require __DIR__ . '/_projeto_tabs.php'; ?>

    <!-- Barra de Seleção de Racks + Botão Novo Rack -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-server text-corpBlue-600"></i> Racks do Projeto (<?= count($racks) ?>)
                </h2>
                <p class="text-xs text-gray-500">Suporte a múltiplos Racks por ambiente e múltiplos Patch Panels ↔ múltiplos Switches no mesmo Rack.</p>
            </div>
            <?php if ($isStaff): ?>
                <button type="button" onclick="document.getElementById('box-novo-rack').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-bold shadow cursor-pointer self-start sm:self-auto">
                    <i class="fas fa-plus mr-1"></i> Novo Rack
                </button>
            <?php endif; ?>
        </div>

        <?php if ($isStaff): ?>
            <!-- Formulário Novo Rack (colapsável) -->
            <form id="box-novo-rack" action="<?= BASE_URL ?>/m/estrutura-rede/salvarRack/<?= $pid ?>" method="POST" class="<?= empty($racks) ? '' : 'hidden' ?> p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <p class="font-bold text-corpBlue-900"><i class="fas fa-plus-circle mr-1"></i> Cadastrar Rack</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Código Rack *</label>
                        <input type="text" name="codigo_rack" required value="RK-<?= str_pad((string)(count($racks) + 1), 2, '0', STR_PAD_LEFT) ?>" placeholder="RK-01" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-mono font-bold uppercase">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Local / Sala *</label>
                        <input type="text" name="ambiente" required placeholder="Ex.: Sala TI / CPD 2º Andar" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Altura (U)</label>
                        <input type="number" name="tamanho_u" min="4" max="52" value="16" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Dimensões</label>
                        <input type="text" name="dimensoes" placeholder="600x800mm Piso" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Padrão Etiqueta</label>
                        <input type="text" name="padrao_etiqueta" value="{RACK}-{EQUIP}-P{PORTA}" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-mono text-[11px]">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-corpBlue-700 hover:bg-corpBlue-800 text-white font-bold shadow cursor-pointer">
                        <i class="fas fa-save mr-1"></i> Salvar Rack
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <!-- Cards de Seleção dos Racks -->
        <?php if (!empty($racks)): ?>
            <div class="flex flex-wrap gap-2.5">
                <?php foreach ($racks as $rk): ?>
                    <?php $isSel = $selectedRack && (int)$selectedRack['id'] === (int)$rk['id']; ?>
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/racks/<?= $pid ?>?rack=<?= (int)$rk['id'] ?>"
                       class="px-4 py-2.5 rounded-xl border text-xs transition-all flex items-center gap-3 <?= $isSel ? 'bg-corpBlue-900 text-white border-corpBlue-900 shadow' : 'bg-gray-50 hover:bg-gray-100 text-gray-800 border-gray-200' ?>">
                        <div>
                            <div class="font-mono font-extrabold text-sm"><?= Security::esc($rk['codigo_rack']) ?> <span class="font-normal opacity-80">(<?= (int)$rk['tamanho_u'] ?>U)</span></div>
                            <div class="text-[11px] <?= $isSel ? 'text-blue-200' : 'text-gray-500' ?>"><?= Security::esc($rk['ambiente']) ?> • <?= (int)$rk['qtd_pp'] ?> PP / <?= (int)$rk['qtd_sw'] ?> SW</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $isSel ? 'bg-emerald-500 text-white' : 'bg-emerald-100 text-emerald-800' ?>">
                            <?= (int)$rk['portas_ativas'] ?>/<?= (int)$rk['total_portas'] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($selectedRack): ?>
        <?php $rid = (int)$selectedRack['id']; ?>

        <!-- Cabeçalho do Rack Selecionado + Impressão / Etiquetas + Equipamentos -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-base font-extrabold text-corpBlue-900 bg-blue-50 px-3 py-0.5 rounded-lg"><?= Security::esc($selectedRack['codigo_rack']) ?></span>
                        <h3 class="text-lg font-bold text-gray-900"><?= Security::esc($selectedRack['ambiente']) ?></h3>
                        <span class="text-xs text-gray-500"><?= (int)$selectedRack['tamanho_u'] ?>U<?= !empty($selectedRack['dimensoes']) ? ' • ' . Security::esc($selectedRack['dimensoes']) : '' ?></span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        Padrão automático: <code class="bg-gray-100 px-1.5 py-0.5 rounded font-mono"><?= Security::esc($selectedRack['padrao_etiqueta']) ?></code>
                        • <strong><?= count($patchPanels) ?></strong> Patch Panel(s) e <strong><?= count($switches) ?></strong> Switch(es)
                    </p>
                </div>

                <div class="flex flex-wrap gap-2 text-xs shrink-0">
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/imprimirRack/<?= $rid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-gray-100 border border-gray-300 text-gray-800 font-bold shadow-sm">
                        <i class="fas fa-print text-corpBlue-600"></i> Imprimir Mapa (Porta do Rack)
                    </a>
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/pdfRack/<?= $rid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold shadow-sm">
                        <i class="fas fa-file-pdf"></i> Mapa PDF A4
                    </a>
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/etiquetasRack/<?= $rid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-corpBlue-950 font-extrabold shadow-sm">
                        <i class="fas fa-tags"></i> Folha de Etiquetas
                    </a>
                </div>
            </div>

            <!-- Equipamentos do Rack (Multi-Patch Panel & Multi-Switch) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-7 space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wide text-gray-600">Equipamentos Instalados no Rack</h4>
                    <?php if (empty($equipamentos)): ?>
                        <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl p-3">
                            Adicione ao menos <strong>1 Patch Panel</strong> (ex.: <code>PP01</code>, 24 portas) e <strong>1 Switch</strong> (ex.: <code>SW01</code>, 24 ou 48 portas) ao lado para gerar automaticamente a Matriz Visual de Portas!
                        </p>
                    <?php else: ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <?php foreach ($equipamentos as $eq): ?>
                                <?php $isPp = $eq['tipo'] === 'PATCH_PANEL'; ?>
                                <div class="p-3 rounded-xl border <?= $isPp ? 'border-emerald-200 bg-emerald-50/50' : 'border-indigo-200 bg-indigo-50/50' ?> flex items-start justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded font-mono font-extrabold text-[11px] <?= $isPp ? 'bg-emerald-600 text-white' : 'bg-indigo-600 text-white' ?>">
                                                <?= Security::esc($eq['codigo_equipamento']) ?>
                                            </span>
                                            <span class="font-bold text-gray-800"><?= $isPp ? 'Patch Panel' : 'Switch' ?></span>
                                            <span class="text-[11px] text-gray-500">U<?= (int)$eq['posicao_u_inicio'] ?><?= $eq['posicao_u_fim'] != $eq['posicao_u_inicio'] ? '-U' . (int)$eq['posicao_u_fim'] : '' ?></span>
                                        </div>
                                        <p class="text-gray-700 font-medium truncate mt-1"><?= Security::esc($eq['modelo'] ?: 'Modelo não informado') ?> • <strong><?= (int)$eq['qtd_portas'] ?> portas</strong></p>
                                        <?php if (!empty($eq['ip_gerencia'])): ?>
                                            <p class="font-mono text-[11px] text-indigo-800">IP: <?= Security::esc($eq['ip_gerencia']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($isStaff): ?>
                                        <form action="<?= BASE_URL ?>/m/estrutura-rede/excluirEquipamento/<?= $pid ?>/<?= $rid ?>/<?= (int)$eq['id'] ?>" method="POST" onsubmit="return confirm('Remover este equipamento e suas portas mapeadas?');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700 p-1 cursor-pointer" title="Remover equipamento"><i class="fas fa-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($isStaff): ?>
                    <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarEquipamento/<?= $pid ?>/<?= $rid ?>" method="POST" class="lg:col-span-5 p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-2.5 text-xs">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <p class="font-bold text-gray-800"><i class="fas fa-plus-circle text-corpBlue-600 mr-1"></i> Adicionar Patch Panel ou Switch</p>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-semibold text-gray-700 mb-0.5">Tipo *</label>
                                <select name="tipo" id="eq_tipo_select" class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white font-semibold">
                                    <option value="PATCH_PANEL">Patch Panel (gera portas)</option>
                                    <option value="SWITCH">Switch</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-gray-700 mb-0.5">Código *</label>
                                <input type="text" name="codigo_equipamento" id="eq_codigo_input" required value="PP<?= str_pad((string)(count($patchPanels) + 1), 2, '0', STR_PAD_LEFT) ?>" class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white font-mono uppercase">
                            </div>
                            <div class="col-span-2">
                                <label class="block font-semibold text-gray-700 mb-0.5">Modelo</label>
                                <input type="text" name="modelo" placeholder="Ex.: Furukawa Cat6 24p / UniFi USW-24-PoE" class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white">
                            </div>
                            <div>
                                <label class="block font-semibold text-gray-700 mb-0.5">Qtd. Portas</label>
                                <select name="qtd_portas" class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white">
                                    <option value="8">8 portas</option>
                                    <option value="12">12 portas</option>
                                    <option value="16">16 portas</option>
                                    <option value="24" selected>24 portas</option>
                                    <option value="48">48 portas</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <div>
                                    <label class="block font-semibold text-gray-700 mb-0.5">U Início</label>
                                    <input type="number" name="posicao_u_inicio" min="1" max="52" value="<?= count($equipamentos) + 1 ?>" class="w-full px-2 py-2 border border-gray-300 rounded-lg bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-gray-700 mb-0.5">U Fim</label>
                                    <input type="number" name="posicao_u_fim" min="1" max="52" value="<?= count($equipamentos) + 1 ?>" class="w-full px-2 py-2 border border-gray-300 rounded-lg bg-white">
                                </div>
                            </div>
                            <div class="col-span-2">
                                <label class="block font-semibold text-gray-700 mb-0.5">IP de Gerência (se Switch)</label>
                                <input type="text" name="ip_gerencia" placeholder="Ex.: 192.168.10.2" class="w-full px-2.5 py-2 border border-gray-300 rounded-lg bg-white font-mono">
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer">
                            <i class="fas fa-plus mr-1"></i> Adicionar ao Rack
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- MATRIZ VISUAL DE PORTAS + BUSCA ONLINE EM TEMPO REAL -->
        <?php if (!empty($portas)): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6 space-y-5">
                <!-- Busca Instantânea + Filtros + Legenda -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-3.5 flex items-center text-gray-400 pointer-events-none"><i class="fas fa-search"></i></span>
                        <input type="text" id="rack-port-search" placeholder="Busca rápida em tempo real: etiqueta (PT-01), sala, setor, RK01-PP01-P01, SW01-P05, VLAN ou dispositivo..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-xl text-xs md:text-sm focus:ring-2 focus:ring-corpBlue-500 outline-none">
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                        <button type="button" data-status-filter="" class="port-filter-btn px-3 py-1.5 rounded-lg bg-corpBlue-700 text-white cursor-pointer">Todas (<?= count($portas) ?>)</button>
                        <button type="button" data-status-filter="ATIVO" class="port-filter-btn px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-800 cursor-pointer">Ativo (<?= (int)$selectedRack['portas_ativas'] ?>)</button>
                        <button type="button" data-status-filter="LIVRE" class="port-filter-btn px-3 py-1.5 rounded-lg bg-gray-200 text-gray-700 cursor-pointer">Livre (<?= (int)$selectedRack['portas_livres'] ?>)</button>
                        <button type="button" data-status-filter="RESERVA" class="port-filter-btn px-3 py-1.5 rounded-lg bg-amber-100 text-amber-800 cursor-pointer">Reserva (<?= (int)$selectedRack['portas_reserva'] ?>)</button>
                        <button type="button" data-status-filter="DEFEITO" class="port-filter-btn px-3 py-1.5 rounded-lg bg-red-100 text-red-800 cursor-pointer">Defeito (<?= (int)$selectedRack['portas_defeito'] ?>)</button>
                    </div>
                </div>

                <!-- Painel Visual Físico por Patch Panel -->
                <div class="space-y-4">
                    <?php foreach ($patchPanels as $pp): ?>
                        <?php $ppPortas = $portasPorPp[(int)$pp['id']] ?? []; ?>
                        <div class="rounded-xl bg-slate-900 p-3.5 md:p-4 text-white shadow-inner">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-emerald-500 text-white font-mono font-extrabold"><?= Security::esc($pp['codigo_equipamento']) ?></span>
                                    <span class="font-bold text-slate-100"><?= Security::esc($pp['modelo'] ?: 'Patch Panel') ?></span>
                                    <span class="text-slate-400">• U<?= (int)$pp['posicao_u_inicio'] ?> • <?= count($ppPortas) ?> portas</span>
                                </div>
                                <span class="text-[11px] text-slate-400">
                                    <?= $isStaff ? 'Toque em uma porta para mapear inline' : 'Toque em uma porta para ver detalhes' ?>
                                </span>
                            </div>

                            <div class="grid grid-cols-6 sm:grid-cols-8 md:grid-cols-12 gap-1.5">
                                <?php foreach ($ppPortas as $pt): ?>
                                    <?php
                                    $tileCls = $portTileClass((string)$pt['status_porta'], (string)$pt['status_teste']);
                                    $searchBlob = strtolower(trim(implode(' ', [
                                        $pt['codigo_padrao_pp'] ?? '',
                                        $pt['codigo_padrao_sw'] ?? '',
                                        $pt['etiqueta_ponto'] ?? '',
                                        $pt['ambiente_destino'] ?? '',
                                        $pt['setor'] ?? '',
                                        $pt['dispositivo_conectado'] ?? '',
                                        $pt['vlan'] ?? '',
                                        $pt['sw_codigo'] ?? '',
                                        $pt['cor_patch_cord'] ?? '',
                                    ])));
                                    ?>
                                    <button
                                        type="button"
                                        id="tile-porta-<?= (int)$pt['id'] ?>"
                                        class="port-tile border rounded-lg p-1.5 text-center transition-all cursor-pointer select-none <?= $tileCls ?>"
                                        data-porta-id="<?= (int)$pt['id'] ?>"
                                        data-status="<?= Security::esc($pt['status_porta']) ?>"
                                        data-search="<?= Security::esc($searchBlob) ?>"
                                        data-porta-json="<?= Security::esc(json_encode($pt, JSON_UNESCAPED_UNICODE)) ?>"
                                        onclick="window.openPortaDrawer(this)"
                                        title="<?= Security::esc(($pt['codigo_padrao_pp'] ?? '') . ' • ' . ($pt['etiqueta_ponto'] ?? '') . ' • ' . ($pt['ambiente_destino'] ?: 'Livre')) ?>"
                                    >
                                        <div class="font-mono text-[11px] font-extrabold leading-none">P<?= str_pad((string)$pt['pp_porta_num'], 2, '0', STR_PAD_LEFT) ?></div>
                                        <div class="text-[9px] truncate mt-1 opacity-90"><?= Security::esc($pt['etiqueta_ponto'] ?: '-') ?></div>
                                        <?php if (!empty($pt['sw_codigo']) && !empty($pt['sw_porta_num'])): ?>
                                            <div class="text-[8px] font-mono bg-black/20 rounded px-1 mt-0.5 truncate"><?= Security::esc($pt['sw_codigo']) ?>:<?= (int)$pt['sw_porta_num'] ?></div>
                                        <?php endif; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Tabela Detalhada Multi-PP <-> Multi-Switch (filtrada em tempo real) -->
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="min-w-full divide-y divide-gray-200 text-xs" id="rack-port-table">
                        <thead class="bg-gray-50 text-gray-600 uppercase">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Patch Panel (Porta)</th>
                                <th class="px-3 py-2.5 text-left">Etiqueta / Sala / Setor</th>
                                <th class="px-3 py-2.5 text-left">Switch (Porta)</th>
                                <th class="px-3 py-2.5 text-left">VLAN / Dispositivo</th>
                                <th class="px-3 py-2.5 text-left">Patch Cord</th>
                                <th class="px-3 py-2.5 text-center">Status / Teste</th>
                                <th class="px-3 py-2.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <?php foreach ($portas as $pt): ?>
                                <?php
                                $searchBlob = strtolower(trim(implode(' ', [
                                    $pt['codigo_padrao_pp'] ?? '',
                                    $pt['codigo_padrao_sw'] ?? '',
                                    $pt['etiqueta_ponto'] ?? '',
                                    $pt['ambiente_destino'] ?? '',
                                    $pt['setor'] ?? '',
                                    $pt['dispositivo_conectado'] ?? '',
                                    $pt['vlan'] ?? '',
                                    $pt['sw_codigo'] ?? '',
                                    $pt['cor_patch_cord'] ?? '',
                                ])));
                                $corHex = $coresPatchCord[$pt['cor_patch_cord'] ?? ''] ?? null;
                                ?>
                                <tr id="row-porta-<?= (int)$pt['id'] ?>" class="port-row hover:bg-blue-50/40" data-status="<?= Security::esc($pt['status_porta']) ?>" data-search="<?= Security::esc($searchBlob) ?>">
                                    <td class="px-3 py-2.5 font-mono font-bold text-gray-900 whitespace-nowrap">
                                        <?= Security::esc($pt['codigo_padrao_pp'] ?: ($pt['pp_codigo'] . '-P' . $pt['pp_porta_num'])) ?>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span class="font-bold text-corpBlue-900 cell-etiqueta"><?= Security::esc($pt['etiqueta_ponto'] ?: '—') ?></span>
                                        <span class="text-gray-600 cell-ambiente"><?= !empty($pt['ambiente_destino']) ? ' — ' . Security::esc($pt['ambiente_destino']) : '' ?></span>
                                        <?php if (!empty($pt['setor'])): ?>
                                            <span class="text-[11px] text-gray-500 cell-setor"> (<?= Security::esc($pt['setor']) ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 font-mono font-bold whitespace-nowrap cell-switch">
                                        <?php if (!empty($pt['codigo_padrao_sw'])): ?>
                                            <span class="text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded"><?= Security::esc($pt['codigo_padrao_sw']) ?></span>
                                        <?php else: ?>
                                            <span class="text-gray-400 font-normal">Não vinculado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 text-gray-700 cell-vlan-disp">
                                        <?php if (!empty($pt['vlan'])): ?>
                                            <span class="font-mono text-[11px] bg-gray-100 px-1.5 py-0.5 rounded mr-1"><?= Security::esc($pt['vlan']) ?></span>
                                        <?php endif; ?>
                                        <span><?= Security::esc($pt['dispositivo_conectado'] ?: '—') ?></span>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap cell-cabo">
                                        <?php if (!empty($pt['cor_patch_cord'])): ?>
                                            <span class="inline-flex items-center gap-1.5">
                                                <?php if ($corHex): ?><span class="w-2.5 h-2.5 rounded-full border border-gray-300 inline-block" style="background:<?= $corHex ?>"></span><?php endif; ?>
                                                <span><?= Security::esc($pt['cor_patch_cord']) ?><?= !empty($pt['comprimento_patch_cord']) ? ' ' . Security::esc($pt['comprimento_patch_cord']) : '' ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap cell-status">
                                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $statusBadgeClass((string)$pt['status_porta']) ?>">
                                            <?= Security::esc($pt['status_porta']) ?>
                                        </span>
                                        <div class="text-[10px] text-gray-500 mt-0.5"><?= Security::esc($pt['status_teste']) ?></div>
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-2">
                                        <?php if (!empty($pt['laudo_url'])): ?>
                                            <a href="<?= BASE_URL ?>/m/estrutura-rede/arquivo/laudo/<?= (int)$pt['id'] ?>" target="_blank" class="text-emerald-700 hover:underline font-semibold" title="Baixar Laudo PDF">
                                                <i class="fas fa-certificate"></i> Laudo
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" onclick="window.openPortaDrawer(document.getElementById('tile-porta-<?= (int)$pt['id'] ?>'))" class="px-2.5 py-1 rounded-lg bg-corpBlue-50 hover:bg-corpBlue-100 text-corpBlue-800 font-bold cursor-pointer">
                                            <?= $isStaff ? 'Mapear' : 'Detalhes' ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- MODAL / DRAWER MOBILE-FIRST DE EDIÇÃO INLINE AJAX DA PORTA + UPLOAD DE LAUDO FLUKE -->
<div id="porta-drawer-modal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="bg-white w-full sm:max-w-xl rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="bg-corpBlue-900 text-white px-5 py-4 flex items-center justify-between shrink-0">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-blue-200 font-semibold">Mapeamento de Porta (Multi-PP ↔ Multi-Switch)</p>
                <h3 id="drawer-porta-title" class="text-base font-extrabold font-mono">RK01-PP01-P01</h3>
            </div>
            <button type="button" onclick="window.closePortaDrawer()" class="text-white/80 hover:text-white text-2xl leading-none px-1 cursor-pointer">&times;</button>
        </div>

        <div class="p-5 overflow-y-auto space-y-4 text-xs">
            <div id="drawer-porta-feedback" class="hidden p-3 rounded-xl font-semibold"></div>

            <form id="drawer-porta-form" class="space-y-3">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="porta_id" id="dp_porta_id">

                <!-- Conexão Patch Panel -> Switch -->
                <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2.5">
                    <p class="font-bold text-indigo-950"><i class="fas fa-exchange-alt mr-1"></i> Vínculo com Switch (Patch Cord)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Switch de Destino</label>
                            <select name="switch_id" id="dp_switch_id" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <option value="">-- Sem vínculo (Livre) --</option>
                                <?php foreach ($switches as $sw): ?>
                                    <option value="<?= (int)$sw['id'] ?>" data-max="<?= (int)$sw['qtd_portas'] ?>">
                                        <?= Security::esc($sw['codigo_equipamento']) ?> — <?= Security::esc($sw['modelo'] ?: 'Switch') ?> (<?= (int)$sw['qtd_portas'] ?>p)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Porta do Switch (1..48)</label>
                            <input type="number" name="sw_porta_num" id="dp_sw_porta_num" min="1" max="96" <?= $isStaff ? '' : 'disabled' ?> placeholder="Ex.: 1" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-mono font-bold">
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Cor do Patch Cord</label>
                            <select name="cor_patch_cord" id="dp_cor" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <option value="">Selecione...</option>
                                <?php foreach ($coresPatchCord as $corNome => $corHex): ?>
                                    <option value="<?= Security::esc($corNome) ?>"><?= Security::esc($corNome) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Comprimento</label>
                            <select name="comprimento_patch_cord" id="dp_comp" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                                <option value="">Selecione...</option>
                                <option value="0.5m">0.5m</option>
                                <option value="1.0m">1.0m</option>
                                <option value="1.5m">1.5m</option>
                                <option value="2.0m">2.0m</option>
                                <option value="3.0m">3.0m</option>
                                <option value="5.0m">5.0m</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Ponta Física (Sala, Setor, Dispositivo, VLAN) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Etiqueta do Ponto</label>
                        <input type="text" name="etiqueta_ponto" id="dp_etiqueta" <?= $isStaff ? '' : 'disabled' ?> placeholder="Ex.: PT-01" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">VLAN</label>
                        <input type="text" name="vlan" id="dp_vlan" <?= $isStaff ? '' : 'disabled' ?> placeholder="Ex.: VLAN 10 - Dados" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Ambiente / Sala Destino</label>
                        <input type="text" name="ambiente_destino" id="dp_ambiente" <?= $isStaff ? '' : 'disabled' ?> placeholder="Ex.: Sala de Reunião" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Setor</label>
                        <input type="text" name="setor" id="dp_setor" <?= $isStaff ? '' : 'disabled' ?> placeholder="Ex.: Financeiro" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Tipo de Dispositivo</label>
                        <select name="tipo_dispositivo" id="dp_tipo_disp" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                            <option value="">Selecione...</option>
                            <?php foreach ($tiposDispositivo as $tk => $tl): ?>
                                <option value="<?= $tk ?>"><?= Security::esc($tl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Usuário / Dispositivo Conectado</label>
                        <input type="text" name="dispositivo_conectado" id="dp_disp" <?= $isStaff ? '' : 'disabled' ?> placeholder="Ex.: PC Recepção / AP UniFi / Câmera 01" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Status da Porta</label>
                        <select name="status_porta" id="dp_status_porta" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-bold">
                            <?php foreach ($statusPorta as $sk => $sl): ?>
                                <option value="<?= $sk ?>"><?= Security::esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Status de Teste / Certificação</label>
                        <select name="status_teste" id="dp_status_teste" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white font-bold">
                            <?php foreach ($statusTeste as $tk => $tl): ?>
                                <option value="<?= $tk ?>"><?= Security::esc($tl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Observações</label>
                        <input type="text" name="observacoes" id="dp_obs" <?= $isStaff ? '' : 'disabled' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>

                <?php if ($isStaff): ?>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="window.closePortaDrawer()" class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 font-semibold cursor-pointer">Fechar</button>
                        <button type="submit" id="dp_save_btn" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow cursor-pointer">
                            <i class="fas fa-check mr-1"></i> Salvar Porta (Inline)
                        </button>
                    </div>
                <?php endif; ?>
            </form>

            <!-- Upload / Download do Laudo Fluke PDF da Porta -->
            <div class="pt-3 border-t border-gray-200 space-y-2">
                <div class="flex items-center justify-between">
                    <p class="font-bold text-gray-800"><i class="fas fa-certificate text-emerald-600 mr-1"></i> Laudo de Certificação (PDF Fluke)</p>
                    <a id="dp_laudo_link" href="#" target="_blank" class="hidden text-emerald-700 hover:underline font-bold">
                        <i class="fas fa-file-pdf mr-1"></i> Baixar Laudo Atual
                    </a>
                </div>
                <?php if ($isStaff): ?>
                    <form id="drawer-laudo-form" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="status_teste" value="APROVADO">
                        <input type="file" name="laudo_pdf" accept="application/pdf,.pdf" required class="flex-1 text-xs border border-gray-300 rounded-lg p-1.5 bg-gray-50">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-corpBlue-700 hover:bg-corpBlue-800 text-white font-bold cursor-pointer whitespace-nowrap">
                            <i class="fas fa-upload mr-1"></i> Anexar Laudo PDF
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const baseUrl = <?= Security::jsonForScript(BASE_URL) ?>;
    const coresHex = <?= Security::jsonForScript($coresPatchCord) ?>;

    // Sugere código PP0X / SW0X automaticamente ao trocar o tipo do equipamento
    const eqTipo = document.getElementById('eq_tipo_select');
    const eqCod = document.getElementById('eq_codigo_input');
    if (eqTipo && eqCod) {
        const nextPp = 'PP' + String(<?= count($patchPanels) + 1 ?>).padStart(2, '0');
        const nextSw = 'SW' + String(<?= count($switches) + 1 ?>).padStart(2, '0');
        eqTipo.addEventListener('change', function () {
            eqCod.value = eqTipo.value === 'SWITCH' ? nextSw : nextPp;
        });
    }

    // Busca em tempo real + filtros de status
    let activeStatusFilter = '';
    const searchInput = document.getElementById('rack-port-search');
    function applyPortFilters() {
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        document.querySelectorAll('.port-tile, .port-row').forEach(function (el) {
            const st = el.getAttribute('data-status') || '';
            const blob = el.getAttribute('data-search') || '';
            const matchSt = !activeStatusFilter || st === activeStatusFilter;
            const matchQ = !q || blob.includes(q);
            const ok = matchSt && matchQ;
            if (el.classList.contains('port-tile')) {
                el.style.opacity = ok ? '1' : '0.2';
            } else {
                el.style.display = ok ? '' : 'none';
            }
        });
    }
    if (searchInput) searchInput.addEventListener('input', applyPortFilters);

    document.querySelectorAll('.port-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeStatusFilter = btn.getAttribute('data-status-filter') || '';
            document.querySelectorAll('.port-filter-btn').forEach(b => b.classList.remove('ring-2', 'ring-corpBlue-500'));
            btn.classList.add('ring-2', 'ring-corpBlue-500');
            applyPortFilters();
        });
    });

    // Abrir / fechar Drawer de edição inline AJAX
    window.openPortaDrawer = function (tileEl) {
        if (!tileEl) return;
        const raw = tileEl.getAttribute('data-porta-json');
        if (!raw) return;
        const pt = JSON.parse(raw);

        document.getElementById('drawer-porta-title').textContent = pt.codigo_padrao_pp || (pt.pp_codigo + '-P' + pt.pp_porta_num);
        document.getElementById('dp_porta_id').value = pt.id;
        document.getElementById('dp_switch_id').value = pt.switch_id || '';
        document.getElementById('dp_sw_porta_num').value = pt.sw_porta_num || '';
        document.getElementById('dp_cor').value = pt.cor_patch_cord || '';
        document.getElementById('dp_comp').value = pt.comprimento_patch_cord || '';
        document.getElementById('dp_etiqueta').value = pt.etiqueta_ponto || '';
        document.getElementById('dp_vlan').value = pt.vlan || '';
        document.getElementById('dp_ambiente').value = pt.ambiente_destino || '';
        document.getElementById('dp_setor').value = pt.setor || '';
        document.getElementById('dp_tipo_disp').value = pt.tipo_dispositivo || '';
        document.getElementById('dp_disp').value = pt.dispositivo_conectado || '';
        document.getElementById('dp_status_porta').value = pt.status_porta || 'LIVRE';
        document.getElementById('dp_status_teste').value = pt.status_teste || 'PENDENTE';
        document.getElementById('dp_obs').value = pt.observacoes || '';

        const fb = document.getElementById('drawer-porta-feedback');
        if (fb) fb.className = 'hidden';

        const laudoForm = document.getElementById('drawer-laudo-form');
        if (laudoForm) laudoForm.action = baseUrl + '/m/estrutura-rede/uploadLaudoPorta/' + pt.id;

        const laudoLink = document.getElementById('dp_laudo_link');
        if (laudoLink) {
            if (pt.laudo_url) {
                laudoLink.href = baseUrl + '/m/estrutura-rede/arquivo/laudo/' + pt.id;
                laudoLink.classList.remove('hidden');
            } else {
                laudoLink.classList.add('hidden');
            }
        }

        document.getElementById('porta-drawer-modal').classList.remove('hidden');
    };

    window.closePortaDrawer = function () {
        document.getElementById('porta-drawer-modal').classList.add('hidden');
    };

    function tileColorClasses(stPorta, stTeste) {
        if (stPorta === 'DEFEITO' || stTeste === 'REPROVADO') return 'bg-red-600 text-white border-red-700 hover:bg-red-700';
        if (stPorta === 'ATIVO') return stTeste === 'APROVADO'
            ? 'bg-emerald-600 text-white border-emerald-700 hover:bg-emerald-700 ring-2 ring-emerald-200'
            : 'bg-emerald-500 text-white border-emerald-600 hover:bg-emerald-600';
        if (stPorta === 'RESERVA') return 'bg-amber-400 text-amber-950 border-amber-500 hover:bg-amber-500';
        return 'bg-gray-200 text-gray-700 border-gray-300 hover:bg-gray-300';
    }

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    // Submit AJAX inline (sem recarregar a página!)
    const form = document.getElementById('drawer-porta-form');
    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('dp_save_btn');
            const fb = document.getElementById('drawer-porta-feedback');
            if (btn) { btn.disabled = true; btn.textContent = 'Salvando...'; }

            try {
                const resp = await fetch(baseUrl + '/m/estrutura-rede/salvarPortaAjax', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form)
                });
                const json = await resp.json();
                if (!resp.ok || !json.success) {
                    throw new Error(json.message || 'Falha ao salvar porta.');
                }

                const pt = json.porta;
                const searchBlob = [pt.codigo_padrao_pp, pt.codigo_padrao_sw, pt.etiqueta_ponto, pt.ambiente_destino, pt.setor, pt.dispositivo_conectado, pt.vlan, pt.sw_codigo, pt.cor_patch_cord].join(' ').toLowerCase();

                // Atualiza quadradinho visual no Patch Panel
                const tile = document.getElementById('tile-porta-' + pt.id);
                if (tile) {
                    tile.className = 'port-tile border rounded-lg p-1.5 text-center transition-all cursor-pointer select-none ' + tileColorClasses(pt.status_porta, pt.status_teste);
                    tile.setAttribute('data-status', pt.status_porta);
                    tile.setAttribute('data-search', searchBlob);
                    tile.setAttribute('data-porta-json', JSON.stringify(pt));
                    const pNum = String(pt.pp_porta_num).padStart(2, '0');
                    const swMini = (pt.sw_codigo && pt.sw_porta_num) ? '<div class="text-[8px] font-mono bg-black/20 rounded px-1 mt-0.5 truncate">' + escHtml(pt.sw_codigo) + ':' + pt.sw_porta_num + '</div>' : '';
                    tile.innerHTML = '<div class="font-mono text-[11px] font-extrabold leading-none">P' + pNum + '</div><div class="text-[9px] truncate mt-1 opacity-90">' + escHtml(pt.etiqueta_ponto || '-') + '</div>' + swMini;
                }

                // Atualiza linha na tabela
                const row = document.getElementById('row-porta-' + pt.id);
                if (row) {
                    row.setAttribute('data-status', pt.status_porta);
                    row.setAttribute('data-search', searchBlob);
                    row.querySelector('.cell-etiqueta').textContent = pt.etiqueta_ponto || '—';
                    row.querySelector('.cell-ambiente').textContent = pt.ambiente_destino ? (' — ' + pt.ambiente_destino) : '';
                    row.querySelector('.cell-switch').innerHTML = pt.codigo_padrao_sw
                        ? '<span class="text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded">' + escHtml(pt.codigo_padrao_sw) + '</span>'
                        : '<span class="text-gray-400 font-normal">Não vinculado</span>';
                    row.querySelector('.cell-vlan-disp').innerHTML = (pt.vlan ? '<span class="font-mono text-[11px] bg-gray-100 px-1.5 py-0.5 rounded mr-1">' + escHtml(pt.vlan) + '</span>' : '') + '<span>' + escHtml(pt.dispositivo_conectado || '—') + '</span>';
                    const hex = coresHex[pt.cor_patch_cord || ''];
                    row.querySelector('.cell-cabo').innerHTML = pt.cor_patch_cord
                        ? '<span class="inline-flex items-center gap-1.5">' + (hex ? '<span class="w-2.5 h-2.5 rounded-full border border-gray-300 inline-block" style="background:' + hex + '"></span>' : '') + '<span>' + escHtml(pt.cor_patch_cord + (pt.comprimento_patch_cord ? ' ' + pt.comprimento_patch_cord : '')) + '</span></span>'
                        : '<span class="text-gray-400">—</span>';
                    const badgeCls = pt.status_porta === 'ATIVO' ? 'bg-emerald-100 text-emerald-800' : (pt.status_porta === 'DEFEITO' ? 'bg-red-100 text-red-800' : (pt.status_porta === 'RESERVA' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600'));
                    row.querySelector('.cell-status').innerHTML = '<span class="px-2 py-0.5 rounded-full font-bold text-[10px] ' + badgeCls + '">' + escHtml(pt.status_porta) + '</span><div class="text-[10px] text-gray-500 mt-0.5">' + escHtml(pt.status_teste) + '</div>';
                }

                fb.className = 'p-3 rounded-xl font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800';
                fb.textContent = json.message || 'Porta atualizada com sucesso!';
                setTimeout(window.closePortaDrawer, 450);
            } catch (err) {
                fb.className = 'p-3 rounded-xl font-semibold bg-red-50 border border-red-200 text-red-700';
                fb.textContent = err.message;
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-check mr-1"></i> Salvar Porta (Inline)'; }
            }
        });
    }
})();
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
