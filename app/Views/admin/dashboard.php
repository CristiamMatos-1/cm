<?php
require_once APP_PATH . '/Views/layout/header.php';

$recResumo = $recebiveisResumo ?? [
    'total_pendente' => 0.0,
    'qtd_pendente'   => 0,
    'total_vencido'  => 0.0,
    'qtd_vencido'    => 0,
    'total_juros'    => 0.0,
    'total_pago'     => 0.0,
    'qtd_pago'       => 0,
];
$ticketsChartFiltrado = array_values(array_filter(
    $ticketsByClient ?? [],
    static fn($row) => (int)($row['quantidade'] ?? 0) > 0
));
$budgetsChartFiltrado = array_values(array_filter(
    $budgetsByStatus ?? [],
    static fn($row) => (int)($row['quantidade'] ?? 0) > 0
));
?>

<div class="max-w-7xl mx-auto space-y-5 pb-6">
    <!-- Cabeçalho + Busca Global 360º por CPF / CNPJ -->
    <div class="bg-gradient-to-r from-corpBlue-900 via-corpBlue-800 to-corpBlue-700 rounded-2xl shadow-md p-5 md:p-6 text-white">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-blue-200 text-xs font-semibold uppercase tracking-wider mb-1">
                    <i class="fas fa-chart-line"></i>
                    <span>Visão Geral • DevSolutio</span>
                </div>
                <h1 class="text-2xl md:text-3xl font-bold tracking-tight">Painel de Controle</h1>
                <p class="text-blue-100 text-sm mt-1">Acompanhe indicadores em tempo real e localize qualquer cliente ou histórico por CPF/CNPJ.</p>
            </div>

            <form action="<?= BASE_URL ?>/admin/buscarDocumento" method="GET" class="w-full lg:w-[460px] shrink-0">
                <label for="dashboard-doc-search" class="block text-xs font-semibold text-blue-100 mb-1.5">
                    <i class="fas fa-search mr-1"></i> Consulta 360º por CPF / CNPJ
                </label>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-3 flex items-center text-gray-400 pointer-events-none">
                            <i class="fas fa-id-card text-sm"></i>
                        </span>
                        <input
                            id="dashboard-doc-search"
                            type="text"
                            name="doc"
                            required
                            placeholder="CPF, CNPJ (com ou sem pontos) ou Nome..."
                            class="w-full pl-9 pr-3 py-2.5 rounded-xl text-sm text-gray-800 bg-white border border-blue-200 focus:outline-none focus:ring-2 focus:ring-amber-400 shadow-sm"
                        >
                    </div>
                    <button
                        type="submit"
                        data-no-loading
                        class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-corpBlue-900 font-bold text-sm shadow-sm transition-colors whitespace-nowrap cursor-pointer"
                    >
                        <i class="fas fa-search mr-1"></i> Buscar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- KPIs Principais (Grid Responsivo Compacto e Clicável) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <!-- Valores a Receber -->
        <a href="<?= BASE_URL ?>/admin/contabil#recebiveis" class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-5 border border-gray-100 border-l-4 border-l-emerald-500 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Valores a Receber</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1 truncate">
                    R$ <?= number_format((float)($recResumo['total_pendente'] ?? 0), 2, ',', '.') ?>
                </p>
                <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">
                        <?= (int)($recResumo['qtd_pendente'] ?? 0) ?> em aberto
                    </span>
                    <?php if ((int)($recResumo['qtd_vencido'] ?? 0) > 0): ?>
                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 font-semibold">
                            <?= (int)$recResumo['qtd_vencido'] ?> vencido(s)
                        </span>
                    <?php else: ?>
                        <span class="text-gray-500">Sem atrasos</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i class="fas fa-hand-holding-usd text-xl"></i>
            </div>
        </a>

        <!-- Chamados ITSM -->
        <a href="<?= BASE_URL ?>/admin/chamados" class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-5 border border-gray-100 border-l-4 border-l-blue-500 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Chamados ITSM</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= (int)($ticketStats['total'] ?? 0) ?></p>
                <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">
                        Abertos: <?= (int)($ticketStats['aberto'] ?? 0) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                        Em análise: <?= (int)($ticketStats['em_analise'] ?? 0) ?>
                    </span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i class="fas fa-headset text-xl"></i>
            </div>
        </a>

        <!-- Orçamentos -->
        <a href="<?= BASE_URL ?>/admin/orcamentos" class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-5 border border-gray-100 border-l-4 border-l-amber-500 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Orçamentos</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= (int)($budgetStats['total'] ?? 0) ?></p>
                <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                        Pendentes: <?= (int)($budgetStats['pendente'] ?? 0) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">
                        Aprovados: <?= (int)($budgetStats['aprovado'] ?? 0) ?>
                    </span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i class="fas fa-file-invoice-dollar text-xl"></i>
            </div>
        </a>

        <!-- Contratos Ativos -->
        <a href="<?= BASE_URL ?>/admin/financeiro" class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-5 border border-gray-100 border-l-4 border-l-indigo-500 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Contratos Mensais</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1 truncate">
                    R$ <?= number_format((float)($contractStats['valor_total_mensal'] ?? 0), 2, ',', '.') ?>
                </p>
                <p class="text-xs text-gray-500 mt-2">
                    <strong class="text-indigo-700"><?= (int)($contractStats['total'] ?? 0) ?></strong> contrato(s) •
                    Anual est.: R$ <?= number_format((float)($contractStats['valor_total_mensal'] ?? 0) * 12, 2, ',', '.') ?>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i class="fas fa-file-signature text-xl"></i>
            </div>
        </a>

        <!-- Serviços Avulsos -->
        <a href="<?= BASE_URL ?>/admin/servicosAvulsos" class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-5 border border-gray-100 border-l-4 border-l-purple-500 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Serviços Avulsos</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= (int)($avulsoStats['total'] ?? 0) ?></p>
                <p class="text-xs text-gray-500 mt-2">
                    Concluídos: <span class="font-semibold text-purple-700">R$ <?= number_format((float)($avulsoStats['valor_concluido'] ?? 0), 2, ',', '.') ?></span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i class="fas fa-concierge-bell text-xl"></i>
            </div>
        </a>

        <!-- Clientes Cadastrados -->
        <a href="<?= BASE_URL ?>/admin/clientes" class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-5 border border-gray-100 border-l-4 border-l-orange-500 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Clientes Cadastrados</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= (int)($clientCount ?? 0) ?></p>
                <p class="text-xs text-gray-500 mt-2">Base PF / PJ e subcontas</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <i class="fas fa-users text-xl"></i>
            </div>
        </a>
    </div>

    <!-- Resumo Financeiro + Gráfico Status dos Orçamentos -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-wallet text-corpBlue-600"></i> Resumo Financeiro
                    </h2>
                    <a href="<?= BASE_URL ?>/admin/contabil" class="text-xs font-semibold text-corpBlue-600 hover:underline">
                        Abrir Gestão <i class="fas fa-arrow-right ml-0.5"></i>
                    </a>
                </div>
                <div class="divide-y divide-gray-100 text-sm">
                    <div class="py-3 flex items-center justify-between gap-2">
                        <span class="text-gray-600">Orçamentos Aprovados</span>
                        <span class="font-bold text-emerald-600 text-base">R$ <?= number_format((float)($financialSummary['budgets_aprovados'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-2">
                        <span class="text-gray-600">Notas Fiscais Emitidas</span>
                        <span class="font-bold text-blue-600 text-base">R$ <?= number_format((float)($financialSummary['notas_fiscais_total'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-2">
                        <span class="text-gray-600">Serviços Avulsos Concluídos</span>
                        <span class="font-bold text-purple-600 text-base">R$ <?= number_format((float)($financialSummary['servicos_avulsos_concluidos'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-2">
                        <span class="text-gray-600">Total Recebido (Baixado)</span>
                        <span class="font-bold text-teal-700 text-base">R$ <?= number_format((float)($recResumo['total_pago'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                    <div class="pt-3 flex items-center justify-between gap-2">
                        <span class="font-bold text-gray-800">Receita Mensal Recorrente</span>
                        <span class="font-extrabold text-orange-600 text-lg">R$ <?= number_format((float)($financialSummary['contratos_mensais'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico Status dos Orçamentos (Container com altura fixa absoluta para evitar rolagem infinita do Chart.js) -->
        <div class="lg:col-span-7 bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-chart-pie text-amber-500"></i> Status dos Orçamentos
                </h2>
                <span class="text-xs text-gray-500"><?= (int)($budgetStats['total'] ?? 0) ?> total</span>
            </div>
            <?php if (!empty($budgetsChartFiltrado)): ?>
                <div class="relative h-64 w-full overflow-hidden">
                    <canvas id="budgetChart"></canvas>
                </div>
            <?php else: ?>
                <div class="h-64 flex flex-col items-center justify-center text-gray-400 text-sm bg-gray-50 rounded-xl border border-dashed border-gray-200">
                    <i class="fas fa-chart-pie text-3xl mb-2 opacity-40"></i>
                    <p>Nenhum orçamento cadastrado ainda.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Gráfico Chamados por Cliente + Atalhos Rápidos -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-chart-bar text-blue-600"></i> Chamados por Cliente (Top 10)
                </h2>
                <a href="<?= BASE_URL ?>/admin/chamados" class="text-xs font-semibold text-corpBlue-600 hover:underline">Ver fila</a>
            </div>
            <?php if (!empty($ticketsChartFiltrado)): ?>
                <div class="relative h-64 w-full overflow-hidden">
                    <canvas id="ticketsChart"></canvas>
                </div>
            <?php else: ?>
                <div class="h-64 flex flex-col items-center justify-center text-gray-400 text-sm bg-gray-50 rounded-xl border border-dashed border-gray-200">
                    <i class="fas fa-ticket-alt text-3xl mb-2 opacity-40"></i>
                    <p>Nenhum chamado registrado ainda.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="lg:col-span-4 bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-gray-800 flex items-center gap-2 mb-4">
                    <i class="fas fa-bolt text-amber-500"></i> Ações Rápidas
                </h2>
                <div class="grid grid-cols-1 gap-2.5 text-sm">
                    <a href="<?= BASE_URL ?>/admin/buscarDocumento" class="flex items-center gap-3 p-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-corpBlue-900 font-semibold transition-colors">
                        <i class="fas fa-search w-5 text-center text-corpBlue-600"></i>
                        <span>Consulta 360º por CPF / CNPJ</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/novoChamado" class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-800 font-medium transition-colors">
                        <i class="fas fa-plus-circle w-5 text-center text-blue-600"></i>
                        <span>Abrir Chamado ITSM</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/novoOrcamento" class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-800 font-medium transition-colors">
                        <i class="fas fa-file-invoice-dollar w-5 text-center text-emerald-600"></i>
                        <span>Gerar Novo Orçamento</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/contabil" class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-800 font-medium transition-colors">
                        <i class="fas fa-coins w-5 text-center text-amber-600"></i>
                        <span>Gestão Financeira & Baixas</span>
                    </a>
                    <a href="<?= BASE_URL ?>/m/vendas" class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-800 font-medium transition-colors">
                        <i class="fas fa-shopping-cart w-5 text-center text-purple-600"></i>
                        <span>Vendas & Catálogo</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Atividades Recentes (Altura controlada com rolagem interna limpa) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Aguardando Aprovação -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-800">Aguardando Aprovação</h3>
                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded-full">
                    <?= count($pendingApprovals ?? []) ?>
                </span>
            </div>
            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <?php if (!empty($pendingApprovals)): ?>
                    <?php foreach ($pendingApprovals as $budget): ?>
                        <a href="<?= BASE_URL ?>/admin/editarOrcamento/<?= (int)$budget['id'] ?>" class="block p-3 bg-gray-50 hover:bg-amber-50/70 rounded-lg border-l-4 border-amber-500 transition-colors">
                            <p class="text-sm font-semibold text-gray-800 truncate"><?= \app\Helpers\Security::esc($budget['titulo']) ?></p>
                            <p class="text-xs text-gray-600 mt-0.5 truncate"><?= \app\Helpers\Security::esc($budget['cliente_nome']) ?></p>
                            <div class="flex items-center justify-between mt-1.5 text-xs">
                                <span class="font-bold text-gray-800">R$ <?= number_format((float)$budget['valor_total'], 2, ',', '.') ?></span>
                                <?php if (!empty($budget['data_validade'])): ?>
                                    <span class="<?= strtotime($budget['data_validade']) < time() ? 'text-red-600 font-semibold' : 'text-gray-500' ?>">
                                        Até <?= date('d/m/Y', strtotime($budget['data_validade'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-400 text-sm text-center py-8">Nenhum orçamento pendente</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chamados Recentes -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-800">Chamados Recentes</h3>
                <span class="bg-blue-100 text-blue-800 text-xs font-bold px-2.5 py-0.5 rounded-full">
                    <?= count($recentTickets ?? []) ?>
                </span>
            </div>
            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <?php if (!empty($recentTickets)): ?>
                    <?php
                    $statusColors = [
                        'aberto'         => 'bg-blue-100 text-blue-700',
                        'andamento'      => 'bg-amber-100 text-amber-800',
                        'em_analise'     => 'bg-purple-100 text-purple-700',
                        'em_execucao'    => 'bg-indigo-100 text-indigo-700',
                        'esperando_peca' => 'bg-orange-100 text-orange-800',
                        'finalizado'     => 'bg-emerald-100 text-emerald-700',
                        'rejeitado'      => 'bg-red-100 text-red-700',
                    ];
                    ?>
                    <?php foreach ($recentTickets as $ticket): ?>
                        <?php $tBadge = $statusColors[$ticket['status']] ?? 'bg-gray-100 text-gray-700'; ?>
                        <a href="<?= BASE_URL ?>/admin/editarChamado/<?= (int)$ticket['id'] ?>" class="block p-3 bg-gray-50 hover:bg-blue-50/70 rounded-lg border-l-4 border-blue-500 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-gray-800 truncate">
                                    #<?= (int)$ticket['id'] ?> — <?= \app\Helpers\Security::esc(mb_strimwidth((string)($ticket['descricao'] ?? $ticket['tipo_servico'] ?? 'Chamado'), 0, 48, '…')) ?>
                                </span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full shrink-0 <?= $tBadge ?>">
                                    <?= \app\Helpers\Security::esc(ucfirst(str_replace('_', ' ', (string)$ticket['status']))) ?>
                                </span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 truncate"><?= \app\Helpers\Security::esc($ticket['cliente_nome']) ?></p>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-400 text-sm text-center py-8">Nenhum chamado recente</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Orçamentos Recentes -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-800">Orçamentos Recentes</h3>
                <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-0.5 rounded-full">
                    <?= count($recentBudgets ?? []) ?>
                </span>
            </div>
            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <?php if (!empty($recentBudgets)): ?>
                    <?php
                    $budgetStatusColors = [
                        'pendente'  => 'bg-amber-100 text-amber-800',
                        'aprovado'  => 'bg-emerald-100 text-emerald-700',
                        'rejeitado' => 'bg-red-100 text-red-700',
                        'expirado'  => 'bg-gray-200 text-gray-700',
                    ];
                    ?>
                    <?php foreach ($recentBudgets as $budget): ?>
                        <?php $bBadge = $budgetStatusColors[$budget['status']] ?? 'bg-gray-100 text-gray-700'; ?>
                        <a href="<?= BASE_URL ?>/admin/editarOrcamento/<?= (int)$budget['id'] ?>" class="block p-3 bg-gray-50 hover:bg-emerald-50/70 rounded-lg border-l-4 border-emerald-500 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-gray-800 truncate"><?= \app\Helpers\Security::esc($budget['titulo']) ?></span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full shrink-0 <?= $bBadge ?>">
                                    <?= \app\Helpers\Security::esc(ucfirst(str_replace('_', ' ', (string)$budget['status']))) ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between mt-1 text-xs text-gray-600">
                                <span class="truncate mr-2"><?= \app\Helpers\Security::esc($budget['cliente_nome']) ?></span>
                                <span class="font-bold text-gray-800 shrink-0">R$ <?= number_format((float)$budget['valor_total'], 2, ',', '.') ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-400 text-sm text-center py-8">Nenhum orçamento recente</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const budgetData = <?= \app\Helpers\Security::jsonForScript($budgetsChartFiltrado) ?>;
    const budgetCanvas = document.getElementById('budgetChart');
    if (budgetCanvas && Array.isArray(budgetData) && budgetData.length > 0) {
        const statusLabels = {
            pendente: 'Pendentes',
            aprovado: 'Aprovados',
            rejeitado: 'Rejeitados',
            expirado: 'Expirados'
        };
        const statusColors = {
            pendente: '#F59E0B',
            aprovado: '#10B981',
            rejeitado: '#EF4444',
            expirado: '#9CA3AF'
        };
        new Chart(budgetCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: budgetData.map(b => statusLabels[b.status] || b.status),
                datasets: [{
                    data: budgetData.map(b => Number(b.quantidade) || 0),
                    backgroundColor: budgetData.map(b => statusColors[b.status] || '#3B82F6'),
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 14, font: { size: 12 } }
                    }
                }
            }
        });
    }

    const ticketsData = <?= \app\Helpers\Security::jsonForScript($ticketsChartFiltrado) ?>;
    const ticketsCanvas = document.getElementById('ticketsChart');
    if (ticketsCanvas && Array.isArray(ticketsData) && ticketsData.length > 0) {
        new Chart(ticketsCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ticketsData.map(t => {
                    const n = String(t.nome || '');
                    return n.length > 26 ? n.slice(0, 24) + '…' : n;
                }),
                datasets: [{
                    label: 'Chamados',
                    data: ticketsData.map(t => Number(t.quantidade) || 0),
                    backgroundColor: '#2563EB',
                    borderRadius: 6,
                    maxBarThickness: 22
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    },
                    y: {
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
