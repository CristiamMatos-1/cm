<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$p = $projeto;
$pid = (int)$p['id'];
$isStaff = !empty($isStaff);
$diagnosticos = $diagnosticos ?? [];
$resumo = $resumo ?? ['OK' => 0, 'ALERTA' => 0, 'CRITICO' => 0];
$categorias = $categorias ?? [];
$statusDiag = $statusDiag ?? [];
$csrf = Security::esc($csrf_token ?? '');

$statusCardStyle = static function (string $st): array {
    return match ($st) {
        'CRITICO' => ['border' => 'border-l-red-600', 'badge' => 'bg-red-100 text-red-800', 'icon' => 'fa-exclamation-circle text-red-600'],
        'ALERTA'  => ['border' => 'border-l-amber-500', 'badge' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-exclamation-triangle text-amber-600'],
        default   => ['border' => 'border-l-emerald-600', 'badge' => 'bg-emerald-100 text-emerald-800', 'icon' => 'fa-check-circle text-emerald-600'],
    };
};
?>

<div class="max-w-7xl mx-auto space-y-5 pb-10">
    <?php $activeSubTab = 'diagnostico'; require __DIR__ . '/_projeto_tabs.php'; ?>

    <!-- Resumo de Criticidade (Mobile-first) -->
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-xl shadow-sm border border-red-200 border-l-4 border-l-red-600 p-4 text-center sm:text-left">
            <p class="text-[11px] font-bold uppercase text-red-700">Críticos</p>
            <p class="text-2xl font-extrabold text-red-700 mt-0.5"><?= (int)$resumo['CRITICO'] ?></p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-amber-200 border-l-4 border-l-amber-500 p-4 text-center sm:text-left">
            <p class="text-[11px] font-bold uppercase text-amber-700">Alertas</p>
            <p class="text-2xl font-extrabold text-amber-700 mt-0.5"><?= (int)$resumo['ALERTA'] ?></p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-emerald-200 border-l-4 border-l-emerald-600 p-4 text-center sm:text-left">
            <p class="text-[11px] font-bold uppercase text-emerald-700">Conformes (OK)</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-0.5"><?= (int)$resumo['OK'] ?></p>
        </div>
    </div>

    <?php if ($isStaff): ?>
        <!-- Formulário Mobile-first: Registrar Item de Auditoria -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-stethoscope text-corpBlue-600"></i> Registrar Auditoria / Diagnóstico de Campo
                    </h2>
                    <p class="text-xs text-gray-500">Registre falhas encontradas (falta de identificação, crimpagem, loop, aquecimento, rack desorganizado, aterramento/nobreak) com foto do "antes".</p>
                </div>
                <?php if (empty($diagnosticos)): ?>
                    <form action="<?= BASE_URL ?>/m/estrutura-rede/popularDiagnosticoPadrao/<?= $pid ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 text-xs font-bold cursor-pointer">
                            <i class="fas fa-magic mr-1"></i> Carregar Checklist Padrão (6 itens)
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarDiagnostico/<?= $pid ?>" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Categoria *</label>
                        <select name="categoria" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl bg-white">
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= Security::esc($cat) ?>"><?= Security::esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Item Verificado *</label>
                        <input type="text" name="item_verificado" required placeholder="Ex.: Cabos mal crimpados / Falta de nobreak" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Status da Avaliação *</label>
                        <select name="status" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl bg-white font-bold">
                            <?php foreach ($statusDiag as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= Security::esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Constatação / Observação Técnica</label>
                        <textarea name="observacao_tecnica" rows="2" placeholder="Descreva o cenário encontrado no local..." class="w-full px-3 py-2 border border-gray-300 rounded-xl"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Parecer / Recomendação de Ação</label>
                        <textarea name="recomendacao_acao" rows="2" placeholder="Ação corretiva recomendada para o cliente..." class="w-full px-3 py-2 border border-gray-300 rounded-xl"></textarea>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                    <div class="flex-1">
                        <label class="block font-semibold text-gray-700 mb-1">Foto do "Antes" (opcional — câmera ou galeria)</label>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" capture="environment" class="w-full text-xs text-gray-600 border border-gray-300 rounded-xl p-1.5 bg-gray-50">
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer self-end">
                        <i class="fas fa-plus mr-1"></i> Salvar Item de Diagnóstico
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Lista de Itens Auditados -->
    <div class="space-y-3">
        <?php if (empty($diagnosticos)): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center text-sm text-gray-500">
                Nenhum item de diagnóstico registrado neste projeto.
            </div>
        <?php else: ?>
            <?php foreach ($diagnosticos as $dg): ?>
                <?php $st = $statusCardStyle((string)$dg['status']); ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 border-l-4 <?= $st['border'] ?> p-4 md:p-5">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="space-y-2 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2.5 py-0.5 rounded-full font-bold <?= $st['badge'] ?>">
                                    <i class="fas <?= $st['icon'] ?> mr-1"></i><?= Security::esc($dg['status']) ?>
                                </span>
                                <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold"><?= Security::esc($dg['categoria']) ?></span>
                                <?php if (!empty($dg['avaliado_por_nome'])): ?>
                                    <span class="text-gray-400">por <?= Security::esc($dg['avaliado_por_nome']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-base font-bold text-gray-900"><?= Security::esc($dg['item_verificado']) ?></h3>
                            <?php if (!empty($dg['observacao_tecnica'])): ?>
                                <p class="text-xs text-gray-700"><strong>Constatação:</strong> <?= nl2br(Security::esc($dg['observacao_tecnica'])) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($dg['recomendacao_acao'])): ?>
                                <p class="text-xs text-corpBlue-900 bg-blue-50/70 border border-blue-100 rounded-lg px-3 py-2">
                                    <strong><i class="fas fa-lightbulb text-amber-500 mr-1"></i> Recomendação:</strong> <?= nl2br(Security::esc($dg['recomendacao_acao'])) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="flex flex-row md:flex-col items-end justify-between gap-2 shrink-0">
                            <?php if (!empty($dg['foto_url'])): ?>
                                <a href="<?= BASE_URL ?>/m/estrutura-rede/arquivo/diagnostico/<?= (int)$dg['id'] ?>" target="_blank" class="block w-28 h-20 rounded-xl overflow-hidden border border-gray-200 shadow-sm hover:opacity-90">
                                    <img src="<?= BASE_URL ?>/m/estrutura-rede/arquivo/diagnostico/<?= (int)$dg['id'] ?>" alt="Foto diagnóstico" class="w-full h-full object-cover">
                                </a>
                            <?php endif; ?>

                            <?php if ($isStaff): ?>
                                <div class="flex items-center gap-2 text-xs">
                                    <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarDiagnostico/<?= $pid ?>" method="POST" class="inline-flex gap-1">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="diag_id" value="<?= (int)$dg['id'] ?>">
                                        <input type="hidden" name="categoria" value="<?= Security::esc($dg['categoria']) ?>">
                                        <input type="hidden" name="item_verificado" value="<?= Security::esc($dg['item_verificado']) ?>">
                                        <input type="hidden" name="observacao_tecnica" value="<?= Security::esc($dg['observacao_tecnica'] ?? '') ?>">
                                        <input type="hidden" name="recomendacao_acao" value="<?= Security::esc($dg['recomendacao_acao'] ?? '') ?>">
                                        <select name="status" onchange="this.form.submit()" class="px-2 py-1 border border-gray-300 rounded-lg bg-white text-[11px] font-bold">
                                            <option value="OK" <?= $dg['status'] === 'OK' ? 'selected' : '' ?>>OK</option>
                                            <option value="ALERTA" <?= $dg['status'] === 'ALERTA' ? 'selected' : '' ?>>ALERTA</option>
                                            <option value="CRITICO" <?= $dg['status'] === 'CRITICO' ? 'selected' : '' ?>>CRÍTICO</option>
                                        </select>
                                    </form>
                                    <form action="<?= BASE_URL ?>/m/estrutura-rede/excluirDiagnostico/<?= $pid ?>/<?= (int)$dg['id'] ?>" method="POST" class="inline" onsubmit="return confirm('Remover este item do diagnóstico?');">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Excluir</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
