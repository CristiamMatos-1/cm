<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<?php if (!empty($valoresAbertosQtd)): ?>
<div class="mb-5 p-4 sm:p-5 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
    <div class="flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 shrink-0 rounded-full bg-amber-500 text-white flex items-center justify-center"><i class="fas fa-wallet"></i></span>
        <div class="min-w-0">
            <p class="text-sm font-bold text-amber-950">Você possui <?= (int)$valoresAbertosQtd ?> valor(es) em aberto</p>
            <p class="text-xs text-amber-800">Total pendente: <strong>R$ <?= number_format((float)($valoresAbertosTotal ?? 0), 2, ',', '.') ?></strong></p>
        </div>
    </div>
    <a href="<?= BASE_URL ?>/m/pagamentos" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm whitespace-nowrap shrink-0">
        <i class="fas fa-credit-card mr-1.5"></i> Acessar Valores em Aberto &rarr;
    </a>
</div>
<?php endif; ?>

<!-- Cards de Acesso Rápido — Portal do Cliente DevSolutio -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <a href="<?= BASE_URL ?>/client/chamados" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-corpBlue-500 hover:shadow transition-shadow block min-w-0">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-semibold uppercase truncate">Chamados</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)$totalChamados ?></p>
                <span class="text-xs text-corpBlue-600 font-semibold whitespace-nowrap inline-block mt-1">Abrir / Acompanhar &rarr;</span>
            </div>
            <div class="w-11 h-11 shrink-0 bg-blue-50 text-corpBlue-600 rounded-full flex items-center justify-center"><i class="fas fa-headset text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/orcamentos" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500 hover:shadow transition-shadow block min-w-0">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-semibold uppercase truncate">Orçamentos Pendentes</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)($orcamentosPendentes ?? 0) ?></p>
                <span class="text-xs text-amber-700 font-semibold whitespace-nowrap inline-block mt-1">Aprovar / Pagar &rarr;</span>
            </div>
            <div class="w-11 h-11 shrink-0 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center"><i class="fas fa-calculator text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/contratos" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-500 hover:shadow transition-shadow block min-w-0">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-semibold uppercase truncate">Contratos Ativos</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)($contratosAtivos ?? 0) ?></p>
                <span class="text-xs text-emerald-700 font-semibold whitespace-nowrap inline-block mt-1">Quitar Mensalidade &rarr;</span>
            </div>
            <div class="w-11 h-11 shrink-0 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center"><i class="fas fa-file-contract text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/notas" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-teal-500 hover:shadow transition-shadow block min-w-0">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-semibold uppercase truncate">Notas Fiscais</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)($totalNotas ?? 0) ?></p>
                <span class="text-xs text-teal-700 font-semibold whitespace-nowrap inline-block mt-1">Baixar PDF / XML &rarr;</span>
            </div>
            <div class="w-11 h-11 shrink-0 bg-teal-50 text-teal-600 rounded-full flex items-center justify-center"><i class="fas fa-receipt text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-corpBlue-300 hover:shadow-sm transition-all flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 shrink-0 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center"><i class="fas fa-laptop-medical"></i></span>
        <div class="min-w-0">
            <p class="text-sm font-bold text-gray-800 truncate">Ordens de Serviço (OS)</p>
            <p class="text-xs text-gray-500 truncate">Bancada, laudos e histórico</p>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/m/marketing" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-indigo-300 hover:shadow-sm transition-all flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 shrink-0 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fas fa-bullhorn"></i></span>
        <div class="min-w-0">
            <p class="text-sm font-bold text-gray-800 truncate">Marketing Digital</p>
            <p class="text-xs text-gray-500 truncate">Propostas, etapas e PDF</p>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/projetos" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-purple-300 hover:shadow-sm transition-all flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 shrink-0 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center"><i class="fas fa-code"></i></span>
        <div class="min-w-0">
            <p class="text-sm font-bold text-gray-800 truncate">Engenharia de Software</p>
            <p class="text-xs text-gray-500 truncate"><?= (int)($totalProjetos ?? 0) ?> projeto(s) e laudos</p>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/patrimonio" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-sky-300 hover:shadow-sm transition-all flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 shrink-0 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center"><i class="fas fa-server"></i></span>
        <div class="min-w-0">
            <p class="text-sm font-bold text-gray-800 truncate">Meu Patrimônio</p>
            <p class="text-xs text-gray-500 truncate">Equipamentos e licenças</p>
        </div>
    </a>
</div>

<?php if (!empty($informacoesCliente)): ?>
<!-- Informações da DevSolutio para o Cliente -->
<div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl shadow-sm p-5 sm:p-6 mb-6 min-w-0">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
        <div class="flex items-start sm:items-center gap-3 text-blue-900 min-w-0">
            <span class="w-9 h-9 shrink-0 rounded-full bg-blue-600 text-white flex items-center justify-center text-sm shadow-sm">
                <i class="fas fa-key"></i>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold leading-snug">Informações, Senhas e Controles de Acesso (DevSolutio)</h2>
                <p class="text-xs text-blue-700">Dados confidenciais e orientações do seu perfil de atendimento</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="<?= BASE_URL ?>/client/imprimirInformacoes" target="_blank" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                <i class="fas fa-print mr-1"></i> Imprimir (A4)
            </a>
            <a href="<?= BASE_URL ?>/client/pdfInformacoes" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                <i class="fas fa-file-pdf mr-1"></i> PDF
            </a>
            <a href="<?= BASE_URL ?>/client/perfil" class="text-xs font-semibold text-blue-700 hover:text-blue-900 underline whitespace-nowrap">
                Ver perfil
            </a>
        </div>
    </div>
    <div class="bg-white/95 border border-blue-100 rounded-lg p-4 text-sm text-gray-700 leading-relaxed rich-content max-w-full overflow-x-auto"><?= \app\Helpers\Security::renderRichHtml($informacoesCliente) ?></div>
</div>
<?php endif; ?>

<!-- Seção Principal -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 sm:p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-800">Últimos Chamados</h2>
        <a href="<?= BASE_URL ?>/client/chamados" class="text-sm text-corpBlue-600 hover:text-corpBlue-800 font-medium">Ver todos</a>
    </div>

    <div class="overflow-x-auto">
        <table class="responsive-table min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo de Serviço</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data</th>
                    <th class="px-4 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($ultimosChamados)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">Nenhum chamado encontrado.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($ultimosChamados as $chamado): ?>
                    <tr class="hover:bg-gray-50">
                        <td data-label="ID" class="px-4 py-3.5 whitespace-nowrap text-sm font-semibold text-gray-900">#<?= (int)$chamado['id'] ?></td>
                        <td data-label="Serviço" class="px-4 py-3.5 text-sm text-gray-900"><?= htmlspecialchars((string)$chamado['tipo_servico']) ?></td>
                        <td data-label="Status" class="px-4 py-3.5 whitespace-nowrap text-sm">
                            <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?= $chamado['status'] === 'aberto' ? 'bg-yellow-100 text-yellow-800' : ($chamado['status'] === 'andamento' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                <?= ucfirst(htmlspecialchars((string)$chamado['status'])) ?>
                            </span>
                        </td>
                        <td data-label="Data" class="px-4 py-3.5 whitespace-nowrap text-sm text-gray-500"><?= date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) ?></td>
                        <td data-label="" class="cell-actions px-4 py-3.5 whitespace-nowrap text-right text-xs font-semibold space-x-2">
                            <a href="<?= BASE_URL ?>/client/imprimirChamado/<?= (int)$chamado['id'] ?>" target="_blank" class="text-corpBlue-600 hover:text-corpBlue-800" title="Imprimir A4"><i class="fas fa-print"></i></a>
                            <a href="<?= BASE_URL ?>/client/pdfChamado/<?= (int)$chamado['id'] ?>" class="text-red-600 hover:text-red-800" title="Baixar PDF"><i class="fas fa-file-pdf"></i></a>
                            <a href="<?= BASE_URL ?>/client/verChamado/<?= (int)$chamado['id'] ?>" class="text-corpBlue-600 hover:text-corpBlue-900">Detalhes</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>