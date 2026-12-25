<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;
use app\Services\DocumentSearchService;

$termo     = (string)($termo ?? '');
$resultado = $resultado ?? ['termo' => '', 'digits' => '', 'dossies' => [], 'fornecedores' => [], 'total_itens' => 0];
$dossies   = $resultado['dossies'] ?? [];
$fornecedores = $resultado['fornecedores'] ?? [];

$fmtMoney = static fn($v): string => 'R$ ' . number_format((float)$v, 2, ',', '.');
$fmtDate  = static fn($d): string => !empty($d) ? date('d/m/Y', strtotime((string)$d)) : '—';
$statusBadge = static function (?string $st): string {
    $st = strtolower(trim((string)$st));
    $map = [
        'pago'        => 'bg-emerald-100 text-emerald-800',
        'aprovado'    => 'bg-emerald-100 text-emerald-800',
        'ativo'       => 'bg-emerald-100 text-emerald-800',
        'concluido'   => 'bg-emerald-100 text-emerald-800',
        'finalizado'  => 'bg-emerald-100 text-emerald-800',
        'entregue'    => 'bg-emerald-100 text-emerald-800',
        'pendente'    => 'bg-amber-100 text-amber-800',
        'aberto'      => 'bg-blue-100 text-blue-800',
        'andamento'   => 'bg-blue-100 text-blue-800',
        'em_analise'  => 'bg-purple-100 text-purple-800',
        'em_execucao' => 'bg-indigo-100 text-indigo-800',
        'vencido'     => 'bg-red-100 text-red-800',
        'rejeitado'   => 'bg-red-100 text-red-800',
        'cancelado'   => 'bg-red-100 text-red-800',
        'expirado'    => 'bg-gray-200 text-gray-700',
    ];
    return $map[$st] ?? 'bg-gray-100 text-gray-700';
};
?>

<div class="max-w-7xl mx-auto space-y-5 pb-8">
    <!-- Barra de Pesquisa Principal -->
    <div class="bg-gradient-to-r from-corpBlue-900 via-corpBlue-800 to-corpBlue-700 rounded-2xl shadow-md p-5 md:p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <div>
                <div class="flex items-center gap-2 text-blue-200 text-xs font-semibold uppercase tracking-wider mb-1">
                    <i class="fas fa-id-card"></i>
                    <span>Dossiê 360º do Sistema</span>
                </div>
                <h1 class="text-2xl font-bold">Consulta Completa por CPF / CNPJ</h1>
                <p class="text-blue-100 text-sm mt-0.5">Localize tudo o que existe vinculado a um CPF ou CNPJ: financeiro, contratos, NF, orçamentos, vendas, chamados, OS, projetos, marketing, patrimônio e subcontas.</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/dashboard" class="self-start md:self-center inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors">
                <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
            </a>
        </div>

        <form action="<?= BASE_URL ?>/admin/buscarDocumento" method="GET" class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-gray-400 pointer-events-none">
                    <i class="fas fa-search"></i>
                </span>
                <input
                    type="text"
                    name="doc"
                    value="<?= Security::esc($termo) ?>"
                    autofocus
                    required
                    placeholder="Digite o CPF (000.000.000-00), CNPJ (00.000.000/0001-00), somente números ou Nome/Razão Social..."
                    class="w-full pl-10 pr-4 py-3 rounded-xl text-sm md:text-base text-gray-900 bg-white border border-blue-200 focus:outline-none focus:ring-2 focus:ring-amber-400 shadow-sm"
                >
            </div>
            <div class="flex gap-2 shrink-0">
                <button type="submit" data-no-loading class="flex-1 sm:flex-none px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-corpBlue-900 font-bold text-sm shadow-sm transition-colors cursor-pointer">
                    <i class="fas fa-search mr-1.5"></i> Consultar Tudo
                </button>
                <?php if ($termo !== ''): ?>
                    <a href="<?= BASE_URL ?>/admin/buscarDocumento" class="px-4 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white text-sm font-semibold transition-colors flex items-center">
                        Limpar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($termo === ''): ?>
        <!-- Estado Inicial -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-blue-50 text-corpBlue-600 flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-address-card text-3xl"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-800">Digite um CPF ou CNPJ para iniciar a consulta</h2>
            <p class="text-sm text-gray-500 max-w-xl mx-auto mt-1.5">
                Aceita CPF/CNPJ com ou sem pontuação, busca parcial de dígitos, CPF de funcionário/subconta (traz automaticamente o dossiê completo da empresa titular) ou CNPJ de fornecedor.
            </p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 max-w-2xl mx-auto mt-6 text-xs text-gray-600">
                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100"><i class="fas fa-hand-holding-usd text-emerald-600 mb-1 block text-base"></i>Valores a Receber & Juros</div>
                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100"><i class="fas fa-file-signature text-indigo-600 mb-1 block text-base"></i>Contratos & Notas Fiscais</div>
                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100"><i class="fas fa-headset text-blue-600 mb-1 block text-base"></i>Chamados, OS & Avulsos</div>
                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100"><i class="fas fa-shopping-cart text-purple-600 mb-1 block text-base"></i>Orçamentos, Vendas & Projetos</div>
            </div>
        </div>
    <?php elseif (empty($dossies) && empty($fornecedores)): ?>
        <!-- Sem Resultados -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-search-minus text-2xl"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-800">Nenhum registro encontrado para "<?= Security::esc($termo) ?>"</h2>
            <p class="text-sm text-gray-500 mt-1">Verifique se os dígitos do CPF/CNPJ estão corretos ou tente buscar pelo nome ou razão social.</p>
        </div>
    <?php else: ?>
        <!-- Resumo da Pesquisa -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-sm text-gray-600">
            <div>
                Encontrados
                <strong class="text-gray-900"><?= count($dossies) ?></strong> cadastro(s) de cliente/usuário
                <?php if (!empty($fornecedores)): ?>
                    e <strong class="text-gray-900"><?= count($fornecedores) ?></strong> fornecedor(es)
                <?php endif; ?>
                — total de <strong class="text-corpBlue-700"><?= (int)($resultado['total_itens'] ?? 0) ?></strong> registro(s) vinculado(s).
            </div>
        </div>

        <!-- Dossiês de Clientes Encontrados -->
        <?php foreach ($dossies as $idx => $d): ?>
            <?php
            $cli     = $d['cliente'];
            $cid     = (int)$cli['id'];
            $tot     = $d['totais'];
            $recRes  = $d['recebiveis_resumo'];
            $recList = $d['recebiveis'];
            $panelId = 'dossie-' . $cid . '-' . $idx;
            $tipoPessoa = strtoupper((string)($cli['tipo_pessoa'] ?? (strlen(preg_replace('/\D+/', '', (string)($cli['cpf_cnpj'] ?? ''))) === 14 ? 'PJ' : 'PF')));
            ?>
            <section class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden" data-dossie="<?= $panelId ?>">
                <!-- Cabeçalho do Dossiê -->
                <div class="p-5 md:p-6 bg-slate-50 border-b border-gray-200">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $tipoPessoa === 'PJ' ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-blue-800' ?>">
                                    <?= Security::esc($tipoPessoa) ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-200 text-gray-800 font-mono">
                                    <?= Security::esc($d['documento_formatado'] ?: 'Sem documento') ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= !empty($cli['ativo']) ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' ?>">
                                    <?= !empty($cli['ativo']) ? 'Ativo' : 'Inativo' ?>
                                </span>
                                <span class="text-xs text-gray-500">ID #<?= $cid ?> • Perfil: <?= Security::esc($cli['perfil'] ?? 'cliente') ?></span>
                            </div>

                            <h2 class="text-xl md:text-2xl font-extrabold text-gray-900 break-words">
                                <?= Security::esc($cli['nome'] ?? '') ?>
                            </h2>
                            <?php if (!empty($cli['nome_fantasia'])): ?>
                                <p class="text-sm text-gray-600 font-medium">Nome Fantasia: <?= Security::esc($cli['nome_fantasia']) ?></p>
                            <?php endif; ?>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600 pt-1">
                                <?php if (!empty($cli['email'])): ?>
                                    <span><i class="fas fa-envelope text-gray-400 mr-1"></i><?= Security::esc($cli['email']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($cli['telefone'])): ?>
                                    <span><i class="fas fa-phone text-gray-400 mr-1"></i><?= Security::esc($cli['telefone']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($cli['cidade']) || !empty($cli['estado'])): ?>
                                    <span><i class="fas fa-map-marker-alt text-gray-400 mr-1"></i><?= Security::esc(trim(($cli['cidade'] ?? '') . ' / ' . ($cli['estado'] ?? ''), ' /')) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($cli['inscricao_estadual'])): ?>
                                    <span><i class="fas fa-file-alt text-gray-400 mr-1"></i>IE: <?= Security::esc($cli['inscricao_estadual']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Ações Diretas do Cliente -->
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <a href="<?= BASE_URL ?>/admin/editarCliente/<?= $cid ?>" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-corpBlue-700 hover:bg-corpBlue-800 text-white text-xs font-semibold shadow-sm">
                                <i class="fas fa-user-edit"></i> Cadastro Completo
                            </a>
                            <a href="<?= BASE_URL ?>/admin/contabil?cliente_id=<?= $cid ?>#recebiveis" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                                <i class="fas fa-hand-holding-usd"></i> Financeiro / Baixa
                            </a>
                            <a href="<?= BASE_URL ?>/admin/imprimirInformacoesCliente/<?= $cid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-300 text-xs font-semibold">
                                <i class="fas fa-print"></i> Imprimir
                            </a>
                            <a href="<?= BASE_URL ?>/admin/pdfInformacoesCliente/<?= $cid ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-gray-100 text-red-700 border border-gray-300 text-xs font-semibold">
                                <i class="fas fa-file-pdf"></i> PDF
                            </a>
                        </div>
                    </div>

                    <?php if (!empty($d['subcontas_encontradas'])): ?>
                        <div class="mt-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2">
                            <i class="fas fa-user-tag text-amber-600 mt-0.5"></i>
                            <div>
                                <strong>Subconta / Funcionário localizado na busca:</strong>
                                <?php foreach ($d['subcontas_encontradas'] as $sub): ?>
                                    <span class="inline-block ml-1 px-2 py-0.5 rounded bg-white border border-amber-300 font-semibold">
                                        <?= Security::esc($sub['nome']) ?> (<?= Security::esc(DocumentSearchService::formatDocumento($sub['cpf_cnpj'] ?? '')) ?>)
                                    </span>
                                <?php endforeach; ?>
                                — exibindo o dossiê completo da empresa titular.
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Mini KPIs do Cliente -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mt-5">
                        <div class="bg-white rounded-xl p-3 border border-gray-200">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Em Aberto</p>
                            <p class="text-base font-extrabold <?= ($recRes['qtd_vencido'] ?? 0) > 0 ? 'text-red-600' : 'text-amber-700' ?> mt-0.5">
                                <?= $fmtMoney($recRes['total_pendente'] ?? 0) ?>
                            </p>
                            <p class="text-[11px] text-gray-500"><?= (int)($recRes['qtd_pendente'] ?? 0) ?> pendência(s)<?= ($recRes['qtd_vencido'] ?? 0) > 0 ? ' • ' . (int)$recRes['qtd_vencido'] . ' venc.' : '' ?></p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-gray-200">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Total Pago</p>
                            <p class="text-base font-extrabold text-emerald-700 mt-0.5"><?= $fmtMoney($recRes['total_pago'] ?? 0) ?></p>
                            <p class="text-[11px] text-gray-500"><?= (int)($recRes['qtd_pago'] ?? 0) ?> pagamento(s)</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-gray-200">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Contratos / NF</p>
                            <p class="text-base font-extrabold text-indigo-700 mt-0.5"><?= (int)$tot['contratos'] ?> / <?= (int)$tot['notas'] ?></p>
                            <p class="text-[11px] text-gray-500">Recorrente e fiscais</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-gray-200">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Orç. / Vendas</p>
                            <p class="text-base font-extrabold text-purple-700 mt-0.5"><?= (int)$tot['orcamentos'] ?> / <?= (int)$tot['vendas'] ?></p>
                            <p class="text-[11px] text-gray-500">Comercial e catálogo</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-gray-200">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Chamados / OS</p>
                            <p class="text-base font-extrabold text-blue-700 mt-0.5"><?= (int)$tot['chamados'] ?> / <?= (int)$tot['ordens_servico'] ?></p>
                            <p class="text-[11px] text-gray-500"><?= (int)$tot['avulsos'] ?> serv. avulso(s)</p>
                        </div>
                        <div class="bg-white rounded-xl p-3 border border-gray-200">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Proj. / Patrim.</p>
                            <p class="text-base font-extrabold text-gray-800 mt-0.5"><?= (int)$tot['projetos_software'] + (int)$tot['marketing'] ?> / <?= (int)$tot['patrimonio'] ?></p>
                            <p class="text-[11px] text-gray-500"><?= count($d['subcontas']) ?> subconta(s)</p>
                        </div>
                    </div>
                </div>

                <!-- Abas de Navegação do Dossiê -->
                <?php
                $tabs = [
                    'todos'      => ['label' => 'Visão Completa', 'icon' => 'fa-layer-group', 'count' => (int)$tot['registros_vinculados']],
                    'financeiro' => ['label' => 'Valores a Receber', 'icon' => 'fa-coins', 'count' => count($recList)],
                    'contratos'  => ['label' => 'Contratos & NF', 'icon' => 'fa-file-signature', 'count' => (int)$tot['contratos'] + (int)$tot['notas']],
                    'comercial'  => ['label' => 'Orçamentos & Vendas', 'icon' => 'fa-shopping-cart', 'count' => (int)$tot['orcamentos'] + (int)$tot['vendas']],
                    'suporte'    => ['label' => 'Chamados, OS & Avulsos', 'icon' => 'fa-headset', 'count' => (int)$tot['chamados'] + (int)$tot['ordens_servico'] + (int)$tot['avulsos']],
                    'projetos'   => ['label' => 'Projetos & Marketing', 'icon' => 'fa-rocket', 'count' => (int)$tot['projetos_software'] + (int)$tot['marketing']],
                    'patrimonio' => ['label' => 'Patrimônio, Equipe & Logs', 'icon' => 'fa-desktop', 'count' => (int)$tot['patrimonio'] + count($d['subcontas']) + count($d['notificacoes'])],
                ];
                ?>
                <div class="border-b border-gray-200 bg-white px-4 pt-3 flex flex-wrap gap-1.5" role="tablist">
                    <?php foreach ($tabs as $tKey => $tMeta): ?>
                        <button
                            type="button"
                            data-tab-target="<?= $panelId ?>"
                            data-tab-key="<?= $tKey ?>"
                            class="dossie-tab px-3 py-2 text-xs font-semibold rounded-t-lg border-b-2 transition-colors cursor-pointer <?= $tKey === 'todos' ? 'border-corpBlue-600 text-corpBlue-700 bg-blue-50/60' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-50' ?>"
                        >
                            <i class="fas <?= $tMeta['icon'] ?> mr-1"></i>
                            <?= $tMeta['label'] ?>
                            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] <?= $tMeta['count'] > 0 ? 'bg-gray-200 text-gray-800' : 'bg-gray-100 text-gray-400' ?>">
                                <?= $tMeta['count'] ?>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Conteúdo das Seções do Dossiê -->
                <div class="p-5 md:p-6 space-y-6">

                    <!-- 1. FINANCEIRO / VALORES A RECEBER -->
                    <div class="dossie-section" data-section="financeiro">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                                <i class="fas fa-coins text-emerald-600"></i> Valores a Receber & Cobranças (<?= count($recList) ?>)
                            </h3>
                            <a href="<?= BASE_URL ?>/admin/contabil?cliente_id=<?= $cid ?>#recebiveis" class="text-xs font-semibold text-corpBlue-600 hover:underline">
                                Gerenciar / Dar baixa / Juros <i class="fas fa-external-link-alt ml-1"></i>
                            </a>
                        </div>
                        <?php if (!empty($recList)): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2.5 text-left">Origem</th>
                                            <th class="px-3 py-2.5 text-left">Descrição</th>
                                            <th class="px-3 py-2.5 text-left">Vencimento</th>
                                            <th class="px-3 py-2.5 text-right">Valor</th>
                                            <th class="px-3 py-2.5 text-center">Status</th>
                                            <th class="px-3 py-2.5 text-right">Ação</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($recList as $rec): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2.5 font-semibold text-gray-800 whitespace-nowrap"><?= Security::esc($rec['origem_label'] ?? $rec['origem_grupo'] ?? '') ?></td>
                                                <td class="px-3 py-2.5 text-gray-700">
                                                    <div class="font-medium"><?= Security::esc($rec['titulo_curto'] ?? $rec['descricao'] ?? '') ?></div>
                                                    <?php if (!empty($rec['dias_atraso']) && empty($rec['juros_isentos'])): ?>
                                                        <span class="text-[11px] text-red-600 font-semibold">
                                                            <?= (int)$rec['dias_atraso'] ?> dia(s) atraso • Multa+Juros: <?= $fmtMoney((float)($rec['valor_multa'] ?? 0) + (float)($rec['valor_juros'] ?? 0)) ?>
                                                        </span>
                                                    <?php elseif (!empty($rec['juros_isentos'])): ?>
                                                        <span class="text-[11px] text-indigo-700 font-semibold">Juros isentos por negociação</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-3 py-2.5 whitespace-nowrap text-gray-600"><?= $fmtDate($rec['vencimento'] ?? null) ?></td>
                                                <td class="px-3 py-2.5 whitespace-nowrap text-right font-bold text-gray-900"><?= $fmtMoney($rec['valor'] ?? 0) ?></td>
                                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($rec['status'] ?? '') ?>">
                                                        <?= Security::esc($rec['status_label'] ?? $rec['status'] ?? '') ?>
                                                    </span>
                                                </td>
                                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                                    <?php if (!empty($rec['admin_url'])): ?>
                                                        <a href="<?= BASE_URL . Security::esc($rec['admin_url']) ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                                    <?php else: ?>
                                                        <a href="<?= BASE_URL ?>/admin/contabil?cliente_id=<?= $cid ?>#recebiveis" class="text-corpBlue-600 hover:underline font-semibold">Financeiro</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-400 italic">Nenhum recebível ou cobrança registrado para este cadastro.</p>
                        <?php endif; ?>
                    </div>

                    <!-- 2. CONTRATOS & NOTAS FISCAIS -->
                    <div class="dossie-section space-y-4" data-section="contratos">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                            <i class="fas fa-file-signature text-indigo-600"></i> Contratos (<?= count($d['contratos']) ?>) e Notas Fiscais (<?= count($d['notas']) ?>)
                        </h3>

                        <?php if (!empty($d['contratos'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Contrato</th>
                                            <th class="px-3 py-2 text-left">Objeto</th>
                                            <th class="px-3 py-2 text-left">Vigência / Dia Venc.</th>
                                            <th class="px-3 py-2 text-right">Mensalidade</th>
                                            <th class="px-3 py-2 text-center">Status</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['contratos'] as $ct): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-bold text-gray-800">#<?= (int)$ct['id'] ?></td>
                                                <td class="px-3 py-2 text-gray-700"><?= Security::esc(mb_strimwidth((string)($ct['objeto_contrato'] ?: 'Contrato de Prestação de Serviços'), 0, 80, '…')) ?></td>
                                                <td class="px-3 py-2 whitespace-nowrap text-gray-600">
                                                    <?= $fmtDate($ct['data_inicio'] ?? null) ?> → <?= $fmtDate($ct['data_validade'] ?? null) ?>
                                                    <?php if (!empty($ct['dia_vencimento'])): ?> • Dia <?= (int)$ct['dia_vencimento'] ?><?php endif; ?>
                                                </td>
                                                <td class="px-3 py-2 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($ct['valor_mensal'] ?? 0) ?></td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($ct['status'] ?? 'ativo') ?>"><?= Security::esc(ucfirst((string)($ct['status'] ?? 'ativo'))) ?></span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                                    <a href="<?= BASE_URL ?>/admin/editarContrato/<?= (int)$ct['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Editar</a>
                                                    <a href="<?= BASE_URL ?>/admin/pdfContrato/<?= (int)$ct['id'] ?>" target="_blank" class="text-red-600 hover:underline font-semibold">PDF</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['notas'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Nota Fiscal</th>
                                            <th class="px-3 py-2 text-left">Tipo / Chave</th>
                                            <th class="px-3 py-2 text-left">Emissão</th>
                                            <th class="px-3 py-2 text-right">Valor</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['notas'] as $nf): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-bold text-gray-800">NF <?= Security::esc($nf['numero_nf'] ?? ('#' . $nf['id'])) ?></td>
                                                <td class="px-3 py-2 text-gray-600 font-mono text-[11px]"><?= Security::esc($nf['tipo_nf'] ?? 'NF') ?><?= !empty($nf['chave_acesso']) ? ' • ' . Security::esc($nf['chave_acesso']) : '' ?></td>
                                                <td class="px-3 py-2 whitespace-nowrap text-gray-600"><?= $fmtDate($nf['data_emissao'] ?? null) ?></td>
                                                <td class="px-3 py-2 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($nf['valor'] ?? 0) ?></td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                                    <a href="<?= BASE_URL ?>/admin/editarNota/<?= (int)$nf['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($d['contratos']) && empty($d['notas'])): ?>
                            <p class="text-xs text-gray-400 italic">Nenhum contrato ou nota fiscal vinculado.</p>
                        <?php endif; ?>
                    </div>

                    <!-- 3. ORÇAMENTOS & VENDAS -->
                    <div class="dossie-section space-y-4" data-section="comercial">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                            <i class="fas fa-shopping-cart text-purple-600"></i> Orçamentos (<?= count($d['orcamentos']) ?>) e Vendas (<?= count($d['vendas']) ?>)
                        </h3>

                        <?php if (!empty($d['orcamentos'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Orçamento</th>
                                            <th class="px-3 py-2 text-left">Validade</th>
                                            <th class="px-3 py-2 text-right">Total</th>
                                            <th class="px-3 py-2 text-center">Status</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['orcamentos'] as $orc): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800">#<?= (int)$orc['id'] ?> — <?= Security::esc($orc['titulo'] ?? '') ?></td>
                                                <td class="px-3 py-2 whitespace-nowrap text-gray-600"><?= $fmtDate($orc['data_validade'] ?? null) ?></td>
                                                <td class="px-3 py-2 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($orc['valor_total'] ?? 0) ?></td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($orc['status'] ?? '') ?>"><?= Security::esc(ucfirst((string)($orc['status'] ?? ''))) ?></span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                                    <a href="<?= BASE_URL ?>/admin/editarOrcamento/<?= (int)$orc['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                                    <a href="<?= BASE_URL ?>/admin/pdfOrcamento/<?= (int)$orc['id'] ?>" target="_blank" class="text-red-600 hover:underline font-semibold">PDF</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['vendas'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Venda</th>
                                            <th class="px-3 py-2 text-left">Data</th>
                                            <th class="px-3 py-2 text-right">Total</th>
                                            <th class="px-3 py-2 text-center">Status</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['vendas'] as $vd): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800"><?= Security::esc($vd['codigo_venda'] ?: ('Venda #' . $vd['id'])) ?></td>
                                                <td class="px-3 py-2 whitespace-nowrap text-gray-600"><?= $fmtDate($vd['created_at'] ?? null) ?></td>
                                                <td class="px-3 py-2 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($vd['valor_total'] ?? 0) ?></td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($vd['status'] ?? '') ?>"><?= Security::esc(ucfirst(str_replace('_', ' ', (string)($vd['status'] ?? '')))) ?></span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                                    <a href="<?= BASE_URL ?>/m/vendas/ver/<?= (int)$vd['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Ver</a>
                                                    <a href="<?= BASE_URL ?>/m/vendas/pdf/<?= (int)$vd['id'] ?>" target="_blank" class="text-red-600 hover:underline font-semibold">PDF</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($d['orcamentos']) && empty($d['vendas'])): ?>
                            <p class="text-xs text-gray-400 italic">Nenhum orçamento ou venda registrado.</p>
                        <?php endif; ?>
                    </div>

                    <!-- 4. CHAMADOS ITSM, OS & SERVIÇOS AVULSOS -->
                    <div class="dossie-section space-y-4" data-section="suporte">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                            <i class="fas fa-headset text-blue-600"></i> Chamados ITSM (<?= count($d['chamados']) ?>), Ordens de Serviço (<?= count($d['ordens_servico']) ?>) e Serviços Avulsos (<?= count($d['avulsos']) ?>)
                        </h3>

                        <?php if (!empty($d['chamados'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Chamado</th>
                                            <th class="px-3 py-2 text-left">Prioridade</th>
                                            <th class="px-3 py-2 text-left">Data</th>
                                            <th class="px-3 py-2 text-center">Status</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['chamados'] as $ch): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800">#<?= (int)$ch['id'] ?> — <?= Security::esc(mb_strimwidth((string)($ch['descricao'] ?? $ch['tipo_servico'] ?? 'Chamado'), 0, 75, '…')) ?></td>
                                                <td class="px-3 py-2 text-gray-600 uppercase"><?= Security::esc($ch['prioridade'] ?? 'normal') ?></td>
                                                <td class="px-3 py-2 whitespace-nowrap text-gray-600"><?= $fmtDate($ch['created_at'] ?? null) ?></td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($ch['status'] ?? '') ?>"><?= Security::esc(ucfirst(str_replace('_', ' ', (string)($ch['status'] ?? '')))) ?></span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                                    <a href="<?= BASE_URL ?>/admin/editarChamado/<?= (int)$ch['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                                    <a href="<?= BASE_URL ?>/admin/pdfChamado/<?= (int)$ch['id'] ?>" target="_blank" class="text-red-600 hover:underline font-semibold">PDF</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['ordens_servico'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">OS</th>
                                            <th class="px-3 py-2 text-left">Equipamento / Serviço</th>
                                            <th class="px-3 py-2 text-right">Total</th>
                                            <th class="px-3 py-2 text-center">Status</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['ordens_servico'] as $os): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-bold text-gray-800"><?= Security::esc($os['codigo_os'] ?: ('OS #' . $os['id'])) ?></td>
                                                <td class="px-3 py-2 text-gray-700"><?= Security::esc(trim(($os['tipo_equipamento'] ?? '') . ' ' . ($os['marca'] ?? '') . ' ' . ($os['modelo'] ?? ''))) ?></td>
                                                <td class="px-3 py-2 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($os['valor_total'] ?? 0) ?></td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($os['status'] ?? '') ?>"><?= Security::esc(ucfirst(str_replace('_', ' ', (string)($os['status'] ?? '')))) ?></span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                                    <a href="<?= BASE_URL ?>/m/assistencia-tecnica/ver/<?= (int)$os['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir OS</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['avulsos'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Serviço Avulso</th>
                                            <th class="px-3 py-2 text-left">Data</th>
                                            <th class="px-3 py-2 text-right">Valor</th>
                                            <th class="px-3 py-2 text-center">Status</th>
                                            <th class="px-3 py-2 text-right">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['avulsos'] as $av): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800">#<?= (int)$av['id'] ?> — <?= Security::esc(mb_strimwidth((string)($av['descricao'] ?? ''), 0, 80, '…')) ?></td>
                                                <td class="px-3 py-2 whitespace-nowrap text-gray-600"><?= $fmtDate($av['data_servico'] ?? null) ?></td>
                                                <td class="px-3 py-2 text-right font-bold text-gray-900 whitespace-nowrap"><?= $fmtMoney($av['valor'] ?? 0) ?></td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($av['status'] ?? '') ?>"><?= Security::esc(ucfirst((string)($av['status'] ?? ''))) ?></span>
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                                    <a href="<?= BASE_URL ?>/admin/editarServicoAvulso/<?= (int)$av['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Editar</a>
                                                    <a href="<?= BASE_URL ?>/admin/pdfServicoAvulso/<?= (int)$av['id'] ?>" target="_blank" class="text-red-600 hover:underline font-semibold">PDF</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($d['chamados']) && empty($d['ordens_servico']) && empty($d['avulsos'])): ?>
                            <p class="text-xs text-gray-400 italic">Nenhum chamado, ordem de serviço ou serviço avulso vinculado.</p>
                        <?php endif; ?>
                    </div>

                    <!-- 5. ENGENHARIA DE SOFTWARE, MARKETING DIGITAL & ESTRUTURA DE REDE -->
                    <div class="dossie-section space-y-4" data-section="projetos">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                            <i class="fas fa-rocket text-orange-600"></i> Engenharia de Software (<?= count($d['projetos_software']) ?>), Marketing (<?= count($d['marketing']) ?>) e Estrutura de Rede (<?= count($d['estrutura_rede'] ?? []) ?>)
                        </h3>

                        <?php if (!empty($d['estrutura_rede'])): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($d['estrutura_rede'] as $rede): ?>
                                    <div class="p-3.5 rounded-xl border border-indigo-200 bg-indigo-50/50 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-gray-900 truncate">
                                                <i class="fas fa-network-wired text-indigo-600 mr-1"></i><?= Security::esc($rede['codigo_projeto'] . ' — ' . $rede['titulo']) ?>
                                            </p>
                                            <p class="text-xs text-gray-600 mt-0.5">Total: <strong><?= $fmtMoney($rede['total_geral'] ?? 0) ?></strong> • <?= Security::esc($rede['status'] ?? '') ?></p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0 text-xs">
                                            <a href="<?= BASE_URL ?>/m/estrutura-rede/racks/<?= (int)$rede['id'] ?>" class="text-indigo-700 hover:underline font-bold">Racks</a>
                                            <a href="<?= BASE_URL ?>/m/estrutura-rede/ver/<?= (int)$rede['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['projetos_software'])): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($d['projetos_software'] as $proj): ?>
                                    <div class="p-3.5 rounded-xl border border-gray-200 bg-gray-50/70 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-gray-800 truncate"><?= Security::esc($proj['nome_projeto'] ?? ('Projeto #' . $proj['id'])) ?></p>
                                            <p class="text-xs text-gray-500 mt-0.5">Início: <?= $fmtDate($proj['data_inicio'] ?? null) ?> • Prev.: <?= $fmtDate($proj['data_previsao_fim'] ?? null) ?></p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0 text-xs">
                                            <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($proj['status'] ?? '') ?>"><?= Security::esc(ucfirst(str_replace('_', ' ', (string)($proj['status'] ?? '')))) ?></span>
                                            <a href="<?= BASE_URL ?>/admin/editarProjeto/<?= (int)$proj['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['marketing'])): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($d['marketing'] as $mkt): ?>
                                    <div class="p-3.5 rounded-xl border border-gray-200 bg-gray-50/70 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-gray-800 truncate"><?= Security::esc($mkt['titulo'] ?? ('Marketing #' . $mkt['id'])) ?></p>
                                            <p class="text-xs text-gray-500 mt-0.5">Valor: <strong><?= $fmtMoney($mkt['valor'] ?? 0) ?></strong> • <?= Security::esc($mkt['tipo_cobranca'] ?? '') ?></p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0 text-xs">
                                            <span class="px-2 py-0.5 rounded-full font-semibold <?= $statusBadge($mkt['status'] ?? '') ?>"><?= Security::esc(ucfirst(str_replace('_', ' ', (string)($mkt['status'] ?? '')))) ?></span>
                                            <a href="<?= BASE_URL ?>/m/marketing/ver/<?= (int)$mkt['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Abrir</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($d['projetos_software']) && empty($d['marketing']) && empty($d['estrutura_rede'])): ?>
                            <p class="text-xs text-gray-400 italic">Nenhum projeto de software, marketing ou estrutura de rede vinculado.</p>
                        <?php endif; ?>
                    </div>

                    <!-- 6. PATRIMÔNIO, SUBCONTAS / EQUIPE & NOTIFICAÇÕES -->
                    <div class="dossie-section space-y-4" data-section="patrimonio">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                            <i class="fas fa-desktop text-slate-600"></i> Patrimônio (<?= count($d['patrimonio']) ?>), Subcontas (<?= count($d['subcontas']) ?>) e Notificações (<?= count($d['notificacoes']) ?>)
                        </h3>

                        <?php if (!empty($d['patrimonio'])): ?>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Equipamento / Tag</th>
                                            <th class="px-3 py-2 text-left">Marca / Modelo</th>
                                            <th class="px-3 py-2 text-left">Nº Série</th>
                                            <th class="px-3 py-2 text-left">Setor / Fornecedor</th>
                                            <th class="px-3 py-2 text-right">Ação</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <?php foreach ($d['patrimonio'] as $at): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800"><?= Security::esc($at['nome_equipamento'] ?? '') ?><?= !empty($at['tag_patrimonio']) ? ' (' . Security::esc($at['tag_patrimonio']) . ')' : '' ?></td>
                                                <td class="px-3 py-2 text-gray-600"><?= Security::esc(trim(($at['marca'] ?? '') . ' ' . ($at['modelo'] ?? ''))) ?: '—' ?></td>
                                                <td class="px-3 py-2 font-mono text-gray-600"><?= Security::esc($at['numero_serie'] ?? '—') ?></td>
                                                <td class="px-3 py-2 text-gray-600"><?= Security::esc(trim(($at['localizacao_setor'] ?? '') . (!empty($at['fornecedor_nome']) ? ' • ' . $at['fornecedor_nome'] : ''), ' •')) ?: '—' ?></td>
                                                <td class="px-3 py-2 text-right"><a href="<?= BASE_URL ?>/admin/editarAtivo/<?= (int)$at['id'] ?>" class="text-corpBlue-600 hover:underline font-semibold">Editar</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['subcontas'])): ?>
                            <div>
                                <p class="text-xs font-bold text-gray-700 mb-2">Funcionários / Subcontas Vinculadas</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                    <?php foreach ($d['subcontas'] as $sub): ?>
                                        <div class="p-3 rounded-xl border border-gray-200 bg-gray-50 text-xs">
                                            <p class="font-bold text-gray-800"><?= Security::esc($sub['nome']) ?></p>
                                            <p class="font-mono text-gray-600 mt-0.5"><?= Security::esc(DocumentSearchService::formatDocumento($sub['cpf_cnpj'] ?? '')) ?></p>
                                            <p class="text-gray-500 truncate"><?= Security::esc($sub['email'] ?? '') ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($d['notificacoes'])): ?>
                            <div>
                                <p class="text-xs font-bold text-gray-700 mb-2">Últimas Notificações Enviadas</p>
                                <div class="divide-y divide-gray-100 border border-gray-200 rounded-xl text-xs bg-white">
                                    <?php foreach ($d['notificacoes'] as $nt): ?>
                                        <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-gray-700">
                                                <strong class="uppercase"><?= Security::esc($nt['canal'] ?? '') ?></strong> •
                                                <?= Security::esc($nt['tipo_pendencia'] ?? '') ?> (<?= Security::esc(($nt['entidade_tipo'] ?? '') . ' #' . ($nt['entidade_id'] ?? '')) ?>)
                                            </span>
                                            <span class="text-gray-500">
                                                <?= Security::esc($nt['status'] ?? '') ?> • <?= $fmtDate($nt['enviado_em'] ?? $nt['created_at'] ?? null) ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($d['patrimonio']) && empty($d['subcontas']) && empty($d['notificacoes'])): ?>
                            <p class="text-xs text-gray-400 italic">Nenhum ativo de patrimônio, subconta ou log de notificação vinculado.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>

        <!-- Fornecedores encontrados por CNPJ / Nome -->
        <?php if (!empty($fornecedores)): ?>
            <section class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 md:p-6">
                <h2 class="text-base font-bold text-gray-800 flex items-center gap-2 mb-4">
                    <i class="fas fa-truck text-indigo-600"></i> Fornecedores Encontrados (<?= count($fornecedores) ?>)
                </h2>
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50 text-gray-600 uppercase">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Fornecedor</th>
                                <th class="px-3 py-2.5 text-left">CNPJ</th>
                                <th class="px-3 py-2.5 text-left">Contato</th>
                                <th class="px-3 py-2.5 text-center">Ativos Vinculados</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <?php foreach ($fornecedores as $forn): ?>
                                <tr>
                                    <td class="px-3 py-2.5 font-bold text-gray-800"><?= Security::esc($forn['nome'] ?? '') ?></td>
                                    <td class="px-3 py-2.5 font-mono text-gray-700"><?= Security::esc(DocumentSearchService::formatDocumento($forn['cnpj'] ?? '')) ?></td>
                                    <td class="px-3 py-2.5 text-gray-600"><?= Security::esc(trim(($forn['email'] ?? '') . ' • ' . ($forn['telefone'] ?? ''), ' •')) ?: '—' ?></td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-gray-800"><?= (int)($forn['total_ativos'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.dossie-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-tab-target');
            const key = btn.getAttribute('data-tab-key');
            const container = document.querySelector('[data-dossie="' + target + '"]');
            if (!container) return;

            container.querySelectorAll('.dossie-tab').forEach(function (b) {
                b.classList.remove('border-corpBlue-600', 'text-corpBlue-700', 'bg-blue-50/60');
                b.classList.add('border-transparent', 'text-gray-600');
            });
            btn.classList.add('border-corpBlue-600', 'text-corpBlue-700', 'bg-blue-50/60');
            btn.classList.remove('border-transparent', 'text-gray-600');

            container.querySelectorAll('.dossie-section').forEach(function (sec) {
                const secKey = sec.getAttribute('data-section');
                sec.style.display = (key === 'todos' || key === secKey) ? '' : 'none';
            });
        });
    });
});
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
