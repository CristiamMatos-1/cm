<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<!-- Cards de Acesso Rápido — Portal do Cliente DevSolutio -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="<?= BASE_URL ?>/client/chamados" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-corpBlue-500 hover:shadow transition-shadow block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase">Chamados</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)$totalChamados ?></p>
                <span class="text-xs text-corpBlue-600 font-semibold">Abrir / Acompanhar &rarr;</span>
            </div>
            <div class="p-3 bg-blue-50 text-corpBlue-600 rounded-full"><i class="fas fa-headset text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/orcamentos" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500 hover:shadow transition-shadow block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase">Orçamentos Pendentes</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)($orcamentosPendentes ?? 0) ?></p>
                <span class="text-xs text-amber-700 font-semibold">Aprovar / Pagar &rarr;</span>
            </div>
            <div class="p-3 bg-amber-50 text-amber-600 rounded-full"><i class="fas fa-calculator text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/contratos" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-500 hover:shadow transition-shadow block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase">Contratos Ativos</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)($contratosAtivos ?? 0) ?></p>
                <span class="text-xs text-emerald-700 font-semibold">Quitar Mensalidade &rarr;</span>
            </div>
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-full"><i class="fas fa-file-contract text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/notas" class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-teal-500 hover:shadow transition-shadow block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-gray-500 font-semibold uppercase">Notas Fiscais</p>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?= (int)($totalNotas ?? 0) ?></p>
                <span class="text-xs text-teal-700 font-semibold">Baixar PDF / XML &rarr;</span>
            </div>
            <div class="p-3 bg-teal-50 text-teal-600 rounded-full"><i class="fas fa-receipt text-lg"></i></div>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-corpBlue-300 hover:shadow-sm transition-all flex items-center gap-3">
        <span class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center"><i class="fas fa-laptop-medical"></i></span>
        <div>
            <p class="text-sm font-bold text-gray-800">Ordens de Serviço (OS)</p>
            <p class="text-xs text-gray-500">Bancada, laudos e histórico</p>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/m/marketing" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-indigo-300 hover:shadow-sm transition-all flex items-center gap-3">
        <span class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fas fa-bullhorn"></i></span>
        <div>
            <p class="text-sm font-bold text-gray-800">Marketing Digital</p>
            <p class="text-xs text-gray-500">Propostas, etapas e PDF</p>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/projetos" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-purple-300 hover:shadow-sm transition-all flex items-center gap-3">
        <span class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center"><i class="fas fa-code"></i></span>
        <div>
            <p class="text-sm font-bold text-gray-800">Engenharia de Software</p>
            <p class="text-xs text-gray-500"><?= (int)($totalProjetos ?? 0) ?> projeto(s) e laudos</p>
        </div>
    </a>

    <a href="<?= BASE_URL ?>/client/patrimonio" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:border-sky-300 hover:shadow-sm transition-all flex items-center gap-3">
        <span class="w-10 h-10 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center"><i class="fas fa-server"></i></span>
        <div>
            <p class="text-sm font-bold text-gray-800">Meu Patrimônio</p>
            <p class="text-xs text-gray-500">Equipamentos e licenças</p>
        </div>
    </a>
</div>

<?php if (!empty($informacoesCliente)): ?>
<!-- Informações da DevSolutio para o Cliente -->
<div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg shadow-sm p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
        <div class="flex items-center gap-2 text-blue-900">
            <span class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-sm">
                <i class="fas fa-key"></i>
            </span>
            <div>
                <h2 class="text-base font-bold leading-tight">Informações, Senhas e Controles de Acesso (DevSolutio)</h2>
                <p class="text-xs text-blue-700">Dados confidenciais e orientações do seu perfil de atendimento</p>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/client/perfil" class="text-xs font-semibold text-blue-700 hover:text-blue-900 underline">
            Ver meu perfil completo
        </a>
    </div>
    <div class="bg-white/90 border border-blue-100 rounded-md p-4 text-sm text-gray-700 leading-relaxed rich-content"><?= \app\Helpers\Security::renderRichHtml($informacoesCliente) ?></div>
</div>
<?php endif; ?>

<!-- Seção Principal -->
<div class="bg-white rounded-lg shadow-sm p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-800">Últimos Chamados</h2>
        <a href="<?= BASE_URL ?>/client/chamados" class="text-sm text-corpBlue-600 hover:text-corpBlue-800 font-medium">Ver todos</a>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo de Serviço</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data</th>
                    <th class="px-6 py-3 bg-gray-50"></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($ultimosChamados)): ?>
                <tr>
                    <td colspan="5" class="px-6 py-4 text-center text-gray-500">Nenhum chamado encontrado.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($ultimosChamados as $chamado): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#<?= htmlspecialchars($chamado['id']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($chamado['tipo_servico']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?= $chamado['status'] === 'aberto' ? 'bg-yellow-100 text-yellow-800' : ($chamado['status'] === 'andamento' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                <?= ucfirst(htmlspecialchars($chamado['status'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('d/m/Y H:i', strtotime($chamado['created_at'])) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="<?= BASE_URL ?>/client/verChamado/<?= $chamado['id'] ?>" class="text-corpBlue-600 hover:text-corpBlue-900">Detalhes</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>