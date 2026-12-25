<?php
use app\Helpers\Security;
use app\Helpers\UI;

$badgeColors = [
    'aguardando_analise'   => 'bg-gray-100 text-gray-800',
    'aguardando_aprovacao' => 'bg-yellow-100 text-yellow-800',
    'em_manutencao'        => 'bg-blue-100 text-blue-800',
    'aguardando_peca'      => 'bg-orange-100 text-orange-800',
    'testes_finais'        => 'bg-purple-100 text-purple-800',
    'pronto_retirada'      => 'bg-emerald-100 text-emerald-800',
    'entregue'             => 'bg-green-100 text-green-800',
    'cancelada'            => 'bg-red-100 text-red-800',
];
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Assistência Técnica — Ordens de Serviço</h2>
        <p class="text-sm text-gray-500">Controle de bancada para notebooks e desktops, orçamentos e relatórios técnicos.</p>
    </div>
    <?php if ($isStaff): ?>
        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/m/vendas/catalogo?plataforma=HARDWARE" class="inline-flex items-center bg-purple-600 text-white px-4 py-2 rounded-lg shadow hover:bg-purple-700 text-sm font-medium">
                <i class="fas fa-microchip mr-2"></i> Catálogo de Hardware &amp; NF-e
            </a>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/servicos" class="inline-flex items-center bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 text-sm font-medium">
                <i class="fas fa-tags mr-2"></i> Tabela de Mão de Obra &amp; Preços
            </a>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/nova" class="inline-flex items-center bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-medium">
                <i class="fas fa-plus mr-2"></i> Abrir Nova OS
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($isStaff): ?>
<div class="flex flex-wrap gap-2 mb-5">
    <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $statusFilter === '' ? 'bg-corpBlue-600 text-white' : 'bg-white text-gray-700 border hover:bg-gray-50' ?>">
        Todas
    </a>
    <?php foreach ($statusLabels as $key => $lbl): ?>
        <a href="<?= BASE_URL ?>/m/assistencia-tecnica?status=<?= urlencode($key) ?>" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $statusFilter === $key ? 'bg-corpBlue-600 text-white' : 'bg-white text-gray-700 border hover:bg-gray-50' ?>">
            <?= Security::esc($lbl) ?>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Código OS</th>
                    <?php if ($isStaff): ?>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Cliente</th>
                    <?php endif; ?>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Equipamento</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Valor Total</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Bancada</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($ordens)): ?>
                    <tr>
                        <td colspan="<?= $isStaff ? 6 : 5 ?>" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-laptop-medical text-3xl text-gray-300 mb-2 block"></i>
                            Nenhuma Ordem de Serviço encontrada.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ordens as $os):
                        $color = $badgeColors[$os['status']] ?? 'bg-gray-100 text-gray-800';
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-mono font-bold text-gray-900"><?= Security::esc($os['codigo_os']) ?></div>
                            <div class="text-xs text-gray-500"><?= UI::date($os['created_at'], true) ?></div>
                        </td>
                        <?php if ($isStaff): ?>
                            <td class="px-6 py-4 text-sm text-gray-700"><?= Security::esc($os['cliente_nome'] ?? '-') ?></td>
                        <?php endif; ?>
                        <td class="px-6 py-4 text-sm">
                            <div class="font-medium text-gray-900">
                                <i class="fas <?= $os['tipo_equipamento'] === 'desktop' ? 'fa-desktop' : 'fa-laptop' ?> text-gray-400 mr-1"></i>
                                <?= Security::esc($os['marca'] . ' ' . $os['modelo']) ?>
                            </div>
                            <?php if (!empty($os['numero_serie'])): ?>
                                <div class="text-xs text-gray-500">S/N: <?= Security::esc($os['numero_serie']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                            <?= UI::money($os['valor_total']) ?>
                            <?php if (!empty($os['pago'])): ?>
                                <span class="ml-1 px-2 py-0.5 text-[10px] rounded-full bg-green-100 text-green-800">PAGO</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full <?= $color ?>">
                                <?= Security::esc($statusLabels[$os['status']] ?? $os['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap space-x-2">
                            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/ver/<?= (int)$os['id'] ?>" class="px-2.5 py-1 rounded bg-corpBlue-50 text-corpBlue-700 hover:bg-corpBlue-100 text-xs font-semibold">
                                <i class="fas fa-wrench mr-1"></i> Abrir
                            </a>
                            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/relatorio/<?= (int)$os['id'] ?>" target="_blank" class="px-2 py-1 rounded bg-gray-100 text-gray-700 hover:bg-gray-200 text-xs font-semibold" title="Imprimir A4">
                                <i class="fas fa-print"></i>
                            </a>
                            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/relatorioPdf/<?= (int)$os['id'] ?>" class="px-2 py-1 rounded bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold" title="Baixar PDF">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
