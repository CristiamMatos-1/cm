<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <h2 class="text-2xl font-bold text-gray-800">Gestão de Contratos e Notas Fiscais</h2>
    <div class="flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/admin/contabil" class="bg-emerald-600 text-white px-4 py-2 rounded shadow hover:bg-emerald-700 transition-colors text-sm font-medium">
            <i class="fas fa-hand-holding-usd mr-1"></i> Valores a Receber &amp; Baixa
        </a>
        <a href="<?= BASE_URL ?>/admin/novoContrato" class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700 transition-colors text-sm font-medium">
            <i class="fas fa-file-signature mr-1"></i> Novo Contrato
        </a>
        <a href="<?= BASE_URL ?>/admin/novaNota" class="bg-corpBlue-600 text-white px-4 py-2 rounded shadow hover:bg-corpBlue-700 transition-colors text-sm font-medium">
            <i class="fas fa-upload mr-1"></i> Enviar NF
        </a>
    </div>
</div>

<?php if (!empty($recebiveisResumo)): ?>
<div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="text-sm text-amber-950">
        <strong><i class="fas fa-coins text-amber-600 mr-1"></i> Central de Valores a Receber:</strong>
        <strong><?= (int)($recebiveisResumo['qtd_pendente'] ?? 0) ?></strong> pendência(s) em aberto totalizando
        <strong>R$ <?= number_format((float)($recebiveisResumo['total_pendente'] ?? 0), 2, ',', '.') ?></strong>
        (contratos, orçamentos, vendas, serviços avulsos, OS e marketing).
    </div>
    <a href="<?= BASE_URL ?>/admin/contabil" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold whitespace-nowrap shadow-sm">
        Acessar Valores a Receber &amp; Dar Baixa &rarr;
    </a>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Lista de Contratos -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="font-bold text-gray-800"><i class="fas fa-file-contract mr-2 text-indigo-500"></i> Contratos de SLA</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-white">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Valor</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Validade</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($contratos)): ?>
                        <tr><td colspan="4" class="px-6 py-4 text-center text-gray-500">Nenhum contrato cadastrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($contratos as $c): ?>
                        <tr>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                <?= htmlspecialchars($c['cliente_nome']) ?>
                                <div class="text-xs text-gray-500">Venc. dia <?= (int)($c['dia_vencimento'] ?? 10) ?><?= !empty($c['objeto_contrato']) ? ' · ' . htmlspecialchars(mb_substr((string)$c['objeto_contrato'], 0, 35)) : '' ?></div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">R$ <?= number_format((float)$c['valor_mensal'], 2, ',', '.') ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap"><?= date('d/m/Y', strtotime($c['data_validade'])) ?></td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-xs font-medium space-x-2">
                                <a href="<?= BASE_URL ?>/admin/imprimirContrato/<?= (int)$c['id'] ?>" target="_blank" class="text-corpBlue-600 hover:underline" title="Imprimir A4 Timbrado"><i class="fas fa-print"></i></a>
                                <a href="<?= BASE_URL ?>/admin/pdfContrato/<?= (int)$c['id'] ?>" class="text-red-600 hover:underline" title="Baixar PDF Timbrado"><i class="fas fa-file-pdf"></i></a>
                                <?php if(!empty($c['cliente_telefone'])): ?>
                                    <?php 
                                        $zap = preg_replace('/\D/', '', $c['cliente_telefone']);
                                        if (strpos($zap, '55') !== 0) $zap = '55' . $zap;
                                        $msg = urlencode("Olá " . $c['cliente_nome'] . "! Seu contrato #" . $c['id'] . " na DevSolutio está " . (($c['status'] ?? 'ativo') === 'ativo' ? 'Ativo' : 'Inativo') . ". Valor mensal: R$ " . number_format((float)$c['valor_mensal'], 2, ',', '.') . " (vencimento todo dia " . (int)($c['dia_vencimento'] ?? 10) . ").");
                                    ?>
                                    <a href="https://wa.me/<?= $zap ?>?text=<?= $msg ?>" target="_blank" class="text-green-600 hover:text-green-900" title="Notificar via WhatsApp"><i class="fab fa-whatsapp text-base"></i></a>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>/admin/editarContrato/<?= (int)$c['id'] ?>" class="text-indigo-600 hover:text-indigo-900 font-semibold">Editar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Lista de Notas Fiscais -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="font-bold text-gray-800"><i class="fas fa-file-invoice-dollar mr-2 text-green-500"></i> Notas Fiscais Emitidas</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-white">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">NF</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Data</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($notas)): ?>
                        <tr><td colspan="4" class="px-6 py-4 text-center text-gray-500">Nenhuma nota fiscal anexada.</td></tr>
                    <?php else: ?>
                        <?php foreach ($notas as $n): ?>
                        <tr>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                <span class="text-[10px] bg-emerald-50 text-emerald-700 px-1.5 py-0.5 rounded font-bold"><?= htmlspecialchars($n['tipo_nf'] ?? 'NFS-e') ?></span>
                                #<?= htmlspecialchars($n['numero_nf']) ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= htmlspecialchars($n['cliente_nome']) ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap"><?= date('d/m/Y', strtotime($n['data_emissao'])) ?></td>
                            <td class="px-4 py-3 text-right text-xs space-x-2 whitespace-nowrap">
                                <a href="<?= BASE_URL . '/' . htmlspecialchars($n['arquivo_url']) ?>" target="_blank" class="text-red-600 hover:underline font-semibold">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </a>
                                <?php if (!empty($n['arquivo_xml_url'])): ?>
                                <a href="<?= BASE_URL . '/' . htmlspecialchars($n['arquivo_xml_url']) ?>" target="_blank" class="text-blue-600 hover:underline font-semibold">
                                    <i class="fas fa-file-code"></i> XML
                                </a>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>/admin/editarNota/<?= (int)$n['id'] ?>" class="text-indigo-600 hover:text-indigo-900 font-semibold">Editar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>