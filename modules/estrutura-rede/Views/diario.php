<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$p = $projeto;
$pid = (int)$p['id'];
$isStaff = !empty($isStaff);
$fotos = $fotos ?? [];
$racks = $racks ?? [];
$todasPortas = $todasPortas ?? [];
$statusTeste = $statusTeste ?? [];
$csrf = Security::esc($csrf_token ?? '');

$fotosPorMomento = ['ANTES' => [], 'DURANTE' => [], 'DEPOIS' => []];
foreach ($fotos as $f) {
    $m = $f['momento'] ?? 'DURANTE';
    if (!isset($fotosPorMomento[$m])) $fotosPorMomento[$m] = [];
    $fotosPorMomento[$m][] = $f;
}

$certificadas = count(array_filter($todasPortas, static fn($pt) => ($pt['status_teste'] ?? '') === 'APROVADO'));
$comLaudoPdf = count(array_filter($todasPortas, static fn($pt) => !empty($pt['laudo_url'])));
?>

<div class="max-w-7xl mx-auto space-y-5 pb-10">
    <?php $activeSubTab = 'diario'; require __DIR__ . '/_projeto_tabs.php'; ?>

    <!-- Banner Principal: Gerar Data Book As-Built em 1 Clique -->
    <div class="bg-gradient-to-r from-corpBlue-900 via-indigo-900 to-slate-900 rounded-2xl shadow-md p-5 md:p-6 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-xs font-bold uppercase tracking-wider text-amber-300 flex items-center gap-1.5">
                <i class="fas fa-book-open"></i> Documentação Final As-Built (PDF A4 • Times New Roman 12pt)
            </div>
            <h2 class="text-xl font-extrabold">Compilar Data Book Final em 1 Clique</h2>
            <p class="text-xs text-blue-100 max-w-2xl">
                Reúne automaticamente resumo da obra, diagnóstico/topologia, fotos do antes/durante/depois, mapa completo de todos os Racks/Patch Panels/Switches e relatório de certificações com o papel timbrado ativo da DevSolutio.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="<?= BASE_URL ?>/m/estrutura-rede/databookImprimir/<?= $pid ?>" target="_blank" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold">
                <i class="fas fa-print mr-1"></i> Visualizar / Imprimir A4
            </a>
            <a href="<?= BASE_URL ?>/m/estrutura-rede/databookPdf/<?= $pid ?>" target="_blank" class="px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-corpBlue-950 text-xs font-extrabold shadow">
                <i class="fas fa-file-pdf mr-1"></i> Baixar Data Book PDF
            </a>
        </div>
    </div>

    <!-- DIÁRIO DE OBRA: UPLOAD MOBILE-FIRST -->
    <?php if ($isStaff): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 md:p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-camera text-corpBlue-600"></i> Diário de Obra — Registrar Foto (Antes / Durante / Depois)
            </h3>
            <form action="<?= BASE_URL ?>/m/estrutura-rede/uploadDiarioFoto/<?= $pid ?>" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="lg:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Etapa / Momento *</label>
                    <select name="momento" class="w-full px-3 py-2 border border-gray-300 rounded-xl bg-white font-bold">
                        <option value="ANTES">ANTES (Situação Inicial)</option>
                        <option value="DURANTE" selected>DURANTE (Execução)</option>
                        <option value="DEPOIS">DEPOIS (Organizado / Entregue)</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Rack (opcional)</label>
                    <select name="rack_id" class="w-full px-3 py-2 border border-gray-300 rounded-xl bg-white">
                        <option value="">Geral da Obra</option>
                        <?php foreach ($racks as $rk): ?>
                            <option value="<?= (int)$rk['id'] ?>"><?= Security::esc($rk['codigo_rack']) ?> — <?= Security::esc($rk['ambiente']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label class="block font-semibold text-gray-700 mb-1">Título</label>
                    <input type="text" name="titulo" placeholder="Ex.: Organização interna RK-01" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div class="lg:col-span-3">
                    <label class="block font-semibold text-gray-700 mb-1">Foto (JPG/PNG/WebP) *</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" capture="environment" required class="w-full border border-gray-300 rounded-xl p-1.5 bg-gray-50">
                </div>
                <div class="lg:col-span-2 flex items-end">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer">
                        <i class="fas fa-upload mr-1"></i> Enviar Foto
                    </button>
                </div>
                <div class="sm:col-span-2 lg:col-span-12">
                    <input type="text" name="descricao" placeholder="Descrição técnica da foto (ex.: Passagem de eletrocalha no corredor principal, patch cords organizados por cor)..." class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- GALERIA COMPARATIVA ANTES / DURANTE / DEPOIS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <?php
        $colConfig = [
            'ANTES'   => ['title' => 'ANTES (Situação Inicial)',  'hdr' => 'bg-amber-50 text-amber-900 border-amber-200',     'badge' => 'bg-amber-200 text-amber-900'],
            'DURANTE' => ['title' => 'DURANTE (Execução)',        'hdr' => 'bg-blue-50 text-blue-900 border-blue-200',        'badge' => 'bg-blue-200 text-blue-900'],
            'DEPOIS'  => ['title' => 'DEPOIS (Resultado Final)',  'hdr' => 'bg-emerald-50 text-emerald-900 border-emerald-200','badge' => 'bg-emerald-200 text-emerald-900'],
        ];
        ?>
        <?php foreach ($colConfig as $mom => $cfg): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex flex-col">
                <div class="px-4 py-3 border-b <?= $cfg['hdr'] ?> flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wide"><?= $cfg['title'] ?></h3>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $cfg['badge'] ?>"><?= count($fotosPorMomento[$mom]) ?></span>
                </div>
                <div class="p-4 space-y-3 flex-1">
                    <?php if (empty($fotosPorMomento[$mom])): ?>
                        <p class="text-xs text-gray-400 text-center py-6">Nenhuma foto registrada nesta etapa.</p>
                    <?php else: ?>
                        <?php foreach ($fotosPorMomento[$mom] as $ft): ?>
                            <div class="border border-gray-200 rounded-xl overflow-hidden bg-gray-50">
                                <a href="<?= BASE_URL ?>/m/estrutura-rede/arquivo/diario/<?= (int)$ft['id'] ?>" target="_blank" class="block aspect-[16/10] bg-gray-200 overflow-hidden">
                                    <img src="<?= BASE_URL ?>/m/estrutura-rede/arquivo/diario/<?= (int)$ft['id'] ?>" alt="<?= Security::esc($ft['titulo'] ?: 'Foto obra') ?>" class="w-full h-full object-cover hover:scale-105 transition-transform">
                                </a>
                                <div class="p-3 text-xs space-y-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="font-bold text-gray-900"><?= Security::esc($ft['titulo'] ?: 'Registro fotográfico') ?></p>
                                        <?php if ($isStaff): ?>
                                            <form action="<?= BASE_URL ?>/m/estrutura-rede/excluirDiarioFoto/<?= $pid ?>/<?= (int)$ft['id'] ?>" method="POST" onsubmit="return confirm('Excluir esta foto?');">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <button type="submit" class="text-red-500 hover:text-red-700 cursor-pointer"><i class="fas fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($ft['codigo_rack'])): ?>
                                        <p class="text-[11px] font-mono text-indigo-700">Rack <?= Security::esc($ft['codigo_rack']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($ft['descricao'])): ?>
                                        <p class="text-gray-600"><?= Security::esc($ft['descricao']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- PAINEL CONSOLIDADO DE LAUDOS DE CERTIFICAÇÃO (FLUKE PDF POR PONTO) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-certificate text-emerald-600"></i> Laudos de Certificação (Fluke PDF) por Ponto de Rede
                </h3>
                <p class="text-xs text-gray-500"><strong><?= $certificadas ?></strong> aprovado(s) • <strong><?= $comLaudoPdf ?></strong> PDF(s) anexado(s) de <?= count($todasPortas) ?> porta(s).</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Patch Panel / Porta</th>
                        <th class="px-3 py-2.5 text-left">Etiqueta / Ambiente</th>
                        <th class="px-3 py-2.5 text-center">Status Teste</th>
                        <th class="px-3 py-2.5 text-left">Laudo PDF</th>
                        <?php if ($isStaff): ?><th class="px-4 py-2.5 text-right">Anexar / Atualizar Laudo Fluke</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php if (empty($todasPortas)): ?>
                        <tr><td colspan="<?= $isStaff ? 5 : 4 ?>" class="px-4 py-8 text-center text-gray-400">Cadastre um Rack e Patch Panel na aba "Racks & Portas" para vincular laudos individuais por ponto.</td></tr>
                    <?php else: ?>
                        <?php foreach ($todasPortas as $pt): ?>
                            <?php
                            $tCls = match ($pt['status_teste']) {
                                'APROVADO'  => 'bg-emerald-100 text-emerald-800',
                                'REPROVADO' => 'bg-red-100 text-red-800',
                                default     => 'bg-amber-100 text-amber-800',
                            };
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2.5 font-mono font-bold text-gray-900 whitespace-nowrap">
                                    <?= Security::esc($pt['codigo_padrao_pp'] ?: ($pt['_rack_codigo'] . '-' . $pt['pp_codigo'] . '-P' . $pt['pp_porta_num'])) ?>
                                </td>
                                <td class="px-3 py-2.5">
                                    <strong><?= Security::esc($pt['etiqueta_ponto'] ?: '—') ?></strong>
                                    <?= !empty($pt['ambiente_destino']) ? ' — ' . Security::esc($pt['ambiente_destino']) : '' ?>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $tCls ?>"><?= Security::esc($pt['status_teste']) ?></span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <?php if (!empty($pt['laudo_url'])): ?>
                                        <a href="<?= BASE_URL ?>/m/estrutura-rede/arquivo/laudo/<?= (int)$pt['id'] ?>" target="_blank" class="inline-flex items-center gap-1 text-emerald-700 hover:underline font-bold">
                                            <i class="fas fa-file-pdf text-red-600"></i> Abrir Laudo PDF
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-400">Sem anexo</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isStaff): ?>
                                    <td class="px-4 py-2.5 text-right">
                                        <form action="<?= BASE_URL ?>/m/estrutura-rede/uploadLaudoPorta/<?= (int)$pt['id'] ?>" method="POST" enctype="multipart/form-data" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <select name="status_teste" class="px-2 py-1 border border-gray-300 rounded text-[11px] bg-white">
                                                <?php foreach ($statusTeste as $tk => $tl): ?>
                                                    <option value="<?= $tk ?>" <?= $pt['status_teste'] === $tk ? 'selected' : '' ?>><?= Security::esc($tk) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="file" name="laudo_pdf" accept="application/pdf,.pdf" class="w-40 text-[11px] border border-gray-300 rounded p-0.5 bg-gray-50">
                                            <button type="submit" class="px-2.5 py-1 rounded bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold text-[11px] cursor-pointer">Salvar</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
