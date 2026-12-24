<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
$cobrancasMes = $cobrancasMes ?? [];
$competencia = $competencia ?? date('Y-m');
?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Meus Contratos</h2>
        <p class="text-sm text-gray-500">Consulte seus contratos ativos, imprima em papel timbrado A4/PDF e quite suas mensalidades online.</p>
    </div>
    <a href="<?= BASE_URL ?>/client/notas" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 text-sm font-semibold">
        <i class="fas fa-receipt mr-1"></i> Repositório de Notas Fiscais (PDF/XML)
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Lista de Contratos do Cliente -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-hidden border-t-4 border-corpBlue-500">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-bold text-gray-800"><i class="fas fa-file-contract mr-2 text-corpBlue-500"></i> Contratos Registrados</h3>
            <span class="text-xs text-gray-500">Competência atual: <strong><?= Security::esc($competencia) ?></strong></span>
        </div>
        <div class="p-6">
            <?php if (empty($contratos)): ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-folder-open text-3xl mb-2 text-gray-300"></i>
                    <p>Você ainda não possui contratos registrados.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($contratos as $c):
                        $cid = (int)$c['id'];
                        $ativo = ($c['status'] ?? 'ativo') === 'ativo';
                        $cobMes = $cobrancasMes[$cid] ?? null;
                        $mesPago = $cobMes && ($cobMes['status'] ?? '') === 'pago';
                    ?>
                    <div class="border rounded-xl p-5 hover:border-corpBlue-400 transition-colors">
                        <div class="flex flex-wrap justify-between items-start gap-3 mb-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-lg text-gray-900">Contrato #<?= $cid ?></h4>
                                    <span class="<?= $ativo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' ?> text-xs font-semibold px-2.5 py-0.5 rounded-full">
                                        <?= $ativo ? 'Ativo' : ucfirst((string)($c['status'] ?? 'Inativo')) ?>
                                    </span>
                                    <?php if ($ativo): ?>
                                        <?php if ($mesPago): ?>
                                            <span class="bg-emerald-100 text-emerald-800 text-xs font-semibold px-2.5 py-0.5 rounded-full"><i class="fas fa-check-circle mr-1"></i> Mensalidade <?= Security::esc($competencia) ?> Paga</span>
                                        <?php else: ?>
                                            <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2.5 py-0.5 rounded-full"><i class="fas fa-clock mr-1"></i> Mensalidade <?= Security::esc($competencia) ?> Em Aberto</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($c['objeto_contrato'])): ?>
                                    <p class="text-sm text-gray-700 mt-1"><?= Security::esc($c['objeto_contrato']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="text-right">
                                <span class="text-xl font-extrabold text-corpBlue-900">R$ <?= number_format((float)$c['valor_mensal'], 2, ',', '.') ?></span>
                                <span class="block text-xs text-gray-500">Vencimento: todo dia <?= (int)($c['dia_vencimento'] ?? 10) ?></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-gray-600 bg-gray-50 p-3 rounded-lg mb-3">
                            <div><strong>Início:</strong> <?= !empty($c['data_inicio']) ? date('d/m/Y', strtotime((string)$c['data_inicio'])) : '-' ?></div>
                            <div><strong>Validade:</strong> <?= !empty($c['data_validade']) ? date('d/m/Y', strtotime((string)$c['data_validade'])) : '-' ?></div>
                            <div><strong>Renovação:</strong> a cada <?= (int)$c['prazo_renovacao_anos'] ?> ano(s)</div>
                        </div>

                        <?php if (!empty($c['conteudo_sla'])): ?>
                        <div class="mb-3">
                            <p class="text-xs text-gray-500 font-semibold mb-1">Cláusulas / SLA:</p>
                            <p class="text-xs text-gray-600 bg-gray-50 p-3 rounded-lg border border-gray-100 whitespace-pre-wrap"><?= Security::esc($c['conteudo_sla']) ?></p>
                        </div>
                        <?php endif; ?>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t">
                            <div class="flex flex-wrap gap-2">
                                <a href="<?= BASE_URL ?>/client/imprimirContrato/<?= $cid ?>" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1.5 rounded-lg text-xs font-semibold">
                                    <i class="fas fa-print mr-1"></i> Imprimir (A4)
                                </a>
                                <a href="<?= BASE_URL ?>/client/pdfContrato/<?= $cid ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-1.5 rounded-lg text-xs font-semibold">
                                    <i class="fas fa-file-pdf text-red-600 mr-1"></i> Baixar em PDF
                                </a>
                            </div>

                            <?php if ($ativo && !$mesPago): ?>
                            <form action="<?= BASE_URL ?>/client/pagarContrato/<?= $cid ?>" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm">
                                    <i class="fas fa-credit-card mr-1"></i> Pagar Mensalidade (Pix / Cartão / Boleto)
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Últimas Notas Fiscais -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden border-t-4 border-emerald-500">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-bold text-gray-800"><i class="fas fa-file-invoice-dollar mr-2 text-emerald-500"></i> Últimas Notas</h3>
            <a href="<?= BASE_URL ?>/client/notas" class="text-xs text-corpBlue-600 hover:underline font-semibold">Ver todas</a>
        </div>
        <div class="divide-y divide-gray-200">
            <?php if (empty($notas)): ?>
                <div class="p-6 text-center text-sm text-gray-500">Nenhuma nota fiscal disponível.</div>
            <?php else: ?>
                <?php foreach (array_slice($notas, 0, 8) as $n): ?>
                <div class="p-4 flex items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-gray-900"><?= Security::esc($n['tipo_nf'] ?? 'NFS-e') ?> #<?= Security::esc($n['numero_nf']) ?></div>
                        <div class="text-xs text-gray-500"><?= date('d/m/Y', strtotime((string)$n['data_emissao'])) ?> &middot; R$ <?= number_format((float)$n['valor'], 2, ',', '.') ?></div>
                    </div>
                    <div class="flex gap-1.5">
                        <?php if (!empty($n['arquivo_url'])): ?>
                            <a href="<?= Security::esc(BASE_URL . '/' . ltrim((string)$n['arquivo_url'], '/')) ?>" target="_blank" class="bg-red-50 text-red-700 hover:bg-red-100 px-2.5 py-1 rounded text-xs font-semibold">PDF</a>
                        <?php endif; ?>
                        <?php if (!empty($n['arquivo_xml_url'])): ?>
                            <a href="<?= Security::esc(BASE_URL . '/' . ltrim((string)$n['arquivo_xml_url'], '/')) ?>" target="_blank" class="bg-blue-50 text-blue-700 hover:bg-blue-100 px-2.5 py-1 rounded text-xs font-semibold">XML</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>