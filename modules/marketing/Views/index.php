<?php
use app\Helpers\Security;
use app\Helpers\UI;

$badgeMap = [
    'proposta'          => 'bg-yellow-100 text-yellow-800',
    'ajuste_solicitado' => 'bg-orange-100 text-orange-800',
    'aprovado'          => 'bg-blue-100 text-blue-800',
    'em_andamento'      => 'bg-indigo-100 text-indigo-800',
    'concluido'         => 'bg-green-100 text-green-800',
    'cancelado'         => 'bg-red-100 text-red-800',
];
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Projetos de Marketing Digital</h2>
        <p class="text-sm text-gray-500">Propostas completas com separação entre honorários DevSolutio, verba de plataformas, autorização online e timeline em tempo real.</p>
    </div>
    <?php if ($isAdmin): ?>
        <a href="<?= BASE_URL ?>/m/marketing/novo" class="inline-flex items-center bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-medium transition-colors">
            <i class="fas fa-plus mr-2"></i> Nova Proposta / Projeto
        </a>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Projeto</th>
                    <?php if ($isAdmin): ?>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th>
                    <?php endif; ?>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Pago à DevSolutio</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Pago às Plataformas</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Progresso</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($projetos)): ?>
                    <tr>
                        <td colspan="<?= $isAdmin ? 7 : 6 ?>" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-bullhorn text-3xl text-gray-300 mb-2 block"></i>
                            Nenhum projeto de marketing cadastrado.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($projetos as $p):
                        $total = (int)($p['total_etapas'] ?? 0);
                        $done = (int)($p['etapas_concluidas'] ?? 0);
                        $pct = $total > 0 ? (int)round(($done / $total) * 100) : 0;
                        $badgeClass = $badgeMap[$p['status']] ?? 'bg-gray-100 text-gray-800';
                        $valDev = (float)($p['valor_devsolutio'] ?? 0) > 0 ? (float)$p['valor_devsolutio'] : (float)($p['valor'] ?? 0);
                        $valSetup = (float)($p['valor_setup'] ?? 0);
                        $valPlat = (float)($p['valor_plataformas'] ?? 0);
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-gray-900"><?= Security::esc($p['titulo']) ?></div>
                            <div class="text-xs text-gray-500">Criado em <?= UI::date($p['created_at']) ?></div>
                        </td>
                        <?php if ($isAdmin): ?>
                            <td class="px-5 py-4 text-sm text-gray-700"><?= Security::esc($p['cliente_nome'] ?? '-') ?></td>
                        <?php endif; ?>
                        <td class="px-5 py-4 text-sm">
                            <div class="font-bold text-corpBlue-900"><?= UI::money($valDev) ?> <span class="text-xs font-normal text-gray-500"><?= $p['tipo_cobranca'] === 'mensal' ? '/mês' : 'único' ?></span></div>
                            <?php if ($valSetup > 0): ?>
                                <div class="text-xs text-gray-500">+ Setup <?= UI::money($valSetup) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-4 text-sm">
                            <div class="font-bold text-purple-800"><?= UI::money($valPlat) ?></div>
                            <div class="text-xs text-gray-500"><?= (int)($p['total_plataformas'] ?? 0) ?> plataforma(s)</div>
                        </td>
                        <td class="px-5 py-4 w-36">
                            <div class="flex items-center justify-between text-xs text-gray-600 mb-1">
                                <span><?= $done ?>/<?= $total ?></span>
                                <span class="font-semibold"><?= $pct ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-corpBlue-600 h-2 rounded-full" style="width: <?= $pct ?>%"></div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full <?= $badgeClass ?>">
                                <?= Security::esc($statusLabels[$p['status']] ?? $p['status']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right text-sm font-medium whitespace-nowrap space-x-2">
                            <a href="<?= BASE_URL ?>/m/marketing/ver/<?= (int)$p['id'] ?>" class="px-2.5 py-1 rounded bg-corpBlue-50 text-corpBlue-700 hover:bg-corpBlue-100 text-xs font-semibold">
                                <i class="fas fa-eye mr-1"></i> <?= !$isAdmin && in_array($p['status'], ['proposta', 'ajuste_solicitado'], true) ? 'Ler e Autorizar' : 'Abrir' ?>
                            </a>
                            <a href="<?= BASE_URL ?>/m/marketing/imprimir/<?= (int)$p['id'] ?>" target="_blank" class="px-2 py-1 rounded bg-gray-100 text-gray-700 hover:bg-gray-200 text-xs font-semibold" title="Imprimir A4">
                                <i class="fas fa-print"></i>
                            </a>
                            <a href="<?= BASE_URL ?>/m/marketing/pdf/<?= (int)$p['id'] ?>" class="px-2 py-1 rounded bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold" title="Baixar PDF">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                            <?php if ($isAdmin): ?>
                                <a href="<?= BASE_URL ?>/m/marketing/editar/<?= (int)$p['id'] ?>" class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold" title="Editar proposta">
                                    <i class="fas fa-edit"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
