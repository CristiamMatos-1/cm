<?php
use app\Helpers\Security;

$selectedClienteId = (int)($selectedClienteId ?? 0);
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Ordem de Serviço — Manutenção de Computador / Notebook</h2>
            <p class="text-sm text-gray-500">Registre o equipamento, descrição do serviço, defeito apresentado, laudo técnico, serviço executado, mão de obra e peças/hardware utilizados.</p>
        </div>
        <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/m/assistencia-tecnica/salvar" method="POST" enctype="multipart/form-data" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

        <!-- BLOCO 1: CLIENTE E EQUIPAMENTO -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <h3 class="text-base font-bold text-gray-800 border-b pb-2">
                <i class="fas fa-laptop text-corpBlue-600 mr-2"></i> 1. Cliente e Equipamento (Computador / Notebook)
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                    <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="">Selecione o cliente...</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $selectedClienteId === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($c['nome']) ?> (<?= Security::esc($c['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Técnico / Engenheiro Responsável</label>
                    <select name="tecnico_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="">Atribuir a mim</option>
                        <?php foreach ($tecnicos as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= Security::esc($t['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Equipamento *</label>
                    <select name="tipo_equipamento" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                        <option value="notebook">Notebook</option>
                        <option value="desktop">Computador (Desktop)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Número de Série (S/N)</label>
                    <input type="text" name="numero_serie" maxlength="120" placeholder="Opcional" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Marca *</label>
                    <input type="text" name="marca" required maxlength="100" placeholder="Ex: Dell, Lenovo, HP, Acer, Apple, Montado" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Modelo *</label>
                    <input type="text" name="modelo" required maxlength="120" placeholder="Ex: Inspiron 15 / Latitude 5420 / PC Gamer i7" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vincular Patrimônio / Equipamento do Cliente (Opcional)</label>
                    <select id="os-asset-select" name="asset_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm">
                        <option value="">Selecione um cliente primeiro para listar o patrimônio...</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Acessórios Deixados</label>
                    <input type="text" name="acessorios_deixados" placeholder="Ex: Carregador original 65W, mochila, cabo de força, mouse" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>
        </div>

        <!-- BLOCO 2: DESCRIÇÃO DO SERVIÇO, DEFEITO, LAUDO TÉCNICO E SERVIÇO EXECUTADO -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <h3 class="text-base font-bold text-gray-800 border-b pb-2">
                <i class="fas fa-tools text-corpBlue-600 mr-2"></i> 2. Descrição do Serviço, Defeito, Laudo Técnico e Execução
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Resumo Geral do Serviço (opcional — preenchido automaticamente pelos itens de mão de obra abaixo)</label>
                    <input type="text" name="descricao_servico" placeholder="Ex: Manutenção corretiva, formatação com backup, limpeza interna e upgrade de SSD/RAM" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Defeito Apresentado pelo Cliente *</label>
                    <textarea name="defeito_relatado" rows="3" required placeholder="Descreva os sintomas relatados pelo cliente na entrega do equipamento..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Laudo Técnico</label>
                    <textarea name="laudo_inicial" rows="4" placeholder="Análise técnica de bancada, testes realizados e causa raiz identificada (pode preencher agora ou atualizar depois)..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Serviço Executado</label>
                    <textarea name="solucao_aplicada" rows="4" placeholder="Detalhe todos os procedimentos e reparos realizados no computador/notebook..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
                </div>
            </div>
        </div>

        <?php
        // Sanitiza catálogo para JS: NUNCA envia custo_operacional para o browser quando !isAdmin
        $catalogForJs = [];
        foreach (($laborCatalog ?? []) as $catItem) {
            $entry = [
                'id'               => (int)$catItem['id'],
                'nome'             => (string)$catItem['nome'],
                'categoria'        => (string)$catItem['categoria'],
                'valor_padrao'     => (float)$catItem['valor_padrao'],
                'aliquota_iss'     => (float)$catItem['aliquota_iss'],
                'aliquota_federal' => (float)$catItem['aliquota_federal'],
                'codigo_lc116'     => (string)$catItem['codigo_servico_lc116'],
            ];
            if (!empty($isAdmin)) {
                $entry['custo_operacional'] = (float)$catItem['custo_operacional'];
            }
            $catalogForJs[] = $entry;
        }
        ?>

        <!-- BLOCO 3: MÃO DE OBRA (ITENS SEPARADOS) E PEÇAS / HARDWARE UTILIZADO -->
        <div class="bg-white rounded-xl shadow-sm border-2 border-emerald-100 p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-emerald-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-emerald-950">
                        <i class="fas fa-tools text-emerald-600 mr-2"></i> 3. Mão de Obra (Itens Separados) e Uso de Peças / Hardware
                    </h3>
                    <p class="text-xs text-gray-500">Adicione cada serviço de mão de obra separadamente com descrição e valor próprio (selecione da tabela de especialistas ou digite livremente). Tributação padrão: <strong>Nova Lima - MG</strong>.</p>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <a href="<?= BASE_URL ?>/m/assistencia-tecnica/servicos" target="_blank" class="text-xs bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-2 rounded-lg hover:bg-emerald-100 font-semibold">
                        <i class="fas fa-tags mr-1"></i> Catálogo / Sugerir Preços
                    </a>
                    <button type="button" id="btn-add-os-labor" class="text-xs bg-corpBlue-600 text-white px-3.5 py-2 rounded-lg hover:bg-corpBlue-700 font-semibold">
                        <i class="fas fa-plus mr-1"></i> Adicionar Mão de Obra
                    </button>
                </div>
            </div>

            <!-- Lista Dinâmica de Itens Separados de Mão de Obra -->
            <div id="os-labor-container" class="space-y-3">
                <div class="os-labor-row p-3.5 bg-blue-50/50 rounded-lg border border-blue-200 space-y-2.5">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                        <div class="md:col-span-5">
                            <label class="block text-[11px] font-semibold text-blue-900 mb-1">Selecionar da Tabela Especialista (opcional)</label>
                            <select name="mao_obra_catalogo_id[]" class="os-labor-catalog w-full px-2.5 py-2 text-xs border border-blue-200 rounded bg-white">
                                <option value="">— Digitar serviço personalizado —</option>
                                <?php foreach ($catalogForJs as $srv): ?>
                                    <option value="<?= (int)$srv['id'] ?>">
                                        [<?= Security::esc($srv['categoria']) ?>] <?= Security::esc($srv['nome']) ?> — R$ <?= number_format($srv['valor_padrao'], 2, ',', '.') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-7">
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Descrição Individual da Mão de Obra</label>
                            <input type="text" name="mao_obra_descricao[]" placeholder="Ex: Formatação completa + drivers / Limpeza interna com pasta térmica" class="os-labor-desc w-full px-3 py-2 text-sm border rounded bg-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-gray-600 mb-1">Qtd</label>
                            <input type="number" name="mao_obra_quantidade[]" value="1" min="1" class="os-labor-qty w-full px-2.5 py-1.5 text-sm border rounded bg-white">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold text-blue-900 mb-1">Valor Unit. (R$)</label>
                            <input type="text" name="mao_obra_valor[]" placeholder="180,00" class="os-labor-price w-full px-2.5 py-1.5 text-sm font-bold border border-blue-300 rounded bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-amber-800 mb-1">ISS Nova Lima (%)</label>
                            <input type="text" name="mao_obra_iss[]" value="<?= number_format((float)($issPadrao ?? 2.00), 2, ',', '.') ?>" class="os-labor-iss w-full px-2 py-1.5 text-xs border border-amber-200 rounded bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-amber-800 mb-1">Federais (%)</label>
                            <input type="text" name="mao_obra_federal[]" value="<?= number_format((float)($federalPadrao ?? 4.00), 2, ',', '.') ?>" class="os-labor-fed w-full px-2 py-1.5 text-xs border border-amber-200 rounded bg-white">
                        </div>
                        <input type="hidden" name="mao_obra_lc116[]" value="14.01" class="os-labor-lc">
                        <?php if (!empty($isAdmin)): ?>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold text-emerald-800 mb-1">Custo Op. (Admin)</label>
                            <input type="text" name="mao_obra_custo[]" value="0,00" class="os-labor-cost w-full px-2 py-1.5 text-xs border border-emerald-300 rounded bg-emerald-50/40">
                        </div>
                        <?php endif; ?>
                        <div class="sm:col-span-<?= !empty($isAdmin) ? '1' : '3' ?> text-right">
                            <button type="button" class="btn-remove-os-labor text-red-500 hover:text-red-700 px-2 py-1.5 text-sm" title="Remover serviço">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Toggle de Peças / Hardware -->
            <div class="p-3.5 rounded-lg bg-purple-50 border border-purple-200">
                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" id="os-usou-pecas" name="usou_pecas" value="1" class="h-5 w-5 rounded text-purple-600 focus:ring-purple-500">
                    <div>
                        <span class="block text-sm font-bold text-purple-950">Houve uso de peças / hardware?</span>
                        <span class="block text-xs text-purple-700">Marque para informar qual hardware foi usado e o preço de cada peça separadamente.</span>
                    </div>
                </label>
            </div>

            <?php
            $hwCatalogForJs = [];
            foreach (($hardwareCatalog ?? []) as $hw) {
                $hwEntry = [
                    'id'           => (int)$hw['id'],
                    'plataforma'   => strtoupper((string)($hw['plataforma'] ?? 'AMBOS')),
                    'nome'         => (string)$hw['nome'],
                    'marca'        => (string)($hw['marca'] ?? ''),
                    'modelo'       => (string)($hw['modelo'] ?? ''),
                    'categoria'    => (string)($hw['categoria'] ?? ''),
                    'preco_padrao' => (float)$hw['preco_padrao'],
                    'ncm'          => (string)($hw['ncm'] ?? ''),
                ];
                if (!empty($isAdmin)) {
                    $hwEntry['preco_custo'] = (float)($hw['preco_custo'] ?? 0);
                }
                $hwCatalogForJs[] = $hwEntry;
            }
            ?>

            <!-- Área condicional de Peças / Hardware -->
            <div id="os-hardware-section" class="hidden space-y-4 pt-3 border-t border-purple-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-bold text-purple-900">Peças / Hardware Utilizados na Manutenção (Catálogo Unificado + NF-e)</h4>
                        <p class="text-xs text-gray-500">Selecione do Catálogo de Hardware (Desktop/Notebook) para puxar preço de mercado e NCM/CFOP automaticamente, ou digite livremente.</p>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <a href="<?= BASE_URL ?>/m/vendas/catalogo?plataforma=HARDWARE" target="_blank" class="text-xs bg-purple-50 text-purple-800 border border-purple-200 px-3 py-2 rounded-lg hover:bg-purple-100 font-semibold">
                            <i class="fas fa-microchip mr-1"></i> Catálogo Hardware &amp; NF-e
                        </a>
                        <button type="button" id="btn-add-os-part" class="text-xs bg-purple-600 text-white px-3.5 py-2 rounded-lg hover:bg-purple-700 font-semibold">
                            <i class="fas fa-plus mr-1"></i> Adicionar Hardware / Peça
                        </button>
                    </div>
                </div>

                <div id="os-parts-container" class="space-y-2.5">
                    <div class="os-part-row p-3 bg-purple-50/50 rounded-lg border border-purple-100 space-y-2.5">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                            <div class="md:col-span-5">
                                <label class="block text-[11px] font-semibold text-purple-900 mb-1">Selecionar do Catálogo de Hardware (Desktop / Notebook)</label>
                                <select name="peca_catalogo_id[]" class="os-part-catalog w-full px-2.5 py-2 text-xs border border-purple-200 rounded bg-white">
                                    <option value="">— Digitar peça/hardware avulso —</option>
                                    <?php foreach ($hwCatalogForJs as $hw): ?>
                                        <option value="<?= (int)$hw['id'] ?>">
                                            [<?= Security::esc($hw['plataforma']) ?>] <?= Security::esc($hw['nome']) ?><?= $hw['ncm'] ? ' (NCM ' . Security::esc($hw['ncm']) . ')' : '' ?> — R$ <?= number_format($hw['preco_padrao'], 2, ',', '.') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="md:col-span-7">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Descrição do Hardware Usado</label>
                                <input type="text" name="peca_descricao[]" placeholder="Ex: SSD NVMe 500GB Kingston / Memória RAM DDR4 8GB / Tela LED 15.6 Full HD" class="os-part-desc w-full px-3 py-2 text-sm border rounded bg-white">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Qtd</label>
                                <input type="number" name="peca_quantidade[]" value="1" min="1" class="os-part-qty w-full px-2.5 py-1.5 text-sm border rounded bg-white">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Preço Venda (R$)</label>
                                <input type="text" name="peca_valor[]" placeholder="250,00" class="os-part-price w-full px-2.5 py-1.5 text-sm border rounded bg-white font-semibold">
                            </div>
                            <?php if (!empty($isAdmin)): ?>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-emerald-800 mb-1">Custo Peça (Admin)</label>
                                <input type="text" name="peca_custo[]" value="0,00" class="os-part-cost w-full px-2.5 py-1.5 text-sm border border-emerald-300 rounded bg-emerald-50/40">
                            </div>
                            <?php endif; ?>
                            <div class="sm:col-span-<?= !empty($isAdmin) ? '4' : '7' ?> text-right">
                                <button type="button" class="btn-remove-os-part text-red-500 hover:text-red-700 px-2 py-1.5 text-sm" title="Remover peça">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Observações / Nº de Série do Hardware Substituído (opcional)</label>
                    <textarea name="pecas_trocadas" rows="2" placeholder="Ex: SSD Kingston NV2 500GB S/N 50026B778... com garantia de 12 meses" class="w-full px-3 py-2 text-sm border border-purple-200 rounded-lg bg-white"></textarea>
                </div>
            </div>

            <!-- Resumo Financeiro ao Vivo -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-<?= !empty($isAdmin) ? '5' : '4' ?> gap-3 pt-3 border-t text-sm">
                <div class="p-3 rounded-lg bg-blue-50 border border-blue-200">
                    <span class="block text-[11px] font-semibold uppercase text-blue-700">Total Mão de Obra</span>
                    <span id="preview-os-labor" class="text-lg font-extrabold text-blue-900">R$ 0,00</span>
                </div>
                <div class="p-3 rounded-lg bg-purple-50 border border-purple-200">
                    <span class="block text-[11px] font-semibold uppercase text-purple-700">Total Peças / Hardware</span>
                    <span id="preview-os-parts" class="text-lg font-extrabold text-purple-900">R$ 0,00</span>
                </div>
                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200">
                    <span class="block text-[11px] font-semibold uppercase text-amber-800">Impostos (Nova Lima/MG)</span>
                    <span id="preview-os-tax" class="text-lg font-extrabold text-amber-900">R$ 0,00</span>
                    <span id="preview-os-tax-det" class="block text-[10px] text-amber-700">ISS + Federais sobre serviços</span>
                </div>
                <div class="p-3 rounded-lg bg-corpBlue-50 border border-corpBlue-200">
                    <span class="block text-[11px] font-semibold uppercase text-corpBlue-700">Valor Total da OS</span>
                    <span id="preview-os-total" class="text-lg font-extrabold text-corpBlue-900">R$ 0,00</span>
                </div>
                <?php if (!empty($isAdmin)): ?>
                <div class="p-3 rounded-lg bg-emerald-50 border-2 border-emerald-400">
                    <span class="block text-[11px] font-bold uppercase text-emerald-800"><i class="fas fa-lock mr-1"></i>Lucro Líquido (Admin)</span>
                    <span id="preview-os-profit" class="text-lg font-extrabold text-emerald-900">R$ 0,00</span>
                    <span id="preview-os-margin" class="block text-[10px] text-emerald-700 font-semibold">0,0% margem</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BLOCO 4: CHECKLIST E FOTOS -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <div>
                <h3 class="font-bold text-gray-800 mb-3">4. Checklist Físico de Entrada</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($checklistItems as $key => $label): ?>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border cursor-pointer hover:bg-gray-100 text-sm">
                            <input type="checkbox" name="checklist[]" value="<?= Security::esc($key) ?>" class="rounded text-corpBlue-600">
                            <span><?= Security::esc($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="border-t pt-5">
                <h3 class="font-bold text-gray-800 mb-2">5. Fotos do Estado Físico (JPG, PNG ou WEBP)</h3>
                <p class="text-xs text-gray-500 mb-3">Armazenadas com segurança em <code>/storage/uploads</code> (acesso protegido por autenticação).</p>
                <input type="file" name="fotos[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full text-sm border rounded-lg p-2 bg-gray-50">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
                <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="px-5 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50">Cancelar</a>
                <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold text-sm">
                    <i class="fas fa-check-circle mr-2"></i> Abrir Ordem de Serviço
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const isAdmin = <?= !empty($isAdmin) ? 'true' : 'false' ?>;
    const issPadrao = <?= json_encode(number_format((float)($issPadrao ?? 2.00), 2, ',', '.')) ?>;
    const fedPadrao = <?= json_encode(number_format((float)($federalPadrao ?? 4.00), 2, ',', '.')) ?>;
    const tributoPecaPct = <?= json_encode((float)($tributoPecaPadrao ?? 4.00)) ?>;
    const laborCatalog = <?= json_encode($catalogForJs, JSON_UNESCAPED_UNICODE) ?>;
    const catalogById = {};
    laborCatalog.forEach((c) => { catalogById[String(c.id)] = c; });

    const laborContainer = document.getElementById('os-labor-container');
    const chkParts = document.getElementById('os-usou-pecas');
    const partsSection = document.getElementById('os-hardware-section');
    const partsContainer = document.getElementById('os-parts-container');

    function parseMoney(str) {
        if (!str) return 0;
        let s = String(str).trim();
        if (s.includes(',')) {
            s = s.replace(/\./g, '').replace(',', '.');
        }
        const n = parseFloat(s.replace(/[^0-9.-]/g, ''));
        return Number.isFinite(n) && n > 0 ? n : 0;
    }

    function fmtMoney(val) {
        return 'R$ ' + Number(val || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtInput(val) {
        return Number(val || 0).toFixed(2).replace('.', ',');
    }

    function catalogOptionsHtml() {
        let html = '<option value="">— Digitar serviço personalizado —</option>';
        laborCatalog.forEach((srv) => {
            const precoFmt = Number(srv.valor_padrao).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            html += `<option value="${srv.id}">[${srv.categoria}] ${srv.nome} — R$ ${precoFmt}</option>`;
        });
        return html;
    }

    function bindCatalogSelect(row) {
        const sel = row.querySelector('.os-labor-catalog');
        if (!sel) return;
        sel.addEventListener('change', () => {
            const item = catalogById[String(sel.value)];
            if (!item) return;
            const fDesc = row.querySelector('.os-labor-desc');
            const fPrice = row.querySelector('.os-labor-price');
            const fIss = row.querySelector('.os-labor-iss');
            const fFed = row.querySelector('.os-labor-fed');
            const fLc = row.querySelector('.os-labor-lc');
            if (fDesc) fDesc.value = item.nome;
            if (fPrice) fPrice.value = fmtInput(item.valor_padrao);
            if (fIss) fIss.value = fmtInput(item.aliquota_iss);
            if (fFed) fFed.value = fmtInput(item.aliquota_federal);
            if (fLc) fLc.value = item.codigo_lc116 || '14.01';
            <?php if (!empty($isAdmin)): ?>
            const fCost = row.querySelector('.os-labor-cost');
            if (fCost && item.custo_operacional !== undefined) {
                fCost.value = fmtInput(item.custo_operacional);
            }
            <?php endif; ?>
            recalcOsTotals();
        });
    }

    laborContainer?.querySelectorAll('.os-labor-row').forEach(bindCatalogSelect);

    function recalcOsTotals() {
        let labor = 0;
        let laborTax = 0;
        let laborCost = 0;

        laborContainer?.querySelectorAll('.os-labor-row').forEach((row) => {
            const qty = Math.max(1, parseInt(row.querySelector('.os-labor-qty')?.value || '1', 10) || 1);
            const unit = parseMoney(row.querySelector('.os-labor-price')?.value || '0');
            const iss = parseMoney(row.querySelector('.os-labor-iss')?.value || '0');
            const fed = parseMoney(row.querySelector('.os-labor-fed')?.value || '0');
            const sub = qty * unit;
            labor += sub;
            laborTax += sub * ((iss + fed) / 100);
            if (isAdmin) {
                laborCost += qty * parseMoney(row.querySelector('.os-labor-cost')?.value || '0');
            }
        });

        let parts = 0;
        let partsTax = 0;
        let partsCost = 0;
        if (chkParts?.checked) {
            partsContainer?.querySelectorAll('.os-part-row').forEach((row) => {
                const qty = Math.max(1, parseInt(row.querySelector('.os-part-qty')?.value || '1', 10) || 1);
                const unit = parseMoney(row.querySelector('.os-part-price')?.value || '0');
                const sub = qty * unit;
                parts += sub;
                partsTax += sub * (tributoPecaPct / 100);
                if (isAdmin) {
                    partsCost += qty * parseMoney(row.querySelector('.os-part-cost')?.value || '0');
                }
            });
        }

        const total = labor + parts;
        const totalTax = laborTax + partsTax;

        document.getElementById('preview-os-labor').textContent = fmtMoney(labor);
        document.getElementById('preview-os-parts').textContent = fmtMoney(parts);
        document.getElementById('preview-os-tax').textContent = fmtMoney(laborTax);
        document.getElementById('preview-os-tax-det').textContent = partsTax > 0
            ? 'Serviços: ' + fmtMoney(laborTax) + ' · Peças: ' + fmtMoney(partsTax)
            : 'ISSQN Nova Lima + Federais sobre serviços';
        document.getElementById('preview-os-total').textContent = fmtMoney(total);

        if (isAdmin) {
            const profit = total - totalTax - laborCost - partsCost;
            const margin = total > 0 ? (profit / total) * 100 : 0;
            const elProfit = document.getElementById('preview-os-profit');
            const elMargin = document.getElementById('preview-os-margin');
            if (elProfit) elProfit.textContent = fmtMoney(profit);
            if (elMargin) elMargin.textContent = margin.toFixed(1).replace('.', ',') + '% margem líquida';
        }
    }

    document.getElementById('btn-add-os-labor')?.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'os-labor-row p-3.5 bg-blue-50/50 rounded-lg border border-blue-200 space-y-2.5';
        const adminCostCol = isAdmin ? `
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-semibold text-emerald-800 mb-1">Custo Op. (Admin)</label>
                <input type="text" name="mao_obra_custo[]" value="0,00" class="os-labor-cost w-full px-2 py-1.5 text-xs border border-emerald-300 rounded bg-emerald-50/40">
            </div>` : '';
        row.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold text-blue-900 mb-1">Selecionar da Tabela Especialista (opcional)</label>
                    <select name="mao_obra_catalogo_id[]" class="os-labor-catalog w-full px-2.5 py-2 text-xs border border-blue-200 rounded bg-white">${catalogOptionsHtml()}</select>
                </div>
                <div class="md:col-span-7">
                    <label class="block text-[11px] font-semibold text-gray-700 mb-1">Descrição Individual da Mão de Obra</label>
                    <input type="text" name="mao_obra_descricao[]" placeholder="Ex: Instalação de SSD + clonagem / Diagnóstico técnico" class="os-labor-desc w-full px-3 py-2 text-sm border rounded bg-white">
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-medium text-gray-600 mb-1">Qtd</label>
                    <input type="number" name="mao_obra_quantidade[]" value="1" min="1" class="os-labor-qty w-full px-2.5 py-1.5 text-sm border rounded bg-white">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-[11px] font-semibold text-blue-900 mb-1">Valor Unit. (R$)</label>
                    <input type="text" name="mao_obra_valor[]" placeholder="160,00" class="os-labor-price w-full px-2.5 py-1.5 text-sm font-bold border border-blue-300 rounded bg-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-medium text-amber-800 mb-1">ISS Nova Lima (%)</label>
                    <input type="text" name="mao_obra_iss[]" value="${issPadrao}" class="os-labor-iss w-full px-2 py-1.5 text-xs border border-amber-200 rounded bg-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-medium text-amber-800 mb-1">Federais (%)</label>
                    <input type="text" name="mao_obra_federal[]" value="${fedPadrao}" class="os-labor-fed w-full px-2 py-1.5 text-xs border border-amber-200 rounded bg-white">
                </div>
                <input type="hidden" name="mao_obra_lc116[]" value="14.01" class="os-labor-lc">
                ${adminCostCol}
                <div class="sm:col-span-${isAdmin ? '1' : '3'} text-right">
                    <button type="button" class="btn-remove-os-labor text-red-500 hover:text-red-700 px-2 py-1.5 text-sm" title="Remover serviço">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        laborContainer.appendChild(row);
        bindCatalogSelect(row);
    });

    laborContainer?.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-remove-os-labor');
        if (btn && laborContainer.querySelectorAll('.os-labor-row').length > 1) {
            btn.closest('.os-labor-row')?.remove();
            recalcOsTotals();
        }
    });

    chkParts?.addEventListener('change', () => {
        if (chkParts.checked) {
            partsSection.classList.remove('hidden');
        } else {
            partsSection.classList.add('hidden');
        }
        recalcOsTotals();
    });

    const hwCatalog = <?= json_encode($hwCatalogForJs, JSON_UNESCAPED_UNICODE) ?>;
    const hwById = {};
    hwCatalog.forEach((h) => { hwById[String(h.id)] = h; });

    function hwOptionsHtml() {
        let html = '<option value="">— Digitar peça/hardware avulso —</option>';
        hwCatalog.forEach((hw) => {
            const pFmt = Number(hw.preco_padrao).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const ncmTxt = hw.ncm ? ` (NCM ${hw.ncm})` : '';
            html += `<option value="${hw.id}">[${hw.plataforma}] ${hw.nome}${ncmTxt} — R$ ${pFmt}</option>`;
        });
        return html;
    }

    function bindPartCatalogSelect(row) {
        const sel = row.querySelector('.os-part-catalog');
        if (!sel) return;
        sel.addEventListener('change', () => {
            const hw = hwById[String(sel.value)];
            if (!hw) return;
            const fDesc = row.querySelector('.os-part-desc');
            const fPrice = row.querySelector('.os-part-price');
            if (fDesc) fDesc.value = hw.nome;
            if (fPrice) fPrice.value = fmtInput(hw.preco_padrao);
            <?php if (!empty($isAdmin)): ?>
            const fCost = row.querySelector('.os-part-cost');
            if (fCost && hw.preco_custo !== undefined) {
                fCost.value = fmtInput(hw.preco_custo);
            }
            <?php endif; ?>
            recalcOsTotals();
        });
    }

    partsContainer?.querySelectorAll('.os-part-row').forEach(bindPartCatalogSelect);

    document.getElementById('btn-add-os-part')?.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'os-part-row p-3 bg-purple-50/50 rounded-lg border border-purple-100 space-y-2.5';
        const adminPartCost = isAdmin ? `
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-semibold text-emerald-800 mb-1">Custo Peça (Admin)</label>
                <input type="text" name="peca_custo[]" value="0,00" class="os-part-cost w-full px-2.5 py-1.5 text-sm border border-emerald-300 rounded bg-emerald-50/40">
            </div>` : '';
        row.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold text-purple-900 mb-1">Selecionar do Catálogo de Hardware (Desktop / Notebook)</label>
                    <select name="peca_catalogo_id[]" class="os-part-catalog w-full px-2.5 py-2 text-xs border border-purple-200 rounded bg-white">${hwOptionsHtml()}</select>
                </div>
                <div class="md:col-span-7">
                    <label class="block text-[11px] font-medium text-gray-600 mb-1">Descrição do Hardware Usado</label>
                    <input type="text" name="peca_descricao[]" placeholder="Ex: Fonte ATX 500W / Bateria Original / Teclado ABNT2" class="os-part-desc w-full px-3 py-2 text-sm border rounded bg-white">
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-medium text-gray-600 mb-1">Qtd</label>
                    <input type="number" name="peca_quantidade[]" value="1" min="1" class="os-part-qty w-full px-2.5 py-1.5 text-sm border rounded bg-white">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-[11px] font-medium text-gray-600 mb-1">Preço Venda (R$)</label>
                    <input type="text" name="peca_valor[]" placeholder="150,00" class="os-part-price w-full px-2.5 py-1.5 text-sm border rounded bg-white font-semibold">
                </div>
                ${adminPartCost}
                <div class="sm:col-span-${isAdmin ? '4' : '7'} text-right">
                    <button type="button" class="btn-remove-os-part text-red-500 hover:text-red-700 px-2 py-1.5 text-sm" title="Remover peça">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        partsContainer.appendChild(row);
        bindPartCatalogSelect(row);
    });

    partsContainer?.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-remove-os-part');
        if (btn && partsContainer.querySelectorAll('.os-part-row').length > 1) {
            btn.closest('.os-part-row')?.remove();
            recalcOsTotals();
        }
    });

    document.addEventListener('input', (e) => {
        if (e.target.matches('.os-labor-qty, .os-labor-price, .os-labor-iss, .os-labor-fed, .os-labor-cost, .os-part-qty, .os-part-price, .os-part-cost')) {
            recalcOsTotals();
        }
    });

    recalcOsTotals();

    const clienteSel = document.querySelector('select[name="cliente_id"]');
    const assetSel = document.getElementById('os-asset-select');
    async function loadClientAssets(cid) {
        if (!assetSel) return;
        if (!cid) {
            assetSel.innerHTML = '<option value="">Selecione um cliente primeiro para listar o patrimônio...</option>';
            return;
        }
        assetSel.innerHTML = '<option value="">Carregando patrimônio...</option>';
        try {
            const resp = await fetch('<?= BASE_URL ?>/m/assistencia-tecnica/ativosCliente/' + encodeURIComponent(cid));
            const data = await resp.json();
            const list = data.ativos || [];
            if (!list.length) {
                assetSel.innerHTML = '<option value="">Nenhum patrimônio cadastrado para este cliente</option>';
                return;
            }
            assetSel.innerHTML = '<option value="">Não vincular / Digitar manualmente</option>';
            list.forEach((a) => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.nome_equipamento + (a.tag_patrimonio ? ' [' + a.tag_patrimonio + ']' : '') + (a.numero_serie ? ' — S/N: ' + a.numero_serie : '');
                opt.dataset.marca = a.marca || '';
                opt.dataset.modelo = a.modelo || '';
                opt.dataset.sn = a.numero_serie || '';
                opt.dataset.cat = a.categoria || '';
                assetSel.appendChild(opt);
            });
        } catch (e) {
            assetSel.innerHTML = '<option value="">Erro ao carregar patrimônio</option>';
        }
    }
    clienteSel?.addEventListener('change', () => loadClientAssets(clienteSel.value));
    if (clienteSel?.value) loadClientAssets(clienteSel.value);
    assetSel?.addEventListener('change', () => {
        const opt = assetSel.options[assetSel.selectedIndex];
        if (!opt || !opt.value) return;
        const fMarca = document.querySelector('input[name="marca"]');
        const fModelo = document.querySelector('input[name="modelo"]');
        const fSn = document.querySelector('input[name="numero_serie"]');
        const fTipo = document.querySelector('select[name="tipo_equipamento"]');
        if (fMarca && opt.dataset.marca) fMarca.value = opt.dataset.marca;
        if (fModelo && opt.dataset.modelo) fModelo.value = opt.dataset.modelo;
        if (fSn && opt.dataset.sn) fSn.value = opt.dataset.sn;
        if (fTipo && opt.dataset.cat === 'computador') fTipo.value = 'desktop';
        if (fTipo && opt.dataset.cat === 'notebook') fTipo.value = 'notebook';
    });
})();
</script>
