<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';

$recebiveis = $recebiveis ?? [];
$resumo = $recebiveisResumo ?? [
    'total_pendente' => 0, 'qtd_pendente' => 0,
    'total_vencido'  => 0, 'qtd_vencido'  => 0,
    'total_pago'     => 0, 'qtd_pago'     => 0,
    'por_origem'     => [],
];
$filtros = $filtros ?? ['status' => 'pendente', 'origem' => '', 'cliente_id' => null, 'busca' => ''];
$clientes = $clientes ?? [];
$plataformasBaixa = $plataformasBaixa ?? [];
$csrf = Security::esc($csrf_token ?? '');

$origemBadges = [
    'contrato'  => 'bg-indigo-100 text-indigo-800',
    'orcamento' => 'bg-amber-100 text-amber-800',
    'venda'     => 'bg-emerald-100 text-emerald-800',
    'avulso'    => 'bg-sky-100 text-sky-800',
    'os'        => 'bg-slate-200 text-slate-800',
    'marketing' => 'bg-purple-100 text-purple-800',
    'cobranca'  => 'bg-blue-100 text-blue-800',
    'contabil'  => 'bg-gray-100 text-gray-800',
];
$statusBadges = [
    'pendente'   => 'bg-amber-100 text-amber-800',
    'vencido'    => 'bg-red-100 text-red-800',
    'em_analise' => 'bg-blue-100 text-blue-800',
    'rejeitado'  => 'bg-rose-100 text-rose-800',
    'pago'       => 'bg-green-100 text-green-800',
];
?>

<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Gestão Financeira — Valores a Receber &amp; Balanço</h2>
        <p class="text-sm text-gray-500">Central unificada de todos os valores a receber da DevSolutio (contratos, orçamentos, vendas, serviços avulsos, OS, marketing e lançamentos) com baixa manual para pagamentos recebidos em outras plataformas.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/admin/financeiro" class="px-3 py-2 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
            <i class="fas fa-file-signature mr-1"></i> Contratos e NF
        </a>
        <a href="<?= BASE_URL ?>/admin/orcamentos" class="px-3 py-2 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 text-xs font-semibold">
            <i class="fas fa-hand-holding-usd mr-1"></i> Orçamentos
        </a>
        <a href="<?= BASE_URL ?>/m/vendas" class="px-3 py-2 rounded-lg bg-emerald-50 text-emerald-800 hover:bg-emerald-100 text-xs font-semibold">
            <i class="fas fa-shopping-cart mr-1"></i> Vendas
        </a>
        <a href="<?= BASE_URL ?>/admin/servicosAvulsos" class="px-3 py-2 rounded-lg bg-sky-50 text-sky-800 hover:bg-sky-100 text-xs font-semibold">
            <i class="fas fa-concierge-bell mr-1"></i> Serviços Avulsos
        </a>
        <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="px-3 py-2 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold">
            <i class="fas fa-laptop-medical mr-1"></i> OS
        </a>
        <a href="<?= BASE_URL ?>/m/pagamentos" class="px-3 py-2 rounded-lg bg-corpBlue-600 text-white hover:bg-corpBlue-700 text-xs font-semibold shadow-sm">
            <i class="fas fa-credit-card mr-1"></i> Pagamentos MP
        </a>
    </div>
</div>

<!-- Cards Resumo Financeiro -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500">
        <p class="text-xs uppercase font-semibold text-gray-500">Valores a Receber (Em Aberto)</p>
        <p class="text-2xl font-extrabold text-amber-700 mt-1">R$ <?= number_format((float)$resumo['total_pendente'], 2, ',', '.') ?></p>
        <p class="text-xs text-gray-500 mt-1">
            <strong><?= (int)$resumo['qtd_pendente'] ?></strong> pendência(s)
            <?php if ((int)$resumo['qtd_vencido'] > 0): ?>
                · <span class="text-red-600 font-semibold"><?= (int)$resumo['qtd_vencido'] ?> vencida(s) (R$ <?= number_format((float)$resumo['total_vencido'], 2, ',', '.') ?>)</span>
            <?php endif; ?>
        </p>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500">
        <p class="text-xs uppercase font-semibold text-gray-500">Total de Receitas (Pagas)</p>
        <p class="text-2xl font-extrabold text-green-600 mt-1">R$ <?= number_format((float)($balanco['receitas'] ?? 0), 2, ',', '.') ?></p>
        <p class="text-xs text-gray-500 mt-1">Entradas confirmadas no caixa</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-red-500">
        <p class="text-xs uppercase font-semibold text-gray-500">Total de Despesas (Pagas)</p>
        <p class="text-2xl font-extrabold text-red-600 mt-1">R$ <?= number_format((float)($balanco['despesas'] ?? 0), 2, ',', '.') ?></p>
        <p class="text-xs text-gray-500 mt-1">Saídas registradas no caixa</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 <?= ((float)($balanco['saldo'] ?? 0)) >= 0 ? 'border-corpBlue-600' : 'border-red-600' ?>">
        <p class="text-xs uppercase font-semibold text-gray-500">Saldo Geral (Lucro/Prejuízo)</p>
        <p class="text-2xl font-extrabold <?= ((float)($balanco['saldo'] ?? 0)) >= 0 ? 'text-corpBlue-700' : 'text-red-600' ?> mt-1">
            R$ <?= number_format((float)($balanco['saldo'] ?? 0), 2, ',', '.') ?>
        </p>
        <p class="text-xs text-gray-500 mt-1">Receitas pagas menos despesas pagas</p>
    </div>
</div>

<!-- Resumo por Origem (Chips de Filtro Rápido) -->
<?php if (!empty($resumo['por_origem'])): ?>
<div class="flex flex-wrap gap-2 mb-5">
    <a href="<?= BASE_URL ?>/admin/contabil?status=pendente"
       class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors <?= ($filtros['origem'] === '' && $filtros['status'] === 'pendente') ? 'bg-corpBlue-600 text-white border-corpBlue-600' : 'bg-white text-gray-700 border-gray-200 hover:border-corpBlue-400' ?>">
        Todas as Pendências (<?= (int)$resumo['qtd_pendente'] ?>)
    </a>
    <?php foreach ($resumo['por_origem'] as $origKey => $origInfo): ?>
        <a href="<?= BASE_URL ?>/admin/contabil?status=pendente&origem=<?= urlencode($origKey) ?>"
           class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors <?= $filtros['origem'] === $origKey ? 'bg-corpBlue-600 text-white border-corpBlue-600' : 'bg-white text-gray-700 border-gray-200 hover:border-corpBlue-400' ?>">
            <?= Security::esc($origInfo['label']) ?>: <strong><?= (int)$origInfo['qtd'] ?></strong> (R$ <?= number_format((float)$origInfo['total'], 2, ',', '.') ?>)
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- CENTRAL UNIFICADA DE VALORES A RECEBER -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-200 bg-gray-50 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-hand-holding-usd text-emerald-600 mr-2"></i> Valores a Receber — Todas as Origens</h3>
                <p class="text-xs text-gray-500">Contratos, orçamentos, vendas, serviços avulsos, ordens de serviço, marketing digital, cobranças MP e receitas manuais. Use <strong>Dar Baixa</strong> quando o recebimento ocorrer por outra plataforma.</p>
            </div>
            <span class="text-xs font-semibold text-gray-600 bg-white border border-gray-200 px-3 py-1.5 rounded-lg self-start md:self-auto">
                Exibindo <?= count($recebiveis) ?> registro(s)
            </span>
        </div>

        <form method="GET" action="<?= BASE_URL ?>/admin/contabil" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white font-medium">
                <option value="pendente" <?= $filtros['status'] === 'pendente' ? 'selected' : '' ?>>Em Aberto / A Receber</option>
                <option value="pago" <?= $filtros['status'] === 'pago' ? 'selected' : '' ?>>Pagos / Baixados</option>
                <option value="todos" <?= $filtros['status'] === 'todos' ? 'selected' : '' ?>>Todos os Status</option>
            </select>

            <select name="origem" class="px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white font-medium">
                <option value="">Todas as Origens</option>
                <option value="contrato" <?= $filtros['origem'] === 'contrato' ? 'selected' : '' ?>>Contratos</option>
                <option value="orcamento" <?= $filtros['origem'] === 'orcamento' ? 'selected' : '' ?>>Orçamentos</option>
                <option value="venda" <?= $filtros['origem'] === 'venda' ? 'selected' : '' ?>>Vendas</option>
                <option value="avulso" <?= $filtros['origem'] === 'avulso' ? 'selected' : '' ?>>Serviços Avulsos</option>
                <option value="os" <?= $filtros['origem'] === 'os' ? 'selected' : '' ?>>Ordens de Serviço (OS)</option>
                <option value="marketing" <?= $filtros['origem'] === 'marketing' ? 'selected' : '' ?>>Marketing Digital</option>
                <option value="cobranca" <?= $filtros['origem'] === 'cobranca' ? 'selected' : '' ?>>Cobranças Avulsas</option>
                <option value="contabil" <?= $filtros['origem'] === 'contabil' ? 'selected' : '' ?>>Lançamentos Manuais</option>
            </select>

            <select name="cliente_id" class="px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white font-medium">
                <option value="">Todos os Clientes</option>
                <?php foreach ($clientes as $cl): ?>
                    <option value="<?= (int)$cl['id'] ?>" <?= (int)($filtros['cliente_id'] ?? 0) === (int)$cl['id'] ? 'selected' : '' ?>>
                        <?= Security::esc($cl['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="busca" value="<?= Security::esc($filtros['busca'] ?? '') ?>" placeholder="Buscar cliente, código ou descrição..."
                   class="px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white">

            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-corpBlue-600 hover:bg-corpBlue-700 text-white px-3 py-2 rounded-lg text-xs font-bold shadow-sm">
                    <i class="fas fa-filter mr-1"></i> Filtrar
                </button>
                <a href="<?= BASE_URL ?>/admin/contabil" class="px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold">
                    Limpar
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-white">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Origem</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Referência / Descrição</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vencimento</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Valor</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações / Baixa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                <?php if (empty($recebiveis)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-check-circle text-3xl text-emerald-400 mb-2 block"></i>
                            Nenhum valor encontrado para os filtros selecionados.
                        </td>
                    </tr>
                <?php else: foreach ($recebiveis as $rec):
                    $origCls = $origemBadges[$rec['origem_grupo']] ?? 'bg-gray-100 text-gray-800';
                    $stCls = $statusBadges[$rec['status']] ?? 'bg-gray-100 text-gray-700';
                    $vencFmt = !empty($rec['vencimento']) ? date('d/m/Y', strtotime((string)$rec['vencimento'])) : '-';
                    $valorFmt = 'R$ ' . number_format((float)$rec['valor'], 2, ',', '.');
                ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $origCls ?>">
                                <?= Security::esc($rec['origem_label']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 max-w-md">
                            <div class="font-semibold text-gray-900 break-words"><?= Security::esc($rec['titulo_curto']) ?></div>
                            <?php if (!empty($rec['descricao']) && $rec['descricao'] !== $rec['titulo_curto']): ?>
                                <div class="text-xs text-gray-500 mt-0.5 break-words"><?= Security::esc(mb_substr((string)$rec['descricao'], 0, 140)) ?><?= mb_strlen((string)$rec['descricao']) > 140 ? '…' : '' ?></div>
                            <?php endif; ?>
                            <?php if ($rec['status'] === 'pago' && (!empty($rec['forma_pagamento']) || !empty($rec['baixa_observacao']))): ?>
                                <div class="text-[11px] text-emerald-700 mt-1">
                                    <?php if (!empty($rec['forma_pagamento'])): ?>
                                        <i class="fas fa-university mr-1"></i><strong><?= Security::esc($rec['forma_pagamento']) ?></strong>
                                    <?php endif; ?>
                                    <?php if (!empty($rec['pago_em'])): ?>
                                        · em <?= date('d/m/Y', strtotime((string)$rec['pago_em'])) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($rec['baixa_observacao'])): ?>
                                        · <?= Security::esc($rec['baixa_observacao']) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-gray-700 text-xs font-medium"><?= Security::esc($rec['cliente_nome']) ?></td>
                        <td class="px-4 py-3 whitespace-nowrap text-xs <?= $rec['status'] === 'vencido' ? 'text-red-600 font-bold' : 'text-gray-600' ?>">
                            <?= Security::esc($vencFmt) ?>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right font-extrabold text-gray-900">
                            <?= Security::esc($valorFmt) ?>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $stCls ?>">
                                <?= Security::esc($rec['status_label']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right text-xs space-x-1.5">
                            <a href="<?= BASE_URL . Security::esc($rec['admin_url']) ?>" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold" title="Abrir origem">
                                <i class="fas fa-external-link-alt mr-1"></i> Abrir
                            </a>
                            <?php if (!empty($rec['mp_pagamento_id']) && $rec['status'] !== 'pago'): ?>
                                <a href="<?= BASE_URL ?>/m/pagamentos/pagar/<?= (int)$rec['mp_pagamento_id'] ?>" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold" title="Abrir link de pagamento">
                                    <i class="fas fa-link mr-1"></i> Checkout
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($rec['pode_baixar'])): ?>
                                <button type="button"
                                        onclick="abrirModalBaixa(<?= htmlspecialchars(json_encode([
                                            'entidade'     => $rec['entidade'],
                                            'entidade_id'  => (int)$rec['entidade_id'],
                                            'competencia'  => (string)($rec['competencia'] ?? date('Y-m')),
                                            'titulo'       => $rec['titulo_curto'],
                                            'cliente'      => $rec['cliente_nome'],
                                            'valor'        => $valorFmt,
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-sm">
                                    <i class="fas fa-check-double mr-1"></i> Dar Baixa
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- LANÇAMENTOS MANUAIS E HISTÓRICO CONTÁBIL -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Formulário Rápido de Lançamento -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 h-fit">
        <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Novo Lançamento Manual</h3>
        <form action="<?= BASE_URL ?>/admin/novoLancamentoContabil" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipo *</label>
                    <select name="tipo" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-corpBlue-500 font-bold">
                        <option value="receita" class="text-green-600">Receita (Entrada)</option>
                        <option value="despesa" class="text-red-600">Despesa (Saída)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cliente (Opcional)</label>
                    <select name="cliente_fornecedor_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-corpBlue-500 text-sm">
                        <option value="">Sem vínculo de cliente</option>
                        <?php foreach ($clientes as $cl): ?>
                            <option value="<?= (int)$cl['id'] ?>"><?= Security::esc($cl['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descrição *</label>
                    <input type="text" name="descricao" required placeholder="Ex: Pagamento Hospedagem Servidor" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$) *</label>
                    <input type="text" name="valor" required placeholder="0,00" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Data de Vencimento *</label>
                    <input type="date" name="data_vencimento" required value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Atual</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                        <option value="pendente">Pendente (Não Pago)</option>
                        <option value="pago">Pago / Recebido</option>
                    </select>
                </div>

                <button type="submit" class="w-full bg-corpBlue-600 text-white px-4 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 transition-colors font-semibold mt-2">
                    Registrar Lançamento
                </button>
            </div>
        </form>
    </div>

    <!-- Lista de Lançamentos Contábeis -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b bg-gray-50 flex justify-between items-center">
            <h3 class="font-bold text-gray-800">Histórico de Lançamentos (Entradas &amp; Saídas)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descrição</th>
                        <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                        <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
                        <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($lancamentos)): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">Nenhum lançamento registrado.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($lancamentos as $lanc): ?>
                        <tr id="lancamento-<?= (int)$lanc['id'] ?>">
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-gray-900 break-words"><?= Security::esc($lanc['descricao']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5 space-x-2">
                                    <?php if (!empty($lanc['cliente_nome'])): ?>
                                        <span><i class="fas fa-user mr-1"></i><?= Security::esc($lanc['cliente_nome']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($lanc['ticket_id'])): ?>
                                        <span>Ref. Chamado #<?= (int)$lanc['ticket_id'] ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($lanc['forma_recebimento'])): ?>
                                        <span class="text-emerald-700 font-semibold"><i class="fas fa-check-circle mr-1"></i><?= Security::esc($lanc['forma_recebimento']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($lanc['observacao_baixa'])): ?>
                                    <div class="text-[11px] text-gray-500 italic mt-0.5"><?= Security::esc($lanc['observacao_baixa']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm font-bold whitespace-nowrap <?= $lanc['tipo'] === 'receita' ? 'text-green-600' : 'text-red-600' ?>">
                                <?= $lanc['tipo'] === 'receita' ? '+' : '-' ?> R$ <?= number_format((float)$lanc['valor'], 2, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                <?= date('d/m/Y', strtotime((string)$lanc['data_vencimento'])) ?>
                                <?php if (!empty($lanc['data_pagamento'])): ?>
                                    <div class="text-[11px] text-emerald-700">Pago: <?= date('d/m/Y', strtotime((string)$lanc['data_pagamento'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <form action="<?= BASE_URL ?>/admin/alterarStatusLancamento/<?= (int)$lanc['id'] ?>" method="POST" class="flex items-center">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <select name="status" onchange="this.form.submit()" class="text-xs border-gray-300 rounded focus:ring-corpBlue-500 focus:border-corpBlue-500 <?= $lanc['status'] === 'pago' ? 'bg-green-50 text-green-700' : 'bg-yellow-50 text-yellow-700' ?>">
                                        <option value="pendente" <?= $lanc['status'] === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                                        <option value="pago" <?= $lanc['status'] === 'pago' ? 'selected' : '' ?>>Pago/Recebido</option>
                                        <option value="cancelado" <?= $lanc['status'] === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DE BAIXA MANUAL (RECEBIMENTO POR OUTRA PLATAFORMA) -->
<div id="modal-baixa-recebivel" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="bg-emerald-700 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="text-base font-bold"><i class="fas fa-check-double mr-2"></i> Dar Baixa em Recebimento</h3>
            <button type="button" onclick="fecharModalBaixa()" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/admin/darBaixaRecebivel" method="POST" class="p-5 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="entidade" id="baixa-entidade" value="">
            <input type="hidden" name="entidade_id" id="baixa-entidade-id" value="">
            <input type="hidden" name="competencia" id="baixa-competencia" value="">
            <input type="hidden" name="return_to" value="/admin/contabil">

            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1">
                <div class="font-bold text-emerald-950 text-sm" id="baixa-titulo"></div>
                <div class="text-emerald-800">Cliente: <strong id="baixa-cliente"></strong></div>
                <div class="text-emerald-900 font-extrabold text-base pt-1" id="baixa-valor"></div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Plataforma / Forma de Recebimento *</label>
                <select name="plataforma" id="baixa-plataforma" required onchange="toggleOutraPlataforma(this.value)"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <?php foreach ($plataformasBaixa as $val => $lbl): ?>
                        <option value="<?= Security::esc($val) ?>"><?= Security::esc($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="wrap-plataforma-outro" class="hidden">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Informe qual plataforma / banco</label>
                <input type="text" name="plataforma_outro" id="baixa-plataforma-outro" placeholder="Ex: Nubank, PagSeguro, Asaas, Cora..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Data do Recebimento *</label>
                <input type="date" name="data_pagamento" value="<?= date('Y-m-d') ?>" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Observação / Comprovante / NSU (Opcional)</label>
                <textarea name="observacao" rows="2" placeholder="Ex: PIX recebido na conta PJ Itaú, comprovante #..."
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="fecharModalBaixa()" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-xs font-semibold hover:bg-gray-50">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                    <i class="fas fa-check mr-1"></i> Confirmar Baixa
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalBaixa(item) {
    document.getElementById('baixa-entidade').value = item.entidade || '';
    document.getElementById('baixa-entidade-id').value = item.entidade_id || '';
    document.getElementById('baixa-competencia').value = item.competencia || '';
    document.getElementById('baixa-titulo').textContent = item.titulo || '';
    document.getElementById('baixa-cliente').textContent = item.cliente || '';
    document.getElementById('baixa-valor').textContent = item.valor || '';
    document.getElementById('modal-baixa-recebivel').classList.remove('hidden');
}
function fecharModalBaixa() {
    document.getElementById('modal-baixa-recebivel').classList.add('hidden');
}
function toggleOutraPlataforma(val) {
    const wrap = document.getElementById('wrap-plataforma-outro');
    if (!wrap) return;
    if (val === 'Outra Plataforma') {
        wrap.classList.remove('hidden');
    } else {
        wrap.classList.add('hidden');
    }
}
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
