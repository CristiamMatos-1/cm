<?php
use app\Helpers\Security;

$actionUrl = $isEdit
    ? BASE_URL . '/m/marketing/atualizar/' . (int)$projeto['id']
    : BASE_URL . '/m/marketing/salvar';

$valDev = $isEdit ? ((float)($projeto['valor_devsolutio'] ?? 0) > 0 ? (float)$projeto['valor_devsolutio'] : (float)($projeto['valor'] ?? 0)) : 0.0;
$valSetup = $isEdit ? (float)($projeto['valor_setup'] ?? 0) : 0.0;
$condicoesVal = $isEdit ? ($projeto['condicoes_comerciais'] ?? $defaultCondicoes) : $defaultCondicoes;
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <?= $isEdit ? 'Editar Proposta / Projeto de Marketing #' . (int)$projeto['id'] : 'Nova Proposta / Projeto de Marketing Digital' ?>
            </h2>
            <p class="text-sm text-gray-500">Cadastre todas as informações para o cliente ler e autorizar, separando os valores pagos à DevSolutio dos valores pagos diretamente às plataformas.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/marketing<?= $isEdit ? '/ver/' . (int)$projeto['id'] : '' ?>" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= Security::esc($actionUrl) ?>" method="POST" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

        <!-- BLOCO 1: DADOS GERAIS E ESCOPO -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <h3 class="text-base font-bold text-gray-800 border-b pb-2"><i class="fas fa-bullhorn text-corpBlue-600 mr-2"></i> 1. Informações Gerais do Projeto</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                    <?php if ($isEdit): ?>
                        <input type="text" readonly value="<?= Security::esc($projeto['cliente_nome'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-200 bg-gray-50 rounded-lg text-gray-600">
                        <input type="hidden" name="cliente_id" value="<?= (int)$projeto['cliente_id'] ?>">
                    <?php else: ?>
                        <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                            <option value="">Selecione o cliente...</option>
                            <?php foreach ($clientes as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= Security::esc($c['nome']) ?> (<?= Security::esc($c['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Responsável Interno (DevSolutio)</label>
                    <select name="responsavel_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="">Eu mesmo</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int)$f['id'] ?>" <?= ($isEdit && (int)($projeto['responsavel_id'] ?? 0) === (int)$f['id']) ? 'selected' : '' ?>>
                                <?= Security::esc($f['nome']) ?> (<?= Security::esc($f['perfil']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Título da Proposta / Projeto *</label>
                    <input type="text" name="titulo" required maxlength="180" value="<?= Security::esc($projeto['titulo'] ?? '') ?>" placeholder="Ex: Gestão de Tráfego Pago (Meta + Google Ads) e Posicionamento Digital" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Objetivos e Metas do Projeto</label>
                    <textarea name="objetivos" rows="2" placeholder="Ex: Aumentar geração de leads qualificados no WhatsApp, fortalecer marca local e escalar vendas online..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"><?= Security::esc($projeto['objetivos'] ?? '') ?></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Escopo Detalhado dos Serviços *</label>
                    <textarea name="escopo" rows="4" required placeholder="Descreva estratégia, gestão de campanhas, criação de criativos, otimização semanal, configuração de Pixel/Tag Manager..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"><?= Security::esc($projeto['escopo'] ?? '') ?></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Entregáveis Previstos *</label>
                    <textarea name="entregaveis" rows="3" required placeholder="Ex: Setup completo de Business Manager + Google Ads, 12 artes mensais, 4 vídeos Reels, relatório quinzenal de ROI..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"><?= Security::esc($projeto['entregaveis'] ?? '') ?></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cronograma Macro</label>
                    <textarea name="cronograma" rows="2" placeholder="Ex: Semana 1 Briefing e Acessos · Semana 2 Setup e Criativos · Semana 3 Veiculação · Semana 4 Otimização e Relatório" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"><?= Security::esc($projeto['cronograma'] ?? '') ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vigência / Prazo Sugerido (Meses)</label>
                    <input type="number" name="prazo_contrato_meses" min="1" max="60" value="<?= (int)($projeto['prazo_contrato_meses'] ?? 3) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Início Previsto</label>
                        <input type="date" name="data_inicio" value="<?= Security::esc($projeto['data_inicio'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Previsão Término</label>
                        <input type="date" name="data_previsao_fim" value="<?= Security::esc($projeto['data_previsao_fim'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>
            </div>
        </div>

        <!-- BLOCO 1B: REDAÇÃO DO PROJETO (DOCUMENTO VIVO) -->
        <div class="bg-white rounded-xl shadow-sm border-2 border-indigo-100 p-6 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-2">
                <div>
                    <h3 class="text-base font-bold text-indigo-900">
                        <i class="fas fa-pen-fancy text-indigo-600 mr-2"></i> Redação do Projeto de Marketing Digital (Documento Vivo)
                    </h3>
                    <p class="text-xs text-gray-500">Espaço dedicado para redigir o planejamento completo e continuar editando conforme o desenvolvimento caminha com o cliente (cada edição gera histórico de versões no painel do projeto).</p>
                </div>
                <button type="button" id="btn-insert-doc-template-form" class="text-xs bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-1.5 rounded-lg hover:bg-indigo-100 font-semibold shrink-0">
                    <i class="fas fa-magic mr-1"></i> Inserir Modelo Estruturado
                </button>
            </div>
            <textarea id="form-documento-projeto" name="documento_projeto" rows="9" placeholder="Redija aqui o diagnóstico, persona, estratégia de funil, campanhas, pauta de conteúdo e decisões alinhadas com o cliente..." class="w-full px-3.5 py-2.5 text-sm border border-indigo-200 rounded-lg focus:ring-2 focus:ring-indigo-500 leading-relaxed font-sans"><?= Security::esc($projeto['documento_projeto'] ?? '') ?></textarea>
        </div>

        <!-- BLOCO 2: VALORES PAGOS À DEVSOLUTIO -->
        <div class="bg-white rounded-xl shadow-sm border-2 border-blue-100 p-6 space-y-4">
            <div class="flex items-center justify-between border-b pb-2">
                <div>
                    <h3 class="text-base font-bold text-corpBlue-900"><i class="fas fa-building text-corpBlue-600 mr-2"></i> 2. Valores do Projeto Pagos à DevSolutio</h3>
                    <p class="text-xs text-gray-500">Honorários de gestão, criação, estratégia e implantação recebidos pela DevSolutio (usados também para cobrança via Mercado Pago).</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Modelo de Cobrança *</label>
                    <select name="tipo_cobranca" id="tipo_cobranca" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                        <option value="mensal" <?= ($projeto['tipo_cobranca'] ?? 'mensal') === 'mensal' ? 'selected' : '' ?>>Mensalidade (Recorrente)</option>
                        <option value="unico" <?= ($projeto['tipo_cobranca'] ?? '') === 'unico' ? 'selected' : '' ?>>Projeto Fechado (Único)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Honorários / Gestão DevSolutio (R$) *</label>
                    <input type="text" name="valor_devsolutio" id="valor_devsolutio" required value="<?= $valDev > 0 ? number_format($valDev, 2, ',', '.') : '' ?>" placeholder="1.500,00" class="w-full px-3 py-2 text-sm border border-blue-300 rounded-lg font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Taxa de Setup / Implantação (R$ único)</label>
                    <input type="text" name="valor_setup" id="valor_setup" value="<?= $valSetup > 0 ? number_format($valSetup, 2, ',', '.') : '0,00' ?>" placeholder="0,00" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Dia de Vencimento</label>
                    <input type="number" name="dia_vencimento" min="1" max="28" value="<?= (int)($projeto['dia_vencimento'] ?? 10) ?>" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                </div>
            </div>
        </div>

        <!-- BLOCO 3: VALORES PAGOS DIRETAMENTE ÀS PLATAFORMAS -->
        <div class="bg-white rounded-xl shadow-sm border-2 border-purple-100 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-3">
                <div>
                    <h3 class="text-base font-bold text-purple-900"><i class="fas fa-ad text-purple-600 mr-2"></i> 3. Valores Pagos Diretamente às Plataformas</h3>
                    <p class="text-xs text-gray-500">Verba de mídia paga (Meta Ads, Google Ads, TikTok Ads) e ferramentas pagas diretamente pelo cliente às plataformas — <strong>não somados aos honorários da DevSolutio</strong>.</p>
                </div>
                <button type="button" id="btn-add-platform" class="text-xs bg-purple-600 text-white px-3.5 py-2 rounded-lg hover:bg-purple-700 font-semibold shrink-0">
                    <i class="fas fa-plus mr-1"></i> Adicionar Plataforma
                </button>
            </div>

            <!-- Atalhos rápidos de plataformas comuns -->
            <div class="flex flex-wrap gap-1.5 text-xs">
                <span class="text-gray-500 self-center mr-1">Adicionar rápido:</span>
                <?php foreach (['Meta Ads (Instagram / Facebook)', 'Google Ads (Pesquisa / YouTube)', 'TikTok Ads', 'LinkedIn Ads', 'Ferramentas / CRM / Hospedagem'] as $preset): ?>
                    <button type="button" class="btn-preset-platform px-2.5 py-1 rounded-full bg-purple-50 text-purple-800 border border-purple-200 hover:bg-purple-100" data-name="<?= Security::esc($preset) ?>">
                        + <?= Security::esc($preset) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div id="platforms-container" class="space-y-3">
                <?php
                $rows = !empty($plataformas) ? $plataformas : [
                    ['plataforma' => 'Meta Ads (Instagram / Facebook)', 'tipo_cobranca' => 'mensal', 'valor' => 0, 'forma_pagamento' => 'Cartão/Pix direto na plataforma pelo cliente', 'observacao' => 'Verba de tráfego pago'],
                    ['plataforma' => 'Google Ads', 'tipo_cobranca' => 'mensal', 'valor' => 0, 'forma_pagamento' => 'Boleto/Cartão/Pix direto na plataforma pelo cliente', 'observacao' => 'Campanhas de pesquisa/display'],
                ];
                foreach ($rows as $pl):
                ?>
                <div class="platform-row grid grid-cols-1 md:grid-cols-12 gap-2 p-3 bg-purple-50/40 rounded-lg border border-purple-100 items-center">
                    <div class="md:col-span-3">
                        <label class="block text-[11px] text-gray-500 mb-0.5">Plataforma</label>
                        <input type="text" name="plat_nome[]" value="<?= Security::esc($pl['plataforma'] ?? '') ?>" placeholder="Ex: Meta Ads" class="w-full px-2.5 py-1.5 text-sm border rounded bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] text-gray-500 mb-0.5">Frequência</label>
                        <select name="plat_tipo[]" class="w-full px-2 py-1.5 text-sm border rounded bg-white">
                            <option value="mensal" <?= ($pl['tipo_cobranca'] ?? 'mensal') === 'mensal' ? 'selected' : '' ?>>Mensal</option>
                            <option value="unico" <?= ($pl['tipo_cobranca'] ?? '') === 'unico' ? 'selected' : '' ?>>Único</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] text-gray-500 mb-0.5">Valor (R$)</label>
                        <input type="text" name="plat_valor[]" value="<?= (float)($pl['valor'] ?? 0) > 0 ? number_format((float)$pl['valor'], 2, ',', '.') : '' ?>" placeholder="1.000,00" class="plat-valor-input w-full px-2.5 py-1.5 text-sm border rounded bg-white font-semibold">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] text-gray-500 mb-0.5">Forma de Pagamento</label>
                        <input type="text" name="plat_forma_pagamento[]" value="<?= Security::esc($pl['forma_pagamento'] ?? 'Pago direto na plataforma') ?>" class="w-full px-2.5 py-1.5 text-xs border rounded bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] text-gray-500 mb-0.5">Observação</label>
                        <input type="text" name="plat_observacao[]" value="<?= Security::esc($pl['observacao'] ?? '') ?>" placeholder="Opcional" class="w-full px-2.5 py-1.5 text-xs border rounded bg-white">
                    </div>
                    <div class="md:col-span-1 text-right pt-4 md:pt-4">
                        <button type="button" class="btn-remove-platform text-red-500 hover:text-red-700 text-sm px-2 py-1" title="Remover plataforma">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Prévia Consolidada ao Vivo -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t text-sm">
                <div class="p-3 rounded-lg bg-blue-50 border border-blue-200">
                    <p class="text-xs text-blue-700 font-semibold uppercase">Total Pago à DevSolutio (1º ciclo)</p>
                    <p id="preview-devsolutio" class="text-xl font-extrabold text-blue-900 mt-0.5">R$ 0,00</p>
                </div>
                <div class="p-3 rounded-lg bg-purple-50 border border-purple-200">
                    <p class="text-xs text-purple-700 font-semibold uppercase">Total Pago às Plataformas</p>
                    <p id="preview-plataformas" class="text-xl font-extrabold text-purple-900 mt-0.5">R$ 0,00</p>
                </div>
                <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                    <p class="text-xs text-emerald-700 font-semibold uppercase">Investimento Total Previsto</p>
                    <p id="preview-total" class="text-xl font-extrabold text-emerald-900 mt-0.5">R$ 0,00</p>
                </div>
            </div>
        </div>

        <!-- BLOCO 4: CONDIÇÕES COMERCIAIS E TERMOS PARA AUTORIZAÇÃO -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-800 border-b pb-2"><i class="fas fa-file-contract text-corpBlue-600 mr-2"></i> 4. Condições Comerciais e Termos para Autorização do Cliente</h3>
            <textarea name="condicoes_comerciais" rows="5" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"><?= Security::esc($condicoesVal) ?></textarea>
        </div>

        <?php if (!$isEdit): ?>
        <!-- BLOCO 5: ETAPAS (MILESTONES) -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-center justify-between border-b pb-2">
                <div>
                    <h3 class="text-base font-bold text-gray-800"><i class="fas fa-stream text-corpBlue-600 mr-2"></i> 5. Etapas do Projeto (Milestones)</h3>
                    <p class="text-xs text-gray-500">Deixe em branco para gerar automaticamente as 5 etapas padrão (Briefing → Resultados).</p>
                </div>
                <button type="button" id="btn-add-milestone" class="text-xs bg-indigo-50 text-indigo-700 px-3 py-1.5 rounded-lg hover:bg-indigo-100 font-semibold">
                    <i class="fas fa-plus mr-1"></i> Adicionar Etapa
                </button>
            </div>

            <div id="milestones-container" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-gray-50 rounded-lg border">
                    <div class="md:col-span-5">
                        <input type="text" name="etapa_titulo[]" placeholder="Ex: Briefing e Acessos às Contas de Anúncio" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white">
                    </div>
                    <div class="md:col-span-3">
                        <input type="date" name="etapa_prazo[]" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white">
                    </div>
                    <div class="md:col-span-4">
                        <input type="text" name="etapa_descricao[]" placeholder="Observação / entregável da etapa" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white">
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="flex justify-end gap-3">
            <a href="<?= BASE_URL ?>/m/marketing" class="px-5 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50">Cancelar</a>
            <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold text-sm">
                <i class="fas fa-save mr-2"></i> <?= $isEdit ? 'Salvar Alterações da Proposta' : 'Salvar Proposta e Gerar Link de Autorização' ?>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    function parseMoney(str) {
        if (!str) return 0;
        let v = String(str).trim();
        if (v.includes(',')) v = v.replace(/\./g, '').replace(',', '.');
        v = v.replace(/[^0-9.\-]/g, '');
        const n = parseFloat(v);
        return isNaN(n) || n < 0 ? 0 : n;
    }

    function fmtMoney(n) {
        return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcPreview() {
        const fee = parseMoney(document.getElementById('valor_devsolutio')?.value);
        const setup = parseMoney(document.getElementById('valor_setup')?.value);
        let plat = 0;
        document.querySelectorAll('.plat-valor-input').forEach((el) => {
            plat += parseMoney(el.value);
        });
        const devTotal = fee + setup;
        document.getElementById('preview-devsolutio').textContent = fmtMoney(devTotal);
        document.getElementById('preview-plataformas').textContent = fmtMoney(plat);
        document.getElementById('preview-total').textContent = fmtMoney(devTotal + plat);
    }

    function createPlatformRow(presetName) {
        const row = document.createElement('div');
        row.className = 'platform-row grid grid-cols-1 md:grid-cols-12 gap-2 p-3 bg-purple-50/40 rounded-lg border border-purple-100 items-center';
        row.innerHTML = `
            <div class="md:col-span-3">
                <label class="block text-[11px] text-gray-500 mb-0.5">Plataforma</label>
                <input type="text" name="plat_nome[]" placeholder="Ex: Meta Ads" class="w-full px-2.5 py-1.5 text-sm border rounded bg-white">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-0.5">Frequência</label>
                <select name="plat_tipo[]" class="w-full px-2 py-1.5 text-sm border rounded bg-white">
                    <option value="mensal">Mensal</option>
                    <option value="unico">Único</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-0.5">Valor (R$)</label>
                <input type="text" name="plat_valor[]" placeholder="1.000,00" class="plat-valor-input w-full px-2.5 py-1.5 text-sm border rounded bg-white font-semibold">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-0.5">Forma de Pagamento</label>
                <input type="text" name="plat_forma_pagamento[]" value="Pago diretamente pelo cliente na plataforma" class="w-full px-2.5 py-1.5 text-xs border rounded bg-white">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-0.5">Observação</label>
                <input type="text" name="plat_observacao[]" placeholder="Opcional" class="w-full px-2.5 py-1.5 text-xs border rounded bg-white">
            </div>
            <div class="md:col-span-1 text-right pt-4 md:pt-4">
                <button type="button" class="btn-remove-platform text-red-500 hover:text-red-700 text-sm px-2 py-1" title="Remover plataforma"><i class="fas fa-trash"></i></button>
            </div>
        `;
        if (presetName) {
            row.querySelector('input[name="plat_nome[]"]').value = presetName;
        }
        document.getElementById('platforms-container').appendChild(row);
        recalcPreview();
    }

    document.getElementById('btn-add-platform')?.addEventListener('click', () => createPlatformRow(''));
    document.querySelectorAll('.btn-preset-platform').forEach((btn) => {
        btn.addEventListener('click', () => createPlatformRow(btn.dataset.name || ''));
    });

    document.getElementById('platforms-container')?.addEventListener('click', (e) => {
        const rm = e.target.closest('.btn-remove-platform');
        if (rm) {
            rm.closest('.platform-row')?.remove();
            recalcPreview();
        }
    });

    document.addEventListener('input', (e) => {
        if (e.target.matches('#valor_devsolutio, #valor_setup, .plat-valor-input')) {
            recalcPreview();
        }
    });

    document.getElementById('btn-add-milestone')?.addEventListener('click', function () {
        const container = document.getElementById('milestones-container');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-gray-50 rounded-lg border';
        row.innerHTML = `
            <div class="md:col-span-5"><input type="text" name="etapa_titulo[]" placeholder="Título da etapa" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white"></div>
            <div class="md:col-span-3"><input type="date" name="etapa_prazo[]" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white"></div>
            <div class="md:col-span-4"><input type="text" name="etapa_descricao[]" placeholder="Descrição da etapa" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white"></div>
        `;
        container.appendChild(row);
    });

    const defaultDocTemplate = <?= Security::jsonForScript($defaultDocTemplate ?? '') ?>;
    document.getElementById('btn-insert-doc-template-form')?.addEventListener('click', function () {
        const ta = document.getElementById('form-documento-projeto');
        if (!ta || !defaultDocTemplate) return;
        if (ta.value.trim() === '') {
            ta.value = defaultDocTemplate;
        } else {
            ta.value = ta.value.trimEnd() + '\n\n' + defaultDocTemplate;
        }
        ta.focus();
    });

    recalcPreview();
})();
</script>
