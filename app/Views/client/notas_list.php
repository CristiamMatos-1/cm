<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-receipt text-emerald-600 mr-2"></i> Minhas Notas Fiscais (PDF / XML)</h2>
    <p class="text-sm text-gray-500">Repositório exclusivo com todas as Notas Fiscais (NFS-e / NF-e) emitidas pela DevSolutio para sua empresa ou CPF.</p>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden border-t-4 border-emerald-500">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tipo / Número NF</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Emissão</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Valor</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Chave / Observações</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Downloads</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($notas)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-file-invoice text-4xl mb-3 text-gray-300"></i>
                            <p>Nenhuma nota fiscal disponível para download no momento.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($notas as $n): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-4 text-sm">
                            <span class="inline-block bg-emerald-50 text-emerald-800 text-[11px] font-bold px-2 py-0.5 rounded mr-1"><?= Security::esc($n['tipo_nf'] ?? 'NFS-e') ?></span>
                            <strong class="text-gray-900">#<?= Security::esc($n['numero_nf']) ?></strong>
                        </td>
                        <td class="px-5 py-4 text-sm text-gray-600"><?= date('d/m/Y', strtotime((string)$n['data_emissao'])) ?></td>
                        <td class="px-5 py-4 text-sm font-semibold text-gray-900">R$ <?= number_format((float)$n['valor'], 2, ',', '.') ?></td>
                        <td class="px-5 py-4 text-xs text-gray-500 max-w-xs">
                            <?php if (!empty($n['chave_acesso'])): ?>
                                <div class="font-mono text-[11px] break-all text-gray-700"><?= Security::esc($n['chave_acesso']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($n['observacoes'])): ?>
                                <div class="mt-0.5"><?= Security::esc($n['observacoes']) ?></div>
                            <?php endif; ?>
                            <?php if (empty($n['chave_acesso']) && empty($n['observacoes'])): ?>-<?php endif; ?>
                        </td>
                        <td class="px-5 py-4 text-right text-xs space-x-2 whitespace-nowrap">
                            <?php if (!empty($n['arquivo_url'])): ?>
                                <a href="<?= Security::esc(BASE_URL . '/' . ltrim((string)$n['arquivo_url'], '/')) ?>" target="_blank" rel="noopener noreferrer" download class="inline-flex items-center bg-red-50 text-red-700 hover:bg-red-100 font-semibold px-3 py-1.5 rounded-lg">
                                    <i class="fas fa-file-pdf mr-1"></i> Baixar PDF
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($n['arquivo_xml_url'])): ?>
                                <a href="<?= Security::esc(BASE_URL . '/' . ltrim((string)$n['arquivo_xml_url'], '/')) ?>" target="_blank" rel="noopener noreferrer" download class="inline-flex items-center bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold px-3 py-1.5 rounded-lg">
                                    <i class="fas fa-file-code mr-1"></i> Baixar XML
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

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
