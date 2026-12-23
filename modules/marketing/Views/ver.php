<?php
use app\Helpers\Security;
use app\Helpers\UI;

$etapaColors = [
    'briefing'     => 'bg-gray-100 text-gray-800',
    'planejamento' => 'bg-blue-100 text-blue-800',
    'producao'     => 'bg-purple-100 text-purple-800',
    'em_aprovacao' => 'bg-yellow-100 text-yellow-800',
    'concluido'    => 'bg-green-100 text-green-800',
];
$canClientAuthorize = !$isAdmin && in_array($projeto['status'], ['proposta', 'ajuste_solicitado'], true);
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h2 class="text-2xl font-bold text-gray-800"><?= Security::esc($projeto['titulo']) ?></h2>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                    <?= Security::esc($projetoStatuses[$projeto['status']] ?? $projeto['status']) ?>
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-1">
                Cliente: <strong><?= Security::esc($projeto['cliente_nome']) ?></strong>
                <?php if (!empty($projeto['prazo_contrato_meses'])): ?>
                    &middot; Vigência sugerida: <strong><?= (int)$projeto['prazo_contrato_meses'] ?> meses</strong>
                <?php endif; ?>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= Security::esc($approvalLink) ?>" target="_blank" class="bg-gray-800 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-gray-900">
                <i class="fas fa-file-alt mr-1"></i> Proposta Completa / Imprimir
            </a>
            <?php if ($isAdmin): ?>
                <a href="<?= BASE_URL ?>/m/marketing/editar/<?= (int)$projeto['id'] ?>" class="bg-blue-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-blue-700">
                    <i class="fas fa-edit mr-1"></i> Editar
                </a>
                <form action="<?= BASE_URL ?>/m/marketing/enviarPropostaEmail/<?= (int)$projeto['id'] ?>" method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <button type="submit" class="bg-emerald-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-emerald-700">
                        <i class="fas fa-envelope mr-1"></i> Enviar E-mail
                    </button>
                </form>
                <a href="<?= BASE_URL ?>/m/marketing/enviarWhatsApp/<?= (int)$projeto['id'] ?>" target="_blank" rel="noopener noreferrer" class="bg-green-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-green-700">
                    <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                </a>
                <a href="<?= BASE_URL ?>/m/financeiro-c6/nova?origem_tipo=marketing_mensalidade&origem_id=<?= (int)$projeto['id'] ?>&cliente_id=<?= (int)$projeto['cliente_id'] ?>&valor=<?= urlencode((string)$resumoFinanceiro['devsolutio_fee']) ?>"
                   class="bg-amber-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-amber-700"
                   title="Cobra exclusivamente os honorários devidos à DevSolutio">
                    <i class="fas fa-qrcode mr-1"></i> Cobrar DevSolutio (Pix C6)
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/marketing" class="bg-white border border-gray-300 text-gray-700 px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-1"></i> Voltar
            </a>
        </div>
    </div>

    <!-- QUADRO FINANCEIRO TRANSPARENTE: DEVSOLUTIO VS PLATAFORMAS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm border-l-4 border-corpBlue-600 p-5">
            <p class="text-xs font-bold uppercase text-corpBlue-700"><i class="fas fa-building mr-1"></i> Valores Pagos à DevSolutio</p>
            <p class="text-2xl font-extrabold text-corpBlue-900 mt-1">
                <?= UI::money($resumoFinanceiro['devsolutio_fee']) ?>
                <span class="text-xs font-normal text-gray-500"><?= $projeto['tipo_cobranca'] === 'mensal' ? '/mês (dia ' . (int)$projeto['dia_vencimento'] . ')' : '(valor único)' ?></span>
            </p>
            <?php if ($resumoFinanceiro['devsolutio_setup'] > 0): ?>
                <p class="text-xs text-gray-600 mt-1">+ Setup / Implantação (único): <strong><?= UI::money($resumoFinanceiro['devsolutio_setup']) ?></strong></p>
                <p class="text-xs text-corpBlue-800 font-semibold mt-0.5">1º ciclo DevSolutio: <?= UI::money($resumoFinanceiro['devsolutio_primeiro_mes']) ?></p>
            <?php else: ?>
                <p class="text-xs text-gray-500 mt-1">Honorários de gestão, estratégia e execução.</p>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-xl shadow-sm border-l-4 border-purple-600 p-5">
            <p class="text-xs font-bold uppercase text-purple-700"><i class="fas fa-ad mr-1"></i> Valores Pagos às Plataformas</p>
            <p class="text-2xl font-extrabold text-purple-900 mt-1"><?= UI::money($resumoFinanceiro['plataformas_total']) ?></p>
            <p class="text-xs text-gray-600 mt-1">
                Mensal: <strong><?= UI::money($resumoFinanceiro['plataformas_mensal']) ?></strong>
                <?php if ($resumoFinanceiro['plataformas_unico'] > 0): ?>
                    &middot; Único: <strong><?= UI::money($resumoFinanceiro['plataformas_unico']) ?></strong>
                <?php endif; ?>
            </p>
            <p class="text-[11px] text-purple-700 mt-1">Pago diretamente pelo cliente às plataformas (Meta, Google, etc.).</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border-l-4 border-emerald-600 p-5">
            <p class="text-xs font-bold uppercase text-emerald-700"><i class="fas fa-calculator mr-1"></i> Investimento Total Previsto</p>
            <p class="text-2xl font-extrabold text-emerald-900 mt-1"><?= UI::money($resumoFinanceiro['investimento_total_primeiro_mes']) ?></p>
            <p class="text-xs text-gray-600 mt-1">
                1º ciclo (DevSolutio + Plataformas)
            </p>
            <?php if ($resumoFinanceiro['investimento_mensal_recorrente'] > 0): ?>
                <p class="text-xs text-emerald-800 font-semibold mt-0.5">Mensal recorrente estimado: <?= UI::money($resumoFinanceiro['investimento_mensal_recorrente']) ?>/mês</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- AUTORIZAÇÃO DIRETA NO PORTAL DO CLIENTE (SE PENDENTE) -->
    <?php if ($canClientAuthorize): ?>
    <div class="bg-amber-50 border-2 border-amber-300 rounded-xl p-6 space-y-4">
        <div class="flex items-start gap-3">
            <i class="fas fa-file-signature text-2xl text-amber-600 mt-0.5"></i>
            <div>
                <h3 class="text-lg font-bold text-amber-900">Esta proposta aguarda sua leitura e autorização</h3>
                <p class="text-sm text-amber-800">Confira abaixo o escopo completo, os valores pagos à <strong>DevSolutio</strong> e os valores destinados diretamente às <strong>plataformas</strong>. Estando de acordo, autorize para iniciarmos o projeto.</p>
            </div>
        </div>

        <form action="<?= BASE_URL ?>/m/marketing/decidirProposta" method="POST" class="bg-white p-5 rounded-lg border border-amber-200 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
            <input type="hidden" name="token" value="<?= Security::esc($projeto['token_aprovacao']) ?>">
            <input type="hidden" name="projeto_id" value="<?= (int)$projeto['id'] ?>">
            <input type="hidden" name="return_to" value="portal">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nome Completo do Responsável pela Autorização *</label>
                    <input type="text" name="autorizador_nome" required value="<?= Security::esc($_SESSION['user_name'] ?? '') ?>" class="w-full px-3 py-2 text-sm border rounded-lg">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Observações ou Ajustes Solicitados (opcional)</label>
                    <input type="text" name="observacao" placeholder="Ex: Podemos iniciar na segunda-feira..." class="w-full px-3 py-2 text-sm border rounded-lg">
                </div>
            </div>

            <label class="flex items-start gap-2 text-xs text-gray-700 cursor-pointer bg-gray-50 p-3 rounded border">
                <input type="checkbox" name="aceite_termos" value="1" class="mt-0.5 rounded text-green-600">
                <span>Declaro que li todas as informações desta proposta e <strong>concordo com os honorários pagos à DevSolutio (<?= UI::money($resumoFinanceiro['devsolutio_primeiro_mes']) ?>)</strong> e com a <strong>verba de investimento paga diretamente às plataformas (<?= UI::money($resumoFinanceiro['plataformas_total']) ?>)</strong>, bem como com o escopo e condições comerciais descritos.</span>
            </label>

            <div class="flex flex-col sm:flex-row gap-3">
                <button type="submit" name="acao" value="aprovado" class="flex-1 bg-green-600 text-white py-2.5 px-4 rounded-lg font-bold text-sm hover:bg-green-700">
                    <i class="fas fa-check-circle mr-1"></i> Autorizar Proposta e Iniciar Projeto
                </button>
                <button type="submit" name="acao" value="ajuste_solicitado" class="sm:w-56 bg-orange-500 text-white py-2.5 px-4 rounded-lg font-bold text-sm hover:bg-orange-600">
                    <i class="fas fa-edit mr-1"></i> Solicitar Ajustes
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- DETALHAMENTO DAS PLATAFORMAS -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-3">
        <div class="flex items-center justify-between border-b pb-2">
            <h3 class="font-bold text-gray-800"><i class="fas fa-layer-group text-purple-600 mr-2"></i> Detalhamento dos Valores Pagos Diretamente às Plataformas</h3>
            <span class="text-xs font-semibold text-purple-800 bg-purple-50 px-2.5 py-1 rounded-full">Pagamento direto do cliente à plataforma</span>
        </div>
        <?php if (empty($plataformas)): ?>
            <p class="text-sm text-gray-500">Nenhuma verba de plataforma cadastrada separadamente neste projeto.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Plataforma</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Frequência</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Forma de Pagamento</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Observação</th>
                            <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">Valor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($plataformas as $pl): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-gray-900"><?= Security::esc($pl['plataforma']) ?></td>
                            <td class="px-4 py-2.5 text-gray-600"><?= $pl['tipo_cobranca'] === 'mensal' ? 'Mensal' : 'Único' ?></td>
                            <td class="px-4 py-2.5 text-xs text-gray-600"><?= Security::esc($pl['forma_pagamento'] ?: 'Direto na plataforma') ?></td>
                            <td class="px-4 py-2.5 text-xs text-gray-500"><?= Security::esc($pl['observacao'] ?: '-') ?></td>
                            <td class="px-4 py-2.5 text-right font-bold text-purple-900"><?= UI::money($pl['valor']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Escopo, Objetivos, Termos + Link de Aprovação & Progresso -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
            <h3 class="font-bold text-gray-800 border-b pb-2">Detalhes Completos da Proposta</h3>
            <?php if (!empty($projeto['objetivos'])): ?>
                <div class="text-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-1">Objetivos e Metas</p>
                    <div class="bg-emerald-50/50 border border-emerald-100 p-3 rounded-lg whitespace-pre-wrap text-gray-700"><?= Security::esc($projeto['objetivos']) ?></div>
                </div>
            <?php endif; ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-1">Escopo</p>
                    <div class="bg-gray-50 p-3 rounded-lg whitespace-pre-wrap text-gray-700"><?= Security::esc($projeto['escopo']) ?></div>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-1">Entregáveis</p>
                    <div class="bg-gray-50 p-3 rounded-lg whitespace-pre-wrap text-gray-700"><?= Security::esc($projeto['entregaveis']) ?></div>
                </div>
            </div>
            <?php if (!empty($projeto['cronograma'])): ?>
                <div class="text-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-1">Cronograma</p>
                    <div class="bg-blue-50/60 p-3 rounded-lg whitespace-pre-wrap text-gray-700"><?= Security::esc($projeto['cronograma']) ?></div>
                </div>
            <?php endif; ?>
            <?php if (!empty($projeto['condicoes_comerciais'])): ?>
                <div class="text-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-1">Condições Comerciais e Termos</p>
                    <div class="bg-gray-50 border p-3 rounded-lg whitespace-pre-wrap text-xs text-gray-600"><?= Security::esc($projeto['condicoes_comerciais']) ?></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
            <h3 class="font-bold text-gray-800 border-b pb-2">Progresso & Auditoria</h3>
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600">Conclusão da Timeline</span>
                    <span id="mkt-progress-label" class="font-bold text-corpBlue-700"><?= (int)$progressPct ?>%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3">
                    <div id="mkt-progress-bar" class="bg-corpBlue-600 h-3 rounded-full transition-all duration-300" style="width: <?= (int)$progressPct ?>%"></div>
                </div>
            </div>

            <div class="bg-gray-50 p-3 rounded-lg border text-xs space-y-2">
                <p class="font-semibold text-gray-700">Link Direto de Leitura e Autorização:</p>
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="<?= Security::esc($approvalLink) ?>" id="approval-link-input" class="w-full px-2 py-1.5 bg-white border rounded text-xs font-mono">
                    <button type="button" id="btn-copy-approval-link" class="px-2.5 py-1.5 bg-corpBlue-600 text-white rounded hover:bg-corpBlue-700">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            </div>

            <?php if (!empty($aprovacoesLog)): ?>
                <div class="text-xs space-y-1.5">
                    <p class="font-semibold text-gray-700">Log de Auditoria de Autorização:</p>
                    <?php foreach ($aprovacoesLog as $log): ?>
                        <div class="p-2.5 rounded bg-gray-50 border">
                            <span class="font-bold <?= $log['acao'] === 'aprovado' ? 'text-green-700' : 'text-orange-700' ?>">
                                <?= $log['acao'] === 'aprovado' ? 'Autorizado' : 'Ajuste Solicitado' ?>
                            </span>
                            em <?= UI::date($log['created_at'], true) ?>
                            <?php if (!empty($log['autorizador_nome'])): ?>
                                <div class="text-gray-800 font-medium">Por: <?= Security::esc($log['autorizador_nome']) ?></div>
                            <?php endif; ?>
                            <div class="text-[11px] text-gray-500">IP: <?= Security::esc($log['ip_address']) ?></div>
                            <?php if (!empty($log['observacao'])): ?>
                                <div class="mt-1 text-gray-700 italic">"<?= Security::esc($log['observacao']) ?>"</div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Timeline de Etapas (Atualização Assíncrona Fetch/AJAX) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-stream text-corpBlue-600 mr-2"></i> Timeline de Etapas (Tempo Real)</h3>
            <span class="text-xs text-gray-500">Atualizações via AJAX sem recarregar a página</span>
        </div>

        <div id="timeline-list" class="space-y-3">
            <?php foreach ($etapas as $etapa):
                $badge = $etapaColors[$etapa['status']] ?? 'bg-gray-100 text-gray-800';
            ?>
            <div class="p-4 rounded-lg border border-gray-200 bg-gray-50/70 flex flex-col md:flex-row md:items-center justify-between gap-4" data-milestone-id="<?= (int)$etapa['id'] ?>">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-mono text-gray-400">#<?= (int)$etapa['ordem'] ?></span>
                        <h4 class="font-semibold text-gray-900"><?= Security::esc($etapa['titulo']) ?></h4>
                        <span class="milestone-badge px-2.5 py-0.5 text-xs font-semibold rounded-full <?= $badge ?>">
                            <?= Security::esc($etapaStatuses[$etapa['status']] ?? $etapa['status']) ?>
                        </span>
                        <?php if (!empty($etapa['aguardando_cliente'])): ?>
                            <span class="waiting-badge px-2 py-0.5 text-[11px] font-semibold rounded-full bg-amber-100 text-amber-800">
                                <i class="fas fa-hourglass-half mr-1"></i> Aguardando Cliente
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($etapa['descricao'])): ?>
                        <p class="text-xs text-gray-600 mt-1"><?= Security::esc($etapa['descricao']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($etapa['prazo'])): ?>
                        <p class="text-xs text-gray-500 mt-1"><i class="far fa-calendar mr-1"></i> Prazo: <?= UI::date($etapa['prazo']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <?php if ($isAdmin): ?>
                        <select class="milestone-status-select text-xs border border-gray-300 rounded-lg px-2.5 py-1.5 bg-white" data-id="<?= (int)$etapa['id'] ?>">
                            <?php foreach ($etapaStatuses as $stKey => $stLabel): ?>
                                <option value="<?= Security::esc($stKey) ?>" <?= $etapa['status'] === $stKey ? 'selected' : '' ?>>
                                    <?= Security::esc($stLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label class="inline-flex items-center text-xs text-gray-600 gap-1 cursor-pointer">
                            <input type="checkbox" class="milestone-waiting-toggle rounded" data-id="<?= (int)$etapa['id'] ?>" <?= !empty($etapa['aguardando_cliente']) ? 'checked' : '' ?>>
                            <span>Pend. Cliente</span>
                        </label>
                    <?php elseif ($etapa['status'] === 'em_aprovacao'): ?>
                        <button type="button" class="btn-client-approve-step bg-green-600 text-white text-xs px-3 py-1.5 rounded-lg hover:bg-green-700 font-semibold" data-id="<?= (int)$etapa['id'] ?>">
                            <i class="fas fa-check mr-1"></i> Aprovar Etapa
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($isAdmin): ?>
        <form id="form-add-step" action="<?= BASE_URL ?>/m/marketing/apiAdicionarEtapa/<?= (int)$projeto['id'] ?>" method="POST" class="mt-4 pt-4 border-t grid grid-cols-1 md:grid-cols-12 gap-3">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
            <input type="text" name="titulo" required placeholder="Nova etapa do cronograma..." class="md:col-span-5 px-3 py-2 text-sm border rounded-lg">
            <input type="date" name="prazo" class="md:col-span-2 px-3 py-2 text-sm border rounded-lg">
            <input type="text" name="descricao" placeholder="Descrição opcional" class="md:col-span-3 px-3 py-2 text-sm border rounded-lg">
            <button type="submit" data-no-loading class="md:col-span-2 bg-corpBlue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-corpBlue-700">
                + Etapa
            </button>
        </form>
        <?php endif; ?>
    </div>

    <!-- Comentários e Anexos (AJAX sem reload) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col">
            <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-comments text-corpBlue-600 mr-2"></i> Comentários & Feedback</h3>
            <form id="form-mkt-comment" action="<?= BASE_URL ?>/m/marketing/apiAdicionarComentario/<?= (int)$projeto['id'] ?>" method="POST" class="mb-4 space-y-2">
                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                <textarea name="mensagem" rows="2" required placeholder="Escreva um comentário ou feedback..." class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                <div class="flex justify-end">
                    <button type="submit" data-no-loading class="bg-corpBlue-600 text-white px-4 py-1.5 rounded-lg text-xs font-semibold hover:bg-corpBlue-700">
                        <i class="fas fa-paper-plane mr-1"></i> Enviar Comentário
                    </button>
                </div>
            </form>

            <div id="mkt-comments-list" class="space-y-3 max-h-80 overflow-y-auto">
                <?php if (empty($comentarios)): ?>
                    <p id="mkt-comments-empty" class="text-sm text-gray-400 text-center py-4">Nenhum comentário ainda.</p>
                <?php else: ?>
                    <?php foreach ($comentarios as $cm): ?>
                    <div class="p-3 rounded-lg bg-gray-50 border text-sm">
                        <div class="flex justify-between text-xs text-gray-500 mb-1">
                            <span class="font-semibold text-gray-800"><?= Security::esc($cm['autor_nome']) ?></span>
                            <span><?= UI::date($cm['created_at'], true) ?></span>
                        </div>
                        <p class="text-gray-700 whitespace-pre-wrap"><?= Security::esc($cm['mensagem']) ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col">
            <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-paperclip text-corpBlue-600 mr-2"></i> Materiais e Anexos</h3>
            <form id="form-mkt-upload" action="<?= BASE_URL ?>/m/marketing/apiUploadAnexo/<?= (int)$projeto['id'] ?>" method="POST" enctype="multipart/form-data" class="mb-4 flex flex-col sm:flex-row gap-2">
                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                <input type="file" name="anexo" required accept=".pdf,.png,.jpg,.jpeg,.webp,.txt" class="flex-1 text-xs border rounded-lg p-1.5 bg-gray-50">
                <button type="submit" data-no-loading class="bg-indigo-600 text-white px-4 py-1.5 rounded-lg text-xs font-semibold hover:bg-indigo-700 shrink-0">
                    <i class="fas fa-upload mr-1"></i> Enviar Anexo
                </button>
            </form>

            <div id="mkt-attachments-list" class="space-y-2 max-h-80 overflow-y-auto">
                <?php if (empty($anexos)): ?>
                    <p id="mkt-attachments-empty" class="text-sm text-gray-400 text-center py-4">Nenhum anexo enviado.</p>
                <?php else: ?>
                    <?php foreach ($anexos as $att): ?>
                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-gray-50 border text-sm">
                        <div class="min-w-0 pr-3">
                            <div class="font-medium text-gray-800 truncate"><?= Security::esc($att['nome_original']) ?></div>
                            <div class="text-xs text-gray-500">Por <?= Security::esc($att['autor_nome']) ?> &middot; <?= UI::date($att['created_at'], true) ?></div>
                        </div>
                        <a href="<?= BASE_URL ?>/m/marketing/baixarAnexo/<?= (int)$att['id'] ?>" target="_blank" rel="noopener noreferrer" class="text-xs bg-blue-50 text-corpBlue-700 px-3 py-1 rounded hover:bg-blue-100 shrink-0">
                            <i class="fas fa-download mr-1"></i> Abrir
                        </a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const baseUrl = <?= Security::jsonForScript(BASE_URL) ?>;
    const etapaColors = <?= Security::jsonForScript($etapaColors) ?>;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    document.getElementById('btn-copy-approval-link')?.addEventListener('click', () => {
        const input = document.getElementById('approval-link-input');
        input.select();
        navigator.clipboard?.writeText(input.value);
        window.UI?.toast('success', 'Link de autorização copiado!');
    });

    async function updateMilestone(id, status, waitingClient) {
        const res = await fetch(`${baseUrl}/m/marketing/apiAtualizarEtapa/${id}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify({ status, aguardando_cliente: waitingClient, csrf_token: csrf })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            window.UI?.toast('error', data.message || 'Erro ao atualizar etapa.');
            return;
        }

        const card = document.querySelector(`[data-milestone-id="${id}"]`);
        if (card) {
            const badge = card.querySelector('.milestone-badge');
            if (badge) {
                badge.className = 'milestone-badge px-2.5 py-0.5 text-xs font-semibold rounded-full ' + (etapaColors[status] || 'bg-gray-100 text-gray-800');
                badge.textContent = data.status_label;
            }
        }
        if (data.progress) {
            document.getElementById('mkt-progress-label').textContent = data.progress.percentage + '%';
            document.getElementById('mkt-progress-bar').style.width = data.progress.percentage + '%';
        }
        window.UI?.toast('success', data.message);
    }

    document.querySelectorAll('.milestone-status-select').forEach((sel) => {
        sel.addEventListener('change', () => {
            const id = sel.dataset.id;
            const waiting = document.querySelector(`.milestone-waiting-toggle[data-id="${id}"]`)?.checked || false;
            updateMilestone(id, sel.value, waiting);
        });
    });

    document.querySelectorAll('.milestone-waiting-toggle').forEach((chk) => {
        chk.addEventListener('change', () => {
            const id = chk.dataset.id;
            const status = document.querySelector(`.milestone-status-select[data-id="${id}"]`)?.value || 'briefing';
            updateMilestone(id, status, chk.checked);
        });
    });

    document.querySelectorAll('.btn-client-approve-step').forEach((btn) => {
        btn.addEventListener('click', () => {
            updateMilestone(btn.dataset.id, 'concluido', false).then(() => btn.remove());
        });
    });

    document.getElementById('form-add-step')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const res = await window.UI.postForm(form);
        if (res.ok && res.data?.success) {
            window.UI.toast('success', res.data.message);
            window.location.reload();
        } else {
            window.UI.toast('error', res.data?.message || 'Erro ao adicionar etapa.');
        }
    });

    document.getElementById('form-mkt-comment')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const res = await window.UI.postForm(form);
        if (res.ok && res.data?.success) {
            const cm = res.data.comment;
            document.getElementById('mkt-comments-empty')?.remove();
            const item = document.createElement('div');
            item.className = 'p-3 rounded-lg bg-blue-50/50 border border-blue-100 text-sm';
            item.innerHTML = `<div class="flex justify-between text-xs text-gray-500 mb-1"><span class="font-semibold text-gray-800">${escapeHtml(cm.autor_nome)}</span><span>${escapeHtml(cm.created_at)}</span></div><p class="text-gray-700 whitespace-pre-wrap">${escapeHtml(cm.mensagem)}</p>`;
            document.getElementById('mkt-comments-list').prepend(item);
            form.reset();
            window.UI.toast('success', res.data.message);
        } else {
            window.UI.toast('error', res.data?.message || 'Erro ao enviar comentário.');
        }
    });

    document.getElementById('form-mkt-upload')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const res = await window.UI.postForm(form);
        if (res.ok && res.data?.success) {
            const att = res.data.attachment;
            document.getElementById('mkt-attachments-empty')?.remove();
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between p-2.5 rounded-lg bg-green-50/50 border border-green-100 text-sm';
            row.innerHTML = `<div class="min-w-0 pr-3"><div class="font-medium text-gray-800 truncate">${escapeHtml(att.nome_original)}</div><div class="text-xs text-gray-500">Por ${escapeHtml(att.autor_nome)} &middot; Agora</div></div><a href="${escapeHtml(att.download_url)}" target="_blank" rel="noopener noreferrer" class="text-xs bg-blue-50 text-corpBlue-700 px-3 py-1 rounded hover:bg-blue-100 shrink-0"><i class="fas fa-download mr-1"></i> Abrir</a>`;
            document.getElementById('mkt-attachments-list').prepend(row);
            form.reset();
            window.UI.toast('success', res.data.message);
        } else {
            window.UI.toast('error', res.data?.message || 'Erro ao enviar anexo.');
        }
    });
})();
</script>
