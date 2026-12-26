<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<!-- Adiciona estilo CSS apenas para a impressão (Oculta botões e menus) -->
<style>
    @media print {
        #sidebar, header, .no-print { display: none !important; }
        main { background-color: white !important; padding: 0 !important; }
        .print-break { page-break-before: always; }
        .shadow-sm { box-shadow: none !important; }
        .bg-gray-50 { background-color: transparent !important; }
        .border { border: 1px solid #ddd !important; }
    }
</style>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4 no-print">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Central de Relatórios &amp; Qualidade (ISO/IEC)</h2>
        <p class="text-xs text-gray-500 mt-0.5">Indicadores operacionais (ISO/IEC 25020), trilha de auditoria (ISO/IEC 33000) e gestão da qualidade (ISO 9001).</p>
    </div>
    <button onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded shadow hover:bg-gray-900 transition-colors text-sm font-medium">
        <i class="fas fa-print mr-1"></i> Imprimir Relatórios
    </button>
</div>

<?php $qm = $quality_metrics ?? []; ?>
<!-- Bloco ISO/IEC 25020: Métricas de Qualidade do Sistema e Operação -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-bold text-gray-800 uppercase tracking-wider text-sm">
            <i class="fas fa-award mr-2 text-corpBlue-600"></i> Indicadores de Qualidade (ISO/IEC 25020 &amp; ISO 9001)
        </h3>
        <span class="text-xs text-gray-500">Atualizado em tempo real a partir do banco de dados</span>
    </div>
    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200">
            <span class="block text-xs font-bold uppercase text-blue-800">Tempo Médio Atendimento ITSM</span>
            <strong class="text-2xl font-extrabold text-blue-950"><?= number_format((float)($qm['itsm_tempo_medio_horas'] ?? 0), 2, ',', '.') ?> h</strong>
            <span class="block text-xs text-blue-700 mt-1">Resolução: <?= (int)($qm['itsm_finalizados'] ?? 0) ?>/<?= (int)($qm['itsm_total_chamados'] ?? 0) ?> chamados (<?= number_format((float)($qm['itsm_taxa_resolucao_pct'] ?? 0), 1, ',', '.') ?>%)</span>
        </div>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
            <span class="block text-xs font-bold uppercase text-emerald-800">Taxa de Aprovação de Orçamentos</span>
            <strong class="text-2xl font-extrabold text-emerald-950"><?= number_format((float)($qm['orc_taxa_aprovacao_pct'] ?? 0), 1, ',', '.') ?>%</strong>
            <span class="block text-xs text-emerald-700 mt-1"><?= (int)($qm['orc_aprovados'] ?? 0) ?> aprovados · <?= (int)($qm['orc_rejeitados'] ?? 0) ?> rejeitados · <?= (int)($qm['orc_total'] ?? 0) ?> total</span>
        </div>
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
            <span class="block text-xs font-bold uppercase text-amber-900">Taxa de Erros de Integração</span>
            <strong class="text-2xl font-extrabold text-amber-950"><?= number_format((float)($qm['integracoes_taxa_erro_pct'] ?? 0), 1, ',', '.') ?>%</strong>
            <span class="block text-xs text-amber-800 mt-1"><?= (int)($qm['integracoes_erros'] ?? 0) ?> falhas em <?= (int)($qm['integracoes_total'] ?? 0) ?> eventos (Notificações + Mercado Pago)</span>
        </div>
        <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200">
            <span class="block text-xs font-bold uppercase text-indigo-900">Conformidade Fiscal NF-e (Catálogo)</span>
            <strong class="text-2xl font-extrabold text-indigo-950"><?= number_format((float)($qm['catalogo_conformidade_nfe'] ?? 0), 1, ',', '.') ?>%</strong>
            <span class="block text-xs text-indigo-800 mt-1"><?= (int)($qm['catalogo_com_ncm'] ?? 0) ?>/<?= (int)($qm['catalogo_total_produtos'] ?? 0) ?> produtos ativos com NCM classificado</span>
        </div>
        <div class="p-4 rounded-xl bg-purple-50 border border-purple-200">
            <span class="block text-xs font-bold uppercase text-purple-900">Requisitos ISO/IEC/IEEE 29148</span>
            <strong class="text-2xl font-extrabold text-purple-950"><?= number_format((float)($qm['projetos_com_requisitos_pct'] ?? 0), 1, ',', '.') ?>%</strong>
            <span class="block text-xs text-purple-800 mt-1">Projetos de software com requisitos/critérios de aceite documentados</span>
        </div>
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
            <span class="block text-xs font-bold uppercase text-slate-700">Trilha de Auditoria (ISO/IEC 33000)</span>
            <strong class="text-2xl font-extrabold text-slate-900"><?= (int)($qm['audit_logs_30d'] ?? 0) ?> eventos</strong>
            <span class="block text-xs text-slate-600 mt-1">Registros auditáveis gravados nos últimos 30 dias</span>
        </div>
    </div>
</div>

<!-- Bloco ISO/IEC 33000: Trilha de Auditoria Recente -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-bold text-gray-800 uppercase tracking-wider text-sm">
            <i class="fas fa-shield-alt mr-2 text-emerald-600"></i> Trilha de Auditoria de Processos (ISO/IEC 33000)
        </h3>
        <span class="text-xs text-gray-500">Últimas 20 ações críticas registradas</span>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-xs">
            <thead>
                <tr>
                    <th class="px-3 py-2 text-left font-bold text-gray-700">Data/Hora</th>
                    <th class="px-3 py-2 text-left font-bold text-gray-700">Usuário (Perfil)</th>
                    <th class="px-3 py-2 text-left font-bold text-gray-700">Módulo / Ação</th>
                    <th class="px-3 py-2 text-left font-bold text-gray-700">Resumo</th>
                    <th class="px-3 py-2 text-left font-bold text-gray-700">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($audit_logs)): ?>
                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Nenhum evento de auditoria registrado ainda. As próximas operações críticas aparecerão aqui automaticamente.</td></tr>
                <?php else: foreach ($audit_logs as $al): ?>
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap font-mono text-gray-600"><?= date('d/m/Y H:i', strtotime((string)$al['created_at'])) ?></td>
                        <td class="px-3 py-2 whitespace-nowrap font-semibold text-gray-800"><?= htmlspecialchars((string)($al['user_nome'] ?? 'Sistema')) ?> <span class="text-gray-500 font-normal">(<?= htmlspecialchars((string)($al['user_perfil'] ?? '-')) ?>)</span></td>
                        <td class="px-3 py-2 whitespace-nowrap"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-mono"><?= htmlspecialchars((string)$al['modulo']) ?></span> · <?= htmlspecialchars((string)$al['acao']) ?></td>
                        <td class="px-3 py-2 text-gray-700"><?= htmlspecialchars((string)$al['resumo']) ?></td>
                        <td class="px-3 py-2 whitespace-nowrap font-mono text-gray-500"><?= htmlspecialchars((string)($al['ip_address'] ?? '-')) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Relatório 1: Balanço de Clientes -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <h3 class="font-bold text-gray-800 uppercase tracking-wider text-sm"><i class="fas fa-users mr-2 text-indigo-500"></i> Relatório Analítico de Clientes</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left font-bold text-gray-700">Cliente / Razão Social</th>
                    <th class="px-4 py-2 text-left font-bold text-gray-700">Documento</th>
                    <th class="px-4 py-2 text-center font-bold text-gray-700">Chamados Abertos</th>
                    <th class="px-4 py-2 text-center font-bold text-gray-700">Contratos SLA Ativos</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($clientes as $c): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900"><?= htmlspecialchars($c['nome']) ?></td>
                    <td class="px-4 py-3 text-gray-600 font-mono"><?= htmlspecialchars($c['cpf_cnpj']) ?></td>
                    <td class="px-4 py-3 text-center text-gray-800 font-bold"><?= $c['total_chamados'] ?></td>
                    <td class="px-4 py-3 text-center text-gray-800 font-bold"><?= $c['total_contratos'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Relatório 2: Tempo de Serviços e Horas Trabalhadas -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 print-break">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <h3 class="font-bold text-gray-800 uppercase tracking-wider text-sm"><i class="fas fa-clock mr-2 text-green-500"></i> Relatório de Serviços Executados e Tempo Gasto</h3>
    </div>
    <div class="p-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left font-bold text-gray-700">Ref.</th>
                    <th class="px-4 py-2 text-left font-bold text-gray-700">Cliente / Serviço</th>
                    <th class="px-4 py-2 text-left font-bold text-gray-700">Técnico</th>
                    <th class="px-4 py-2 text-center font-bold text-gray-700">Tempo de Execução</th>
                    <th class="px-4 py-2 text-left font-bold text-gray-700">Data Fechamento</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($servicos)): ?>
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Nenhum serviço finalizado no sistema.</td></tr>
                <?php else: ?>
                    <?php 
                        $totalMinutosGlobais = 0;
                        foreach ($servicos as $s): 
                            $minutos = (int)$s['tempo_minutos'];
                            $totalMinutosGlobais += $minutos;
                            
                            $horas = floor($minutos / 60);
                            $minutos_restantes = $minutos % 60;
                            $tempoFormatado = sprintf("%02d:%02d h", $horas, $minutos_restantes);
                    ?>
                    <tr>
                        <td class="px-4 py-3 text-gray-500 font-mono">#<?= $s['id'] ?></td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-800"><?= htmlspecialchars($s['cliente_nome']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($s['tipo_servico']) ?> (<?= ucfirst($s['atendimento']) ?>)</div>
                        </td>
                        <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($s['tecnico_nome'] ?? 'Admin') ?></td>
                        <td class="px-4 py-3 text-center font-bold text-indigo-600 bg-indigo-50 rounded"><?= $tempoFormatado ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y H:i', strtotime($s['closed_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <!-- Linha de Totalização -->
                    <tr class="bg-gray-50 border-t-2 border-gray-300">
                        <td colspan="3" class="px-4 py-3 text-right font-bold text-gray-800 uppercase text-xs">Total de Horas Trabalhadas:</td>
                        <td class="px-4 py-3 text-center font-bold text-green-700 text-lg">
                            <?php 
                                $hTotal = floor($totalMinutosGlobais / 60);
                                $mTotal = $totalMinutosGlobais % 60;
                                echo sprintf("%02d:%02d h", $hTotal, $mTotal);
                            ?>
                        </td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>