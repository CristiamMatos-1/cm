<?php
require_once APP_PATH . '/Views/layout/header.php';
use app\Helpers\Security;

$filtroStatus = $filtroStatus ?? '';
$filtroPrioridade = $filtroPrioridade ?? '';
$prioridades = $prioridades ?? ['baixa' => 'Baixa', 'normal' => 'Normal', 'alta' => 'Alta', 'urgente' => 'Urgente'];
$prioBadge = [
    'baixa'   => 'bg-slate-100 text-slate-700',
    'normal'  => 'bg-blue-100 text-blue-800',
    'alta'    => 'bg-orange-100 text-orange-800',
    'urgente' => 'bg-red-100 text-red-800',
];
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Chamados ITSM</h2>
        <p class="text-sm text-gray-500">Abertura, triagem e gestão completa de chamados pela equipe DevSolutio.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/novoChamado" class="inline-flex items-center justify-center bg-corpBlue-600 hover:bg-corpBlue-700 text-white px-4 py-2.5 rounded-lg shadow text-sm font-bold transition-colors">
        <i class="fas fa-plus mr-2"></i> Abrir Novo Chamado ITSM
    </a>
</div>

<form method="GET" action="<?= BASE_URL ?>/admin/chamados" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5 flex flex-wrap items-end gap-3 text-xs">
    <div>
        <label class="block font-semibold text-gray-600 mb-1">Status</label>
        <select name="status" class="px-3 py-1.5 border border-gray-300 rounded-lg bg-white">
            <option value="">Todos os status</option>
            <?php foreach (['aberto' => 'Aberto', 'andamento' => 'Em Andamento', 'em_analise' => 'Em Análise', 'em_execucao' => 'Em Execução', 'esperando_peca' => 'Esperando Peça', 'finalizado' => 'Finalizado'] as $k => $lbl): ?>
                <option value="<?= $k ?>" <?= $filtroStatus === $k ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block font-semibold text-gray-600 mb-1">Prioridade</label>
        <select name="prioridade" class="px-3 py-1.5 border border-gray-300 rounded-lg bg-white">
            <option value="">Todas as prioridades</option>
            <?php foreach ($prioridades as $k => $lbl): ?>
                <option value="<?= Security::esc($k) ?>" <?= $filtroPrioridade === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-semibold">Filtrar</button>
    <?php if ($filtroStatus !== '' || $filtroPrioridade !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/chamados" class="px-3 py-1.5 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50 font-semibold">Limpar</a>
    <?php endif; ?>
</form>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="responsive-table min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">ID</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">Cliente / Solicitante</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">Serviço / Categoria</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">Prioridade</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">Responsável</th>
                    <th class="px-4 py-3 bg-gray-50 text-right text-xs font-semibold text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($chamados)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                        <i class="fas fa-check-circle text-4xl mb-3 text-green-300"></i>
                        <p>Nenhum chamado encontrado para este filtro.</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($chamados as $chamado):
                        $prio = $chamado['prioridade'] ?? 'media';
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td data-label="ID" class="px-4 py-3.5 whitespace-nowrap text-sm font-bold text-corpBlue-700">#<?= (int)$chamado['id'] ?></td>
                        <td data-label="Cliente" class="px-4 py-3.5 text-sm">
                            <div class="font-semibold text-gray-900"><?= Security::esc($chamado['cliente_nome']) ?></div>
                            <?php if (!empty($chamado['solicitante_nome'])): ?>
                                <div class="text-xs text-gray-500">Solic.: <?= Security::esc($chamado['solicitante_nome']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Serviço" class="px-4 py-3.5 text-sm">
                            <div class="font-medium text-gray-800"><?= Security::esc($chamado['tipo_servico']) ?></div>
                            <div class="flex flex-wrap gap-1 mt-1 text-[11px]">
                                <?php if (!empty($chamado['categoria'])): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600"><?= Security::esc($chamado['categoria']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($chamado['asset_nome'])): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700"><i class="fas fa-desktop mr-0.5"></i><?= Security::esc($chamado['asset_tag'] ?: $chamado['asset_nome']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($chamado['os_codigo'])): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 font-mono"><i class="fas fa-wrench mr-0.5"></i><?= Security::esc($chamado['os_codigo']) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Prioridade" class="px-4 py-3.5 whitespace-nowrap text-xs">
                            <span class="px-2 py-0.5 rounded-full font-bold <?= $prioBadge[$prio] ?? 'bg-gray-100 text-gray-700' ?>">
                                <?= Security::esc($prioridades[$prio] ?? ucfirst($prio)) ?>
                            </span>
                        </td>
                        <td data-label="Status" class="px-4 py-3.5 whitespace-nowrap text-xs">
                            <span class="px-2.5 py-0.5 inline-flex font-semibold rounded-full 
                                <?= $chamado['status'] === 'aberto' ? 'bg-yellow-100 text-yellow-800' : ($chamado['status'] === 'finalizado' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') ?>">
                                <?= Security::esc(ucfirst(str_replace('_', ' ', (string)$chamado['status']))) ?>
                            </span>
                        </td>
                        <td data-label="Responsável" class="px-4 py-3.5 whitespace-nowrap text-xs text-gray-600">
                            <?= empty($chamado['tecnico_id']) ? '<span class="text-red-500 font-semibold">Não Atribuído</span>' : Security::esc($chamado['tecnico_nome'] ?? 'Atribuído') ?>
                        </td>
                        <td data-label="" class="cell-actions px-4 py-3.5 whitespace-nowrap text-right text-xs font-semibold space-x-2">
                            <a href="<?= BASE_URL ?>/admin/imprimirChamado/<?= (int)$chamado['id'] ?>" target="_blank" class="text-gray-600 hover:text-gray-900" title="Imprimir A4"><i class="fas fa-print"></i></a>
                            <a href="<?= BASE_URL ?>/admin/pdfChamado/<?= (int)$chamado['id'] ?>" class="text-red-600 hover:text-red-800" title="Baixar PDF"><i class="fas fa-file-pdf"></i></a>
                            <?php if(!empty($chamado['cliente_telefone'])): ?>
                                <?php 
                                    $zap = preg_replace('/\D/', '', (string)$chamado['cliente_telefone']);
                                    if (strpos($zap, '55') !== 0) $zap = '55' . $zap;
                                    $msg = urlencode("Olá " . $chamado['cliente_nome'] . "! Seu chamado #" . $chamado['id'] . " está com o status: " . ucfirst(str_replace('_', ' ', $chamado['status'])) . ". " . (!empty($chamado['valor_servico']) && $chamado['valor_servico'] > 0 ? "O valor ficou em R$ " . number_format((float)$chamado['valor_servico'], 2, ',', '.') : ""));
                                ?>
                                <a href="https://wa.me/<?= $zap ?>?text=<?= $msg ?>" target="_blank" class="text-green-600 hover:text-green-900" title="Notificar via WhatsApp"><i class="fab fa-whatsapp text-sm"></i></a>
                            <?php endif; ?>
                            <a href="<?= BASE_URL ?>/admin/editarChamado/<?= (int)$chamado['id'] ?>" class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100"><i class="fas fa-edit mr-1"></i> Gerenciar</a>
                            <?php if (!empty($podeExcluir)): ?>
                            <form action="<?= BASE_URL ?>/admin/excluirChamado/<?= (int)$chamado['id'] ?>" method="POST" class="inline"
                                  data-confirm="O chamado #<?= (int)$chamado['id'] ?> será excluído permanentemente." data-confirm-title="Excluir chamado?" data-confirm-button="Sim, excluir">
                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                                <button type="submit" data-no-loading class="text-red-600 hover:text-red-900" title="Excluir"><i class="fas fa-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
