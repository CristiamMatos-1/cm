<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$p = $projeto;
$pid = (int)$p['id'];
$isStaff = !empty($isStaff);
$nos = $nos ?? [];
$arvore = $arvore ?? [];
$tiposTopo = $tiposTopo ?? [];
$csrf = Security::esc($csrf_token ?? '');

$tipoMeta = static function (string $t): array {
    return match ($t) {
        'LINK'        => ['icon' => 'fa-globe',            'badge' => 'bg-sky-100 text-sky-800 border-sky-300'],
        'FIREWALL'    => ['icon' => 'fa-shield-alt',       'badge' => 'bg-red-100 text-red-800 border-red-300'],
        'ROTEADOR'    => ['icon' => 'fa-route',            'badge' => 'bg-orange-100 text-orange-800 border-orange-300'],
        'SWITCH'      => ['icon' => 'fa-network-wired',    'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-300'],
        'PATCH_PANEL' => ['icon' => 'fa-ethernet',         'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'AP'          => ['icon' => 'fa-wifi',             'badge' => 'bg-purple-100 text-purple-800 border-purple-300'],
        'SERVIDOR'    => ['icon' => 'fa-server',           'badge' => 'bg-slate-200 text-slate-800 border-slate-400'],
        default       => ['icon' => 'fa-desktop',          'badge' => 'bg-gray-100 text-gray-800 border-gray-300'],
    };
};

$renderTree = static function (array $nodes, int $depth = 0) use (&$renderTree, $tipoMeta, $tiposTopo): string {
    $html = '<ul class="' . ($depth > 0 ? 'ml-5 md:ml-8 pl-4 border-l-2 border-indigo-200 space-y-2.5 mt-2.5' : 'space-y-3') . '">';
    foreach ($nodes as $n) {
        $meta = $tipoMeta((string)$n['tipo']);
        $html .= '<li>
            <div class="p-3 rounded-xl border ' . $meta['badge'] . ' bg-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase ' . $meta['badge'] . '">
                            <i class="fas ' . $meta['icon'] . ' mr-1"></i>' . Security::esc($tiposTopo[$n['tipo']] ?? $n['tipo']) . '
                        </span>
                        <strong class="text-sm text-gray-900">' . Security::esc($n['nome_dispositivo']) . '</strong>
                    </div>';
        if (!empty($n['ip_vlan']) || !empty($n['porta_uplink'])) {
            $html .= '<div class="flex flex-wrap items-center gap-3 mt-1 text-xs text-gray-600">';
            if (!empty($n['ip_vlan'])) {
                $html .= '<span class="font-mono bg-gray-100 px-2 py-0.5 rounded text-gray-800"><i class="fas fa-sitemap text-indigo-500 mr-1"></i>' . Security::esc($n['ip_vlan']) . '</span>';
            }
            if (!empty($n['porta_uplink'])) {
                $html .= '<span><i class="fas fa-plug text-emerald-600 mr-1"></i>' . Security::esc($n['porta_uplink']) . '</span>';
            }
            $html .= '</div>';
        }
        if (!empty($n['observacoes'])) {
            $html .= '<p class="text-[11px] text-gray-500 mt-1">' . Security::esc($n['observacoes']) . '</p>';
        }
        $html .= '</div></div>';
        if (!empty($n['children'])) {
            $html .= $renderTree($n['children'], $depth + 1);
        }
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
};
?>

<div class="max-w-7xl mx-auto space-y-5 pb-10">
    <?php $activeSubTab = 'topologia'; require __DIR__ . '/_projeto_tabs.php'; ?>

    <?php if ($isStaff): ?>
        <!-- Formulário de Cadastro de Nó na Topologia -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-project-diagram text-corpBlue-600"></i> Planejamento de Topologia Lógica & Física
                    </h2>
                    <p class="text-xs text-gray-500">Monte a hierarquia completa: <strong>Link/Modem → Firewall/Roteador → Switch Core → Switches de Acesso → Patch Panels → APs/Servidores/Pontos</strong> com VLANs e faixas de IP.</p>
                </div>
                <?php if (empty($nos)): ?>
                    <form action="<?= BASE_URL ?>/m/estrutura-rede/popularTopologiaModelo/<?= $pid ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-800 text-xs font-bold cursor-pointer">
                            <i class="fas fa-magic mr-1"></i> Carregar Modelo Inicial (Link → Firewall → Switch → PP)
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarTopologiaNo/<?= $pid ?>" method="POST" class="space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Nome do Dispositivo *</label>
                        <input type="text" name="nome_dispositivo" required placeholder="Ex.: Switch Core 48p (SW01)" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Tipo *</label>
                        <select name="tipo" class="w-full px-3 py-2 border border-gray-300 rounded-xl bg-white font-semibold">
                            <?php foreach ($tiposTopo as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= Security::esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Conectado abaixo de (Nó Pai)</label>
                        <select name="parent_id" class="w-full px-3 py-2 border border-gray-300 rounded-xl bg-white">
                            <option value="">-- Raiz (Entrada / Topo da Rede) --</option>
                            <?php foreach ($nos as $nOpt): ?>
                                <option value="<?= (int)$nOpt['id'] ?>">[<?= Security::esc($nOpt['tipo']) ?>] <?= Security::esc($nOpt['nome_dispositivo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">IP / Faixa / VLANs</label>
                        <input type="text" name="ip_vlan" placeholder="Ex.: 192.168.10.2 | VLAN 10, 20, 30" class="w-full px-3 py-2 border border-gray-300 rounded-xl font-mono">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Porta / Uplink</label>
                        <input type="text" name="porta_uplink" placeholder="Ex.: SFP1 -> Firewall LAN1" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block font-semibold text-gray-700 mb-1">Observações</label>
                        <input type="text" name="observacoes" placeholder="DHCP, PoE, redundância..." class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer">
                        <i class="fas fa-plus mr-1"></i> Adicionar na Topologia
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Visualização em Árvore Hierárquica -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6">
        <h2 class="text-base font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fas fa-sitemap text-indigo-600"></i> Árvore Hierárquica da Rede
        </h2>
        <?php if (empty($arvore)): ?>
            <p class="text-xs text-gray-400 text-center py-8">Nenhum dispositivo cadastrado na topologia ainda.</p>
        <?php else: ?>
            <?= $renderTree($arvore, 0) ?>
        <?php endif; ?>
    </div>

    <!-- Tabela Estruturada de VLANs e IPs -->
    <?php if (!empty($nos)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-gray-50 border-b border-gray-200">
                <h3 class="text-sm font-bold text-gray-800">Tabela Estruturada — Endereçamento IP, VLANs e Uplinks</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-gray-600 uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Dispositivo</th>
                            <th class="px-3 py-2.5 text-left">Tipo</th>
                            <th class="px-3 py-2.5 text-left">Conectado a (Pai)</th>
                            <th class="px-3 py-2.5 text-left">IP / VLANs</th>
                            <th class="px-3 py-2.5 text-left">Uplink</th>
                            <?php if ($isStaff): ?><th class="px-3 py-2.5 text-right">Ação</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <?php foreach ($nos as $n): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2.5 font-bold text-gray-900"><?= Security::esc($n['nome_dispositivo']) ?></td>
                                <td class="px-3 py-2.5"><?= Security::esc($tiposTopo[$n['tipo']] ?? $n['tipo']) ?></td>
                                <td class="px-3 py-2.5 text-gray-600"><?= Security::esc($n['parent_nome'] ?: 'Raiz') ?></td>
                                <td class="px-3 py-2.5 font-mono text-indigo-900"><?= Security::esc($n['ip_vlan'] ?: '—') ?></td>
                                <td class="px-3 py-2.5 text-gray-600"><?= Security::esc($n['porta_uplink'] ?: '—') ?></td>
                                <?php if ($isStaff): ?>
                                    <td class="px-3 py-2.5 text-right">
                                        <form action="<?= BASE_URL ?>/m/estrutura-rede/excluirTopologiaNo/<?= $pid ?>/<?= (int)$n['id'] ?>" method="POST" class="inline" onsubmit="return confirm('Remover este nó da topologia?');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Excluir</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
