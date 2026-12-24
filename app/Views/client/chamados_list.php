<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Meus Chamados</h2>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= BASE_URL ?>/client/perfil" class="border border-gray-300 bg-white text-gray-700 px-3 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm transition-colors">
            <i class="fas fa-id-card mr-1 text-corpBlue-600"></i> Meu Perfil
        </a>
        <a href="<?= BASE_URL ?>/client/novoChamado" class="bg-corpBlue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-semibold transition-colors">
            <i class="fas fa-plus mr-2"></i> Novo Chamado
        </a>
    </div>
</div>

<?php if (!empty($informacoesCliente)): ?>
<div class="bg-blue-50 border border-blue-200 rounded-xl p-4 sm:p-5 mb-6 min-w-0">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
        <h3 class="text-sm font-bold text-blue-900 flex items-center gap-2">
            <i class="fas fa-key text-blue-600 shrink-0"></i>
            Informações, Senhas e Controles de Acesso (DevSolutio)
        </h3>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="<?= BASE_URL ?>/client/imprimirInformacoes" target="_blank" class="px-2.5 py-1 rounded bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold whitespace-nowrap"><i class="fas fa-print mr-1"></i> Imprimir (A4)</a>
            <a href="<?= BASE_URL ?>/client/pdfInformacoes" class="px-2.5 py-1 rounded bg-red-600 hover:bg-red-700 text-white text-xs font-semibold whitespace-nowrap"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
            <a href="<?= BASE_URL ?>/client/perfil" class="text-xs font-medium text-blue-700 hover:underline">Abrir perfil</a>
        </div>
    </div>
    <div class="text-sm text-blue-950 bg-white/95 rounded-lg p-3.5 border border-blue-100 leading-relaxed rich-content max-w-full overflow-x-auto"><?= \app\Helpers\Security::renderRichHtml($informacoesCliente) ?></div>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="responsive-table min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-5 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-5 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo de Serviço</th>
                    <th class="px-5 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-5 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Abertura</th>
                    <th class="px-5 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($chamados)): ?>
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                        <p>Você ainda não abriu nenhum chamado.</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($chamados as $chamado): ?>
                    <tr class="hover:bg-gray-50">
                        <td data-label="ID" class="px-5 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">#<?= (int)$chamado['id'] ?></td>
                        <td data-label="Serviço" class="px-5 py-4 text-sm text-gray-900"><?= htmlspecialchars((string)$chamado['tipo_servico']) ?></td>
                        <td data-label="Status" class="px-5 py-4 whitespace-nowrap text-sm">
                            <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?= $chamado['status'] === 'aberto' ? 'bg-yellow-100 text-yellow-800' : ($chamado['status'] === 'andamento' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                <?= ucfirst(htmlspecialchars((string)$chamado['status'])) ?>
                            </span>
                        </td>
                        <td data-label="Abertura" class="px-5 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) ?></td>
                        <td data-label="" class="cell-actions px-5 py-4 whitespace-nowrap text-right text-xs font-semibold space-x-2">
                            <a href="<?= BASE_URL ?>/client/imprimirChamado/<?= (int)$chamado['id'] ?>" target="_blank" class="px-2 py-1 rounded bg-gray-100 text-gray-700 hover:bg-gray-200" title="Imprimir A4"><i class="fas fa-print"></i></a>
                            <a href="<?= BASE_URL ?>/client/pdfChamado/<?= (int)$chamado['id'] ?>" class="px-2 py-1 rounded bg-red-50 text-red-600 hover:bg-red-100" title="Baixar PDF"><i class="fas fa-file-pdf"></i></a>
                            <a href="<?= BASE_URL ?>/client/verChamado/<?= (int)$chamado['id'] ?>" class="px-2.5 py-1 rounded bg-corpBlue-50 text-corpBlue-700 hover:bg-corpBlue-100">Detalhes</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>