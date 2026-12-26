<?php
require_once APP_PATH . '/Views/layout/header.php';
use app\Helpers\Security;

$categorias = $categorias ?? [];
$prioridades = $prioridades ?? [];
$ativos = $ativos ?? [];
$ordens = $ordens ?? [];
$historico = $historico ?? [];
$midias = $midias ?? [];
$csrf = Security::esc($csrf_token ?? '');
$inputClass = 'w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-corpBlue-500';
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Gerenciar Chamado ITSM #<?= (int)$chamado['id'] ?></h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Aberto em <?= date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) ?>
                <?php if (!empty($chamado['aberto_por_nome'])): ?> · Por: <strong><?= Security::esc($chamado['aberto_por_nome']) ?></strong><?php endif; ?>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL ?>/admin/imprimirChamado/<?= (int)$chamado['id'] ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold shadow-sm">
                <i class="fas fa-print mr-1"></i> Imprimir (A4)
            </a>
            <a href="<?= BASE_URL ?>/admin/pdfChamado/<?= (int)$chamado['id'] ?>" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm">
                <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
            </a>
            <form action="<?= BASE_URL ?>/admin/enviarEmailChamado/<?= (int)$chamado['id'] ?>" method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                    <i class="fas fa-envelope mr-1"></i> Notificar Cliente
                </button>
            </form>
            <a href="<?= BASE_URL ?>/admin/chamados" class="text-gray-600 hover:text-gray-900 text-sm ml-1">
                <i class="fas fa-arrow-left mr-1"></i> Voltar
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form action="<?= BASE_URL ?>/admin/salvarEdicaoChamado/<?= (int)$chamado['id'] ?>" method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            
            <!-- Bloco 1: Informações do Cliente e Serviço -->
            <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                <h3 class="text-sm font-bold uppercase text-corpBlue-900 mb-3 border-b border-gray-200 pb-2">Informações Iniciais</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-xs text-gray-500 font-bold uppercase">Cliente</p>
                        <p class="text-gray-900 font-semibold"><?= Security::esc($chamado['cliente_nome']) ?> <?= !empty($chamado['cliente_telefone']) ? '(' . Security::esc($chamado['cliente_telefone']) . ')' : '' ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 font-bold uppercase">Tipo de Serviço Solicitado</p>
                        <p class="text-gray-900 font-semibold"><?= Security::esc($chamado['tipo_servico']) ?></p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs text-gray-500 font-bold uppercase">Descrição</p>
                        <p class="text-gray-800 mt-1 whitespace-pre-wrap"><?= Security::esc($chamado['descricao']) ?></p>
                    </div>
                </div>
            </div>

            <!-- Bloco 2: Classificação ITSM e Vínculos -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Solicitante / Contato</label>
                    <input type="text" name="solicitante_nome" value="<?= Security::esc($chamado['solicitante_nome'] ?? '') ?>" placeholder="Responsável solicitante" class="<?= $inputClass ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Categoria ITSM</label>
                    <select name="categoria" class="<?= $inputClass ?>">
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= Security::esc($cat) ?>" <?= ($chamado['categoria'] ?? 'Suporte Técnico') === $cat ? 'selected' : '' ?>><?= Security::esc($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Prioridade</label>
                    <select name="prioridade" class="<?= $inputClass ?>">
                        <?php foreach ($prioridades as $k => $lbl): ?>
                            <option value="<?= Security::esc($k) ?>" <?= ($chamado['prioridade'] ?? 'normal') === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Equipamento / Patrimônio</label>
                    <select name="asset_id" class="<?= $inputClass ?>">
                        <option value="">Nenhum patrimônio vinculado</option>
                        <?php foreach ($ativos as $a): ?>
                            <option value="<?= (int)$a['id'] ?>" <?= (int)($chamado['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($a['nome_equipamento']) ?><?= !empty($a['tag_patrimonio']) ? ' [' . Security::esc($a['tag_patrimonio']) . ']' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Ordem de Serviço (OS) Vinculada</label>
                    <select name="os_id" class="<?= $inputClass ?>">
                        <option value="">Nenhuma OS vinculada</option>
                        <?php foreach ($ordens as $o): ?>
                            <option value="<?= (int)$o['id'] ?>" <?= (int)($chamado['os_id'] ?? 0) === (int)$o['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($o['codigo_os']) ?> — <?= Security::esc(trim(($o['marca'] ?? '') . ' ' . ($o['modelo'] ?? ''))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Modo de Atendimento</label>
                    <select name="atendimento" class="<?= $inputClass ?>">
                        <option value="" <?= empty($chamado['atendimento']) ? 'selected' : '' ?>>Não definido</option>
                        <option value="remoto" <?= ($chamado['atendimento'] ?? '') === 'remoto' ? 'selected' : '' ?>>Remoto</option>
                        <option value="presencial" <?= ($chamado['atendimento'] ?? '') === 'presencial' ? 'selected' : '' ?>>Presencial</option>
                    </select>
                </div>
            </div>

            <!-- Bloco 3: Atribuições -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Técnico Responsável</label>
                    <select name="tecnico_id" class="<?= $inputClass ?>">
                        <option value="">Não Atribuído</option>
                        <?php foreach ($funcionarios as $func): ?>
                            <option value="<?= (int)$func['id'] ?>" <?= ((int)($chamado['tecnico_id'] ?? 0) === (int)$func['id']) ? 'selected' : '' ?>>
                                <?= Security::esc($func['nome']) ?> (<?= Security::esc(ucfirst($func['perfil'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Programador Responsável</label>
                    <select name="programador_id" class="<?= $inputClass ?>">
                        <option value="">Não Atribuído</option>
                        <?php foreach ($funcionarios as $func): ?>
                            <option value="<?= (int)$func['id'] ?>" <?= ((int)($chamado['programador_id'] ?? 0) === (int)$func['id']) ? 'selected' : '' ?>>
                                <?= Security::esc($func['nome']) ?> (<?= Security::esc(ucfirst($func['perfil'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Engenheiro Responsável</label>
                    <select name="engenheiro_id" class="<?= $inputClass ?>">
                        <option value="">Não Atribuído</option>
                        <?php foreach ($funcionarios as $func): ?>
                            <option value="<?= (int)$func['id'] ?>" <?= ((int)($chamado['engenheiro_id'] ?? 0) === (int)$func['id']) ? 'selected' : '' ?>>
                                <?= Security::esc($func['nome']) ?> (<?= Security::esc(ucfirst($func['perfil'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Bloco 4: Execução e Status -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Status do Chamado</label>
                    <select name="status" class="<?= $inputClass ?> font-bold">
                        <?php
                            $status_options = [
                                'aberto'         => 'Aberto',
                                'andamento'      => 'Em Andamento',
                                'em_analise'     => 'Em Análise',
                                'em_execucao'    => 'Em Execução',
                                'esperando_peca' => 'Esperando Peça',
                                'finalizado'     => 'Finalizado'
                            ];
                            foreach ($status_options as $key => $label):
                        ?>
                            <option value="<?= $key ?>" <?= ($chamado['status'] === $key) ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Valor do Serviço (R$)</label>
                    <input type="text" inputmode="decimal" name="valor_servico" value="<?= number_format((float)($chamado['valor_servico'] ?? 0), 2, ',', '.') ?>" class="<?= $inputClass ?>" placeholder="0,00">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Forma de Pagamento</label>
                    <select name="forma_pagamento" class="<?= $inputClass ?>">
                        <option value="">Selecione (se aplicável)...</option>
                        <option value="pix" <?= ($chamado['forma_pagamento'] ?? '') === 'pix' ? 'selected' : '' ?>>À Vista - PIX</option>
                        <option value="debito" <?= ($chamado['forma_pagamento'] ?? '') === 'debito' ? 'selected' : '' ?>>À Vista - Débito</option>
                        <option value="credito_vista" <?= ($chamado['forma_pagamento'] ?? '') === 'credito_vista' ? 'selected' : '' ?>>À Vista - Cartão de Crédito</option>
                        <option value="credito_parcelado" <?= ($chamado['forma_pagamento'] ?? '') === 'credito_parcelado' ? 'selected' : '' ?>>A Prazo - Cartão Parcelado</option>
                        <option value="boleto" <?= ($chamado['forma_pagamento'] ?? '') === 'boleto' ? 'selected' : '' ?>>A Prazo - Boleto</option>
                        <option value="faturamento_mensal" <?= ($chamado['forma_pagamento'] ?? '') === 'faturamento_mensal' ? 'selected' : '' ?>>A Prazo - Faturamento Mensal</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Descrição do Serviço Executado / Relatório Técnico Final</label>
                    <textarea name="relatorio_final" rows="4" class="<?= $inputClass ?>"><?= Security::esc($chamado['relatorio_final'] ?? '') ?></textarea>
                </div>

                <div class="md:col-span-3 p-4 rounded-xl bg-indigo-50/60 border border-indigo-200 space-y-3">
                    <span class="block text-xs font-bold uppercase text-indigo-900">
                        <i class="fas fa-clipboard-check mr-1"></i> Requisitos da Solicitação &amp; Critérios de Aceite (ISO/IEC/IEEE 29148)
                    </span>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Requisitos do Solicitante / Restrições</label>
                            <textarea name="requisitos_solicitacao" rows="2" class="<?= $inputClass ?>"><?= Security::esc($chamado['requisitos_solicitacao'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Critérios de Aceite para Encerramento</label>
                            <textarea name="criterios_aceite" rows="2" class="<?= $inputClass ?>"><?= Security::esc($chamado['criterios_aceite'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2 border-t border-gray-100">
                <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 text-sm font-bold transition-colors">
                    <i class="fas fa-save mr-1"></i> Salvar Alterações do Chamado
                </button>
            </div>
        </form>
    </div>

    <?php if (!empty($midias)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-bold uppercase text-gray-800 mb-3"><i class="fas fa-paperclip mr-1 text-corpBlue-600"></i> Anexos e Evidências</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <?php foreach ($midias as $m): ?>
                <a href="<?= Security::esc(BASE_URL . '/' . ltrim((string)$m['file_url'], '/')) ?>" target="_blank" class="block border border-gray-200 rounded-lg overflow-hidden hover:border-corpBlue-400">
                    <?php if (($m['tipo'] ?? '') === 'imagem'): ?>
                        <img src="<?= Security::esc(BASE_URL . '/' . ltrim((string)$m['file_url'], '/')) ?>" alt="Anexo do chamado" class="w-full h-36 object-cover">
                    <?php else: ?>
                        <div class="p-6 text-center text-xs text-gray-600"><i class="fas fa-video text-2xl text-corpBlue-600 mb-1 block"></i> Abrir vídeo anexo</div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Histórico de Atendimento ITSM -->
    <div id="historico" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
        <div>
            <h3 class="text-base font-bold text-gray-800"><i class="fas fa-history text-corpBlue-600 mr-2"></i> Histórico de Atendimento ITSM</h3>
            <p class="text-xs text-gray-500">Registre evoluções técnicas, contatos com o solicitante e passos executados.</p>
        </div>

        <form action="<?= BASE_URL ?>/admin/adicionarComentarioChamado/<?= (int)$chamado['id'] ?>" method="POST" class="space-y-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <label for="hist_mensagem" class="block text-xs font-bold uppercase text-slate-700">Novo Registro no Histórico</label>
            <textarea id="hist_mensagem" name="mensagem" rows="3" required placeholder="Descreva o atendimento realizado, retorno do cliente ou diagnóstico..." class="<?= $inputClass ?>"></textarea>
            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-sm">
                    <i class="fas fa-comment-medical mr-1"></i> Registrar no Histórico
                </button>
            </div>
        </form>

        <?php if (empty($historico)): ?>
            <p class="text-sm text-gray-400 text-center py-4">Nenhum evento registrado na linha do tempo até o momento.</p>
        <?php else: ?>
            <ol class="relative border-l-2 border-blue-200 ml-3 space-y-4">
                <?php foreach ($historico as $h): ?>
                <li class="ml-5">
                    <span class="absolute -left-2.5 flex items-center justify-center w-5 h-5 rounded-full bg-corpBlue-600 text-white text-[10px]">
                        <i class="fas <?= ($h['tipo_evento'] ?? '') === 'abertura' ? 'fa-flag' : (($h['tipo_evento'] ?? '') === 'status' ? 'fa-exchange-alt' : 'fa-comment') ?>"></i>
                    </span>
                    <div class="p-3.5 bg-gray-50 border border-gray-200 rounded-lg">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                            <span class="font-bold text-gray-900"><?= Security::esc($h['autor_nome'] ?: 'Equipe DevSolutio') ?></span>
                            <span class="text-gray-500"><?= date('d/m/Y H:i', strtotime((string)$h['created_at'])) ?></span>
                        </div>
                        <p class="text-sm text-gray-700 whitespace-pre-wrap"><?= Security::esc($h['mensagem']) ?></p>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
