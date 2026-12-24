<?php
use app\Helpers\Security;
use app\Helpers\UI;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposta de Marketing Digital — DevSolutio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .sheet { box-shadow: none !important; border: 0 !important; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen py-8 px-4 text-gray-800">
    <div class="max-w-4xl mx-auto">
        <?php if (!$projeto): ?>
            <div class="bg-white rounded-xl shadow p-8 text-center">
                <h1 class="text-2xl font-bold text-red-700 mb-2">Link de Proposta Inválido</h1>
                <p class="text-gray-600">Esta proposta não foi localizada ou o link informado está incorreto.</p>
            </div>
        <?php else:
            $canDecide = in_array($projeto['status'], ['proposta', 'ajuste_solicitado'], true);
            $flashList = $_SESSION['flash'] ?? [];
            unset($_SESSION['flash']);
        ?>
            <div class="no-print flex flex-wrap justify-between items-center gap-2 mb-4">
                <a href="<?= BASE_URL ?>/auth" class="text-xs text-blue-800 hover:underline font-medium">
                    <i class="fas fa-sign-in-alt mr-1"></i> Acessar Portal do Cliente
                </a>
                <div class="flex gap-2">
                    <a href="<?= BASE_URL ?>/m/marketing/imprimirPublica/<?= rawurlencode($projeto['token_aprovacao']) ?>" target="_blank" class="bg-blue-900 text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-blue-950">
                        <i class="fas fa-print mr-1"></i> Imprimir (A4 Timbrado)
                    </a>
                    <a href="<?= BASE_URL ?>/m/marketing/pdfPublica/<?= rawurlencode($projeto['token_aprovacao']) ?>" class="bg-red-600 text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
                    </a>
                </div>
            </div>

            <?php foreach ($flashList as $fl): ?>
                <div class="mb-4 p-4 rounded-lg text-sm font-medium <?= ($fl['type'] ?? '') === 'success' ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-red-100 text-red-800 border border-red-300' ?>">
                    <?= Security::esc($fl['message'] ?? '') ?>
                </div>
            <?php endforeach; ?>

            <div class="sheet bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
                <!-- Cabeçalho Institucional -->
                <div class="bg-gradient-to-r from-blue-950 via-blue-900 to-indigo-900 text-white p-7">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <p class="text-xs uppercase tracking-widest text-blue-200 font-semibold">DevSolutio · Proposta de Marketing Digital</p>
                            <h1 class="text-2xl sm:text-3xl font-extrabold mt-1"><?= Security::esc($projeto['titulo']) ?></h1>
                            <p class="text-sm text-blue-100 mt-1">
                                Preparada para: <strong><?= Security::esc($projeto['cliente_nome']) ?></strong>
                                <?php if (!empty($projeto['cliente_cpf_cnpj'])): ?>
                                    (<?= Security::esc($projeto['cliente_cpf_cnpj']) ?>)
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="text-left sm:text-right shrink-0">
                            <span class="inline-block px-3.5 py-1.5 rounded-full text-xs font-bold bg-white text-blue-950">
                                <?= Security::esc($projetoStatuses[$projeto['status']] ?? $projeto['status']) ?>
                            </span>
                            <p class="text-xs text-blue-200 mt-2">Proposta #<?= (int)$projeto['id'] ?> &middot; Emitida em <?= UI::date($projeto['created_at']) ?></p>
                        </div>
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-7">
                    <!-- 1. OBJETIVOS, ESCOPO E ENTREGÁVEIS -->
                    <?php if (!empty($projeto['objetivos'])): ?>
                    <section>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5 mb-2">1. Objetivos e Metas</h2>
                        <div class="p-4 bg-emerald-50/60 border border-emerald-100 rounded-xl whitespace-pre-wrap text-sm leading-relaxed"><?= Security::esc($projeto['objetivos']) ?></div>
                    </section>
                    <?php endif; ?>

                    <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5 mb-2">Escopo dos Serviços</h2>
                            <div class="p-4 bg-gray-50 border rounded-xl whitespace-pre-wrap text-sm leading-relaxed"><?= Security::esc($projeto['escopo']) ?></div>
                        </div>
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5 mb-2">Entregáveis Previstos</h2>
                            <div class="p-4 bg-gray-50 border rounded-xl whitespace-pre-wrap text-sm leading-relaxed"><?= Security::esc($projeto['entregaveis']) ?></div>
                        </div>
                    </section>

                    <?php if (!empty($projeto['cronograma'])): ?>
                    <section>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5 mb-2">Cronograma e Vigência</h2>
                        <div class="p-4 bg-blue-50/50 border border-blue-100 rounded-xl whitespace-pre-wrap text-sm leading-relaxed"><?= Security::esc($projeto['cronograma']) ?></div>
                        <div class="flex flex-wrap gap-4 text-xs text-gray-600 mt-2">
                            <?php if (!empty($projeto['prazo_contrato_meses'])): ?>
                                <span><i class="far fa-clock mr-1"></i> Vigência sugerida: <strong><?= (int)$projeto['prazo_contrato_meses'] ?> meses</strong></span>
                            <?php endif; ?>
                            <?php if (!empty($projeto['data_inicio'])): ?>
                                <span><i class="far fa-calendar-check mr-1"></i> Início previsto: <strong><?= UI::date($projeto['data_inicio']) ?></strong></span>
                            <?php endif; ?>
                            <?php if (!empty($projeto['data_previsao_fim'])): ?>
                                <span><i class="far fa-calendar-alt mr-1"></i> Previsão de ciclo: <strong><?= UI::date($projeto['data_previsao_fim']) ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <?php if (!empty($projeto['documento_projeto'])): ?>
                    <section>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-indigo-900 border-b pb-1.5 mb-2">Redação &amp; Planejamento Detalhado do Projeto</h2>
                        <div class="p-4 bg-indigo-50/40 border border-indigo-100 rounded-xl whitespace-pre-wrap text-sm leading-relaxed text-gray-800"><?= Security::esc($projeto['documento_projeto']) ?></div>
                    </section>
                    <?php endif; ?>

                    <!-- 2. QUADRO FINANCEIRO TRANSPARENTE: DEVSOLUTIO VS PLATAFORMAS -->
                    <section class="space-y-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5">Demonstrativo Financeiro Transparente</h2>

                        <!-- Bloco A: Valores pagos à DevSolutio -->
                        <div class="rounded-xl border-2 border-blue-200 bg-blue-50/40 p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                <h3 class="font-bold text-blue-950 text-base"><i class="fas fa-building text-blue-700 mr-2"></i> A) Valores do Projeto Pagos à DevSolutio</h3>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-100 text-blue-900">Honorários de Gestão & Execução</span>
                            </div>
                            <table class="w-full text-sm">
                                <tbody class="divide-y divide-blue-100">
                                    <tr>
                                        <td class="py-2 text-gray-700">
                                            Honorários de Marketing Digital (<?= $projeto['tipo_cobranca'] === 'mensal' ? 'Mensalidade — vencimento todo dia ' . (int)$projeto['dia_vencimento'] : 'Pagamento Único' ?>)
                                        </td>
                                        <td class="py-2 text-right font-bold text-blue-950"><?= UI::money($resumoFinanceiro['devsolutio_fee']) ?></td>
                                    </tr>
                                    <?php if ($resumoFinanceiro['devsolutio_setup'] > 0): ?>
                                    <tr>
                                        <td class="py-2 text-gray-700">Taxa de Setup / Implantação Inicial (pagamento único)</td>
                                        <td class="py-2 text-right font-bold text-blue-950"><?= UI::money($resumoFinanceiro['devsolutio_setup']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr class="font-bold text-base">
                                        <td class="pt-3 text-blue-950">Subtotal pago à DevSolutio (1º ciclo)</td>
                                        <td class="pt-3 text-right text-blue-950"><?= UI::money($resumoFinanceiro['devsolutio_primeiro_mes']) ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Bloco B: Valores pagos diretamente às Plataformas -->
                        <div class="rounded-xl border-2 border-purple-200 bg-purple-50/40 p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                <h3 class="font-bold text-purple-950 text-base"><i class="fas fa-ad text-purple-700 mr-2"></i> B) Valores Pagos Diretamente às Plataformas</h3>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-purple-100 text-purple-900">Pago direto pelo cliente às plataformas</span>
                            </div>

                            <?php if (empty($plataformas)): ?>
                                <p class="text-sm text-gray-600">Sem verba de mídia externa prevista nesta proposta.</p>
                            <?php else: ?>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm">
                                        <thead>
                                            <tr class="text-left text-xs uppercase text-purple-800 border-b border-purple-200">
                                                <th class="py-2 pr-3">Plataforma</th>
                                                <th class="py-2 pr-3">Frequência</th>
                                                <th class="py-2 pr-3">Forma de Pagamento</th>
                                                <th class="py-2 text-right">Valor Previsto</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-purple-100">
                                            <?php foreach ($plataformas as $pl): ?>
                                            <tr>
                                                <td class="py-2.5 pr-3">
                                                    <div class="font-semibold text-gray-900"><?= Security::esc($pl['plataforma']) ?></div>
                                                    <?php if (!empty($pl['observacao'])): ?>
                                                        <div class="text-xs text-gray-500"><?= Security::esc($pl['observacao']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2.5 pr-3 text-gray-700"><?= $pl['tipo_cobranca'] === 'mensal' ? 'Mensal' : 'Único' ?></td>
                                                <td class="py-2.5 pr-3 text-xs text-gray-600"><?= Security::esc($pl['forma_pagamento'] ?: 'Direto na plataforma') ?></td>
                                                <td class="py-2.5 text-right font-bold text-purple-950"><?= UI::money($pl['valor']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="font-bold text-base">
                                                <td colspan="3" class="pt-3 text-purple-950">Subtotal pago diretamente às Plataformas</td>
                                                <td class="pt-3 text-right text-purple-950"><?= UI::money($resumoFinanceiro['plataformas_total']) ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                            <p class="text-xs text-purple-800 mt-3 bg-white/80 p-2.5 rounded border border-purple-100">
                                <i class="fas fa-info-circle mr-1"></i> <strong>Importante:</strong> Os valores acima são pagos diretamente pelo cliente nas contas oficiais de cada plataforma (cartão de crédito, Pix ou boleto da própria plataforma) e <strong>não</strong> são repassados à DevSolutio.
                            </p>
                        </div>

                        <!-- Bloco C: Resumo Consolidado -->
                        <div class="rounded-xl bg-emerald-900 text-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <p class="text-xs uppercase tracking-wider text-emerald-200 font-semibold">Resumo Consolidado do Investimento (A + B)</p>
                                <p class="text-sm text-emerald-100 mt-1">
                                    DevSolutio: <strong><?= UI::money($resumoFinanceiro['devsolutio_primeiro_mes']) ?></strong>
                                    + Plataformas: <strong><?= UI::money($resumoFinanceiro['plataformas_total']) ?></strong>
                                </p>
                                <?php if ($resumoFinanceiro['investimento_mensal_recorrente'] > 0): ?>
                                    <p class="text-xs text-emerald-200 mt-1">Recorrência mensal estimada a partir do 2º mês: <?= UI::money($resumoFinanceiro['investimento_mensal_recorrente']) ?>/mês</p>
                                <?php endif; ?>
                            </div>
                            <div class="text-left sm:text-right">
                                <p class="text-xs uppercase text-emerald-200">Investimento Total (1º Ciclo)</p>
                                <p class="text-3xl font-extrabold"><?= UI::money($resumoFinanceiro['investimento_total_primeiro_mes']) ?></p>
                            </div>
                        </div>
                    </section>

                    <!-- 3. ETAPAS PREVISTAS -->
                    <?php if (!empty($etapas)): ?>
                    <section>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5 mb-3">Etapas de Execução (Timeline)</h2>
                        <div class="space-y-2">
                            <?php foreach ($etapas as $e): ?>
                                <div class="p-3 bg-gray-50 rounded-lg border text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                    <div>
                                        <strong class="text-blue-900">#<?= (int)$e['ordem'] ?></strong>
                                        <span class="font-semibold text-gray-800 ml-1"><?= Security::esc($e['titulo']) ?></span>
                                        <?php if (!empty($e['descricao'])): ?>
                                            <p class="text-xs text-gray-500 mt-0.5"><?= Security::esc($e['descricao']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($e['prazo'])): ?>
                                        <span class="text-xs text-gray-500 shrink-0">Prazo: <?= UI::date($e['prazo']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <!-- 4. CONDIÇÕES COMERCIAIS -->
                    <?php if (!empty($projeto['condicoes_comerciais'])): ?>
                    <section>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-blue-900 border-b pb-1.5 mb-2">Condições Comerciais e Termos</h2>
                        <div class="p-4 bg-gray-50 border rounded-xl whitespace-pre-wrap text-xs text-gray-600 leading-relaxed"><?= Security::esc($projeto['condicoes_comerciais']) ?></div>
                    </section>
                    <?php endif; ?>

                    <!-- 5. FORMULÁRIO DE AUTORIZAÇÃO AUDITADA -->
                    <?php if ($canDecide): ?>
                        <form action="<?= BASE_URL ?>/m/marketing/decidirProposta" method="POST" class="no-print border-t-2 border-gray-200 pt-6 space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                            <input type="hidden" name="token" value="<?= Security::esc($projeto['token_aprovacao']) ?>">
                            <input type="hidden" name="return_to" value="public">

                            <h2 class="text-lg font-bold text-gray-900">Autorização Eletrônica da Proposta</h2>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome Completo de quem está autorizando *</label>
                                    <input type="text" name="autorizador_nome" required value="<?= Security::esc($projeto['cliente_nome']) ?>" placeholder="Seu nome completo" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Observações ou Ajustes Desejados (opcional)</label>
                                    <input type="text" name="observacao" placeholder="Alguma observação ou pedido de ajuste..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                            </div>

                            <label class="flex items-start gap-2.5 p-4 rounded-xl bg-blue-50/70 border border-blue-200 text-xs text-gray-800 cursor-pointer">
                                <input type="checkbox" name="aceite_termos" value="1" class="mt-0.5 rounded text-green-600">
                                <span>
                                    Li integralmente esta proposta de Marketing Digital e <strong>autorizo a execução do projeto</strong>, declarando ciência e concordância com:
                                    (1) os valores pagos à <strong>DevSolutio</strong> (<?= UI::money($resumoFinanceiro['devsolutio_primeiro_mes']) ?> no 1º ciclo),
                                    (2) os valores investidos diretamente às <strong>plataformas</strong> (<?= UI::money($resumoFinanceiro['plataformas_total']) ?>) pagos diretamente pelo cliente às respectivas plataformas, e
                                    (3) o escopo, entregáveis e condições comerciais acima.
                                </span>
                            </label>

                            <div class="flex flex-col sm:flex-row gap-3">
                                <button type="submit" name="acao" value="aprovado" class="flex-1 bg-green-600 text-white py-3.5 px-5 rounded-xl font-bold hover:bg-green-700 shadow">
                                    <i class="fas fa-check-circle mr-2"></i> Autorizar Proposta e Iniciar Projeto
                                </button>
                                <button type="submit" name="acao" value="ajuste_solicitado" class="sm:w-60 bg-orange-500 text-white py-3.5 px-5 rounded-xl font-bold hover:bg-orange-600">
                                    <i class="fas fa-edit mr-2"></i> Solicitar Ajustes
                                </button>
                            </div>
                            <p class="text-[11px] text-gray-400 text-center">
                                Para segurança jurídica de ambas as partes, sua decisão registra automaticamente nome, data, hora, endereço IP e navegador em log de auditoria.
                            </p>
                        </form>
                    <?php else: ?>
                        <div class="p-5 rounded-xl bg-green-50 border border-green-200 text-green-900 space-y-1">
                            <p class="font-bold text-base"><i class="fas fa-check-circle text-green-600 mr-2"></i> Proposta Autorizada Eletronicamente</p>
                            <p class="text-sm">
                                Autorizada em <strong><?= UI::date($projeto['aprovado_em'] ?? $projeto['updated_at'], true) ?></strong>
                                <?php if (!empty($projeto['autorizado_por_nome'])): ?>
                                    por <strong><?= Security::esc($projeto['autorizado_por_nome']) ?></strong>
                                <?php endif; ?>.
                            </p>
                            <?php if (!empty($logs)): $last = $logs[0]; ?>
                                <p class="text-xs text-green-700 font-mono">Registro de auditoria: IP <?= Security::esc($last['ip_address']) ?> &middot; <?= UI::date($last['created_at'], true) ?></p>
                            <?php endif; ?>
                            <p class="text-xs text-green-800 pt-2 no-print">
                                <a href="<?= BASE_URL ?>/m/marketing/ver/<?= (int)$projeto['id'] ?>" class="underline font-semibold">Acessar painel e timeline do projeto em tempo real →</a>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
