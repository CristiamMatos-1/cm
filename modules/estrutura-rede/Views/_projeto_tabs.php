<?php
use app\Helpers\Security;
use Modules\EstruturaRede\Services\RedeService;

$p = $projeto;
$pid = (int)$p['id'];
$activeSubTab = $activeSubTab ?? 'orcamento';
$contadores = $contadores ?? ['diagnosticos' => 0, 'topologia' => 0, 'racks' => 0, 'portas' => 0, 'fotos' => 0];
$statusLabels = $statusLabels ?? RedeService::STATUS_PROJETO;
$tipoLabels = $tipoLabels ?? RedeService::TIPO_PROJETO;

$subTabs = [
    'orcamento'   => ['href' => '/m/estrutura-rede/ver/' . $pid,         'icon' => 'fa-calculator',      'label' => 'Orçamento & Levantamento'],
    'diagnostico' => ['href' => '/m/estrutura-rede/diagnostico/' . $pid, 'icon' => 'fa-stethoscope',     'label' => 'Diagnóstico (' . (int)$contadores['diagnosticos'] . ')'],
    'topologia'   => ['href' => '/m/estrutura-rede/topologia/' . $pid,   'icon' => 'fa-project-diagram', 'label' => 'Topologia (' . (int)$contadores['topologia'] . ')'],
    'racks'       => ['href' => '/m/estrutura-rede/racks/' . $pid,       'icon' => 'fa-server',          'label' => 'Racks & Portas (' . (int)$contadores['racks'] . ' / ' . (int)$contadores['portas'] . 'p)'],
    'diario'      => ['href' => '/m/estrutura-rede/diario/' . $pid,      'icon' => 'fa-book',            'label' => 'Diário & Data Book (' . (int)$contadores['fotos'] . ')'],
];
?>
<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="<?= BASE_URL ?>/m/estrutura-rede" class="text-corpBlue-600 hover:underline font-semibold">
                    <i class="fas fa-arrow-left mr-1"></i> Projetos de Rede
                </a>
                <span class="text-gray-300">|</span>
                <span class="font-mono font-bold bg-blue-50 text-corpBlue-800 px-2.5 py-0.5 rounded-full"><?= Security::esc($p['codigo_projeto']) ?></span>
                <span class="px-2.5 py-0.5 rounded-full font-bold bg-indigo-100 text-indigo-800"><?= Security::esc($statusLabels[$p['status']] ?? $p['status']) ?></span>
                <span class="px-2.5 py-0.5 rounded-full font-semibold bg-gray-100 text-gray-700"><?= Security::esc($tipoLabels[$p['tipo_projeto']] ?? $p['tipo_projeto']) ?></span>
            </div>
            <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 break-words"><?= Security::esc($p['titulo']) ?></h1>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600">
                <span><i class="fas fa-building text-gray-400 mr-1"></i><strong><?= Security::esc($p['cliente_nome']) ?></strong> (<?= Security::esc($p['cliente_documento'] ?? '-') ?>)</span>
                <?php if (!empty($p['codigo_os'])): ?>
                    <span><i class="fas fa-wrench text-indigo-500 mr-1"></i>OS: <strong><?= Security::esc($p['codigo_os']) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($p['responsavel_nome'])): ?>
                    <span><i class="fas fa-user-cog text-gray-400 mr-1"></i>Resp.: <?= Security::esc($p['responsavel_nome']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="<?= BASE_URL ?>/m/estrutura-rede/propostaPdf/<?= $pid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-gray-100 border border-gray-300 text-gray-800 text-xs font-bold shadow-sm">
                <i class="fas fa-file-invoice-dollar text-corpBlue-600"></i> Proposta PDF
            </a>
            <a href="<?= BASE_URL ?>/m/estrutura-rede/databookImprimir/<?= $pid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-gray-100 border border-gray-300 text-gray-800 text-xs font-bold shadow-sm">
                <i class="fas fa-print text-indigo-600"></i> Imprimir Data Book
            </a>
            <a href="<?= BASE_URL ?>/m/estrutura-rede/databookPdf/<?= $pid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-corpBlue-800 hover:bg-corpBlue-900 text-white text-xs font-bold shadow-sm">
                <i class="fas fa-file-pdf text-amber-300"></i> Data Book As-Built (PDF)
            </a>
        </div>
    </div>

    <nav class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap gap-2 text-xs" aria-label="Submódulos do Projeto">
        <?php foreach ($subTabs as $key => $tab): ?>
            <?php $isActive = ($activeSubTab === $key); ?>
            <a href="<?= BASE_URL . $tab['href'] ?>"
               class="px-3.5 py-2 rounded-xl font-bold transition-colors flex items-center gap-1.5 <?= $isActive ? 'bg-corpBlue-700 text-white shadow-sm' : 'bg-gray-100 hover:bg-gray-200 text-gray-700' ?>">
                <i class="fas <?= $tab['icon'] ?>"></i>
                <span><?= Security::esc($tab['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</div>
