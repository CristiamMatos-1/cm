<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$projetos = $projetos ?? [];
$filters = $filters ?? ['tipo_projeto' => '', 'status' => '', 'busca' => ''];
$isStaff = !empty($isStaff);
$statusLabels = $statusLabels ?? [];
$tipoLabels = $tipoLabels ?? [];

$fmtMoney = static fn($v): string => 'R$ ' . number_format((float)$v, 2, ',', '.');

$statusBadge = static function (string $st): string {
    $map = [
        'LEVANTAMENTO' => 'bg-slate-100 text-slate-700',
        'ORCAMENTO'    => 'bg-amber-100 text-amber-800',
        'APROVADO'     => 'bg-blue-100 text-blue-800',
        'EM_EXECUCAO'  => 'bg-indigo-100 text-indigo-800',
        'CERTIFICACAO' => 'bg-purple-100 text-purple-800',
        'CONCLUIDO'    => 'bg-emerald-100 text-emerald-800',
        'CANCELADO'    => 'bg-red-100 text-red-700',
    ];
    return $map[$st] ?? 'bg-gray-100 text-gray-700';
};
?>

<div class="max-w-7xl mx-auto space-y-5 pb-8">
    <!-- Cabeçalho -->
    <div class="bg-gradient-to-r from-corpBlue-900 via-corpBlue-800 to-indigo-800 rounded-2xl shadow-md p-5 md:p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="text-xs uppercase tracking-wider font-semibold text-blue-200 flex items-center gap-2 mb-1">
                    <i class="fas fa-network-wired"></i>
                    <span>Cabeamento Estruturado & As-Built</span>
                </div>
                <h1 class="text-2xl font-bold">Estrutura de Rede</h1>
                <p class="text-sm text-blue-100 mt-0.5">
                    <?= $isStaff
                        ? 'Gestão ponta a ponta: catálogo técnico/kits, levantamento de campo, diagnóstico, topologia, racks, mapa de portas e Data Book.'
                        : 'Acompanhe seus projetos de rede, propostas técnicas, mapa de portas em tempo real e Data Book As-Built.' ?>
                </p>
            </div>
            <?php if ($isStaff): ?>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/catalogo" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition-colors">
                        <i class="fas fa-boxes"></i> Catálogo & Kits
                    </a>
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/novo" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-corpBlue-900 text-xs font-extrabold shadow transition-colors">
                        <i class="fas fa-plus"></i> Novo Projeto / OS de Rede
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filtros -->
    <form method="GET" action="<?= BASE_URL ?>/m/estrutura-rede" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div>
            <label class="block font-semibold text-gray-600 mb-1">Buscar</label>
            <input type="text" name="q" value="<?= Security::esc($filters['busca'] ?? '') ?>" placeholder="Código, título, cliente ou CNPJ..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500 outline-none">
        </div>
        <div>
            <label class="block font-semibold text-gray-600 mb-1">Modalidade</label>
            <select name="tipo" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                <option value="">Todas as modalidades</option>
                <?php foreach ($tipoLabels as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= ($filters['tipo_projeto'] ?? '') === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-gray-600 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                <option value="">Todos os status</option>
                <?php foreach ($statusLabels as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" data-no-loading class="flex-1 px-4 py-2 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold cursor-pointer">
                <i class="fas fa-filter mr-1"></i> Filtrar
            </button>
            <a href="<?= BASE_URL ?>/m/estrutura-rede" class="px-3 py-2 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50 font-semibold">Limpar</a>
        </div>
    </form>

    <!-- Lista de Projetos -->
    <?php if (empty($projetos)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-10 text-center">
            <div class="w-16 h-16 rounded-2xl bg-blue-50 text-corpBlue-600 flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-network-wired text-3xl"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-800">Nenhum projeto de Estrutura de Rede encontrado</h2>
            <p class="text-sm text-gray-500 max-w-lg mx-auto mt-1">
                <?= $isStaff
                    ? 'Cadastre seus insumos/kits no Catálogo Técnico e crie o primeiro projeto de Cabeamento Estruturado ou Diagnóstico de Rede.'
                    : 'Ainda não há projetos de estrutura de rede vinculados à sua conta.' ?>
            </p>
            <?php if ($isStaff): ?>
                <div class="flex flex-wrap justify-center gap-3 mt-5">
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/catalogo" class="px-4 py-2 rounded-lg border border-corpBlue-200 bg-blue-50 text-corpBlue-800 text-xs font-bold hover:bg-blue-100">
                        <i class="fas fa-boxes mr-1"></i> Abrir Catálogo & Kits
                    </a>
                    <a href="<?= BASE_URL ?>/m/estrutura-rede/novo" class="px-4 py-2 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-bold shadow">
                        <i class="fas fa-plus mr-1"></i> Criar Primeiro Projeto
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <?php foreach ($projetos as $p): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 hover:shadow-md transition-all flex flex-col justify-between overflow-hidden">
                    <div class="p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-corpBlue-700 bg-blue-50 px-2.5 py-0.5 rounded-full">
                                <?= Security::esc($p['codigo_projeto']) ?>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $statusBadge((string)$p['status']) ?>">
                                <?= Security::esc($statusLabels[$p['status']] ?? $p['status']) ?>
                            </span>
                        </div>

                        <div>
                            <h3 class="text-base font-bold text-gray-900 leading-snug"><?= Security::esc($p['titulo']) ?></h3>
                            <p class="text-xs text-gray-600 mt-1">
                                <i class="fas fa-building text-gray-400 mr-1"></i>
                                <strong><?= Security::esc($p['cliente_nome']) ?></strong>
                                <?php if (!empty($p['codigo_os'])): ?>
                                    • <span class="text-indigo-700 font-semibold"><?= Security::esc($p['codigo_os']) ?></span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-medium">
                                <i class="fas <?= $p['tipo_projeto'] === 'MANUTENCAO_DIAGNOSTICO' ? 'fa-stethoscope text-amber-600' : 'fa-project-diagram text-blue-600' ?> mr-1"></i>
                                <?= $p['tipo_projeto'] === 'MANUTENCAO_DIAGNOSTICO' ? 'Diagnóstico / Manutenção' : 'Nova Estrutura' ?>
                            </span>
                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700">
                                <i class="fas fa-server text-gray-500 mr-1"></i><?= (int)$p['qtd_racks'] ?> rack(s)
                            </span>
                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700">
                                <i class="fas fa-ethernet text-emerald-600 mr-1"></i><?= (int)$p['qtd_portas_ativas'] ?> ativa(s)
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                            <div class="bg-blue-50/60 rounded-lg p-2">
                                <span class="block text-[10px] uppercase font-semibold text-blue-700">Materiais</span>
                                <span class="text-xs font-bold text-gray-900"><?= $fmtMoney($p['total_materiais']) ?></span>
                            </div>
                            <div class="bg-emerald-50/60 rounded-lg p-2">
                                <span class="block text-[10px] uppercase font-semibold text-emerald-700">Serviços</span>
                                <span class="text-xs font-bold text-gray-900"><?= $fmtMoney($p['total_servicos']) ?></span>
                            </div>
                            <div class="bg-slate-100 rounded-lg p-2">
                                <span class="block text-[10px] uppercase font-semibold text-slate-600">Total</span>
                                <span class="text-xs font-extrabold text-corpBlue-900"><?= $fmtMoney($p['total_geral']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2 text-xs">
                        <a href="<?= BASE_URL ?>/m/estrutura-rede/ver/<?= (int)$p['id'] ?>" class="inline-flex items-center gap-1.5 font-bold text-corpBlue-700 hover:text-corpBlue-900">
                            <i class="fas fa-folder-open"></i> Abrir Projeto
                        </a>
                        <div class="flex items-center gap-3">
                            <a href="<?= BASE_URL ?>/m/estrutura-rede/propostaImprimir/<?= (int)$p['id'] ?>" target="_blank" class="text-gray-600 hover:text-corpBlue-700 font-semibold" title="Imprimir Proposta A4">
                                <i class="fas fa-print"></i>
                            </a>
                            <a href="<?= BASE_URL ?>/m/estrutura-rede/propostaPdf/<?= (int)$p['id'] ?>" target="_blank" class="text-red-600 hover:text-red-800 font-semibold" title="Exportar Proposta PDF">
                                <i class="fas fa-file-pdf"></i> PDF
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
