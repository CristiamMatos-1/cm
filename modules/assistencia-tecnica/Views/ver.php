<?php
use app\Helpers\Security;
use app\Helpers\UI;
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h2 class="text-2xl font-bold text-gray-800 font-mono"><?= Security::esc($os['codigo_os']) ?></h2>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                    <?= Security::esc($statusLabels[$os['status']] ?? $os['status']) ?>
                </span>
                <?php if (!empty($os['pago'])): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">PAGO</span>
                <?php endif; ?>
            </div>
            <p class="text-sm text-gray-500 mt-1">
                <?= $os['tipo_equipamento'] === 'desktop' ? 'Desktop' : 'Notebook' ?>
                <strong><?= Security::esc($os['marca'] . ' ' . $os['modelo']) ?></strong>
                &middot; Cliente: <strong><?= Security::esc($os['cliente_nome']) ?></strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/relatorio/<?= (int)$os['id'] ?>" target="_blank" class="bg-corpBlue-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-corpBlue-700 shadow-sm">
                <i class="fas fa-print mr-1"></i> Imprimir (A4)
            </a>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/relatorioPdf/<?= (int)$os['id'] ?>" class="bg-red-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-red-700 shadow-sm">
                <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
            </a>
            <?php if ($isStaff): ?>
                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/enviarRelatorio/<?= (int)$os['id'] ?>" method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <button type="submit" class="bg-emerald-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-emerald-700">
                        <i class="fas fa-paper-plane mr-1"></i> Enviar Relatório ao Cliente
                    </button>
                </form>
                <a href="<?= BASE_URL ?>/m/pagamentos/nova?origem_tipo=os&origem_id=<?= (int)$os['id'] ?>&cliente_id=<?= (int)$os['cliente_id'] ?>&valor=<?= urlencode((string)$os['valor_total']) ?>"
                   class="bg-amber-600 text-white px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-amber-700">
                    <i class="fas fa-credit-card mr-1"></i> Cobrar (Mercado Pago)
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/m/assistencia-tecnica" class="bg-white border border-gray-300 text-gray-700 px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-gray-50">
                Voltar
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Principal -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Dados de Entrada + Descrição do Serviço + Checklist -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                <h3 class="font-bold text-gray-800 border-b pb-2">Dados do Equipamento e Serviço</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-500">Equipamento:</span> <strong><?= $os['tipo_equipamento'] === 'desktop' ? 'Computador (Desktop)' : 'Notebook' ?> — <?= Security::esc($os['marca'] . ' ' . $os['modelo']) ?></strong></div>
                    <div><span class="text-gray-500">Nº de Série:</span> <strong><?= Security::esc($os['numero_serie'] ?: '-') ?></strong></div>
                    <div class="sm:col-span-2"><span class="text-gray-500">Acessórios Deixados:</span> <strong><?= Security::esc($os['acessorios_deixados'] ?: 'Nenhum') ?></strong></div>
                    <?php if (!empty($os['descricao_servico'])): ?>
                    <div class="sm:col-span-2">
                        <p class="text-gray-500 font-semibold mb-1">Descrição do Serviço:</p>
                        <div class="p-3 bg-blue-50/70 rounded-lg border border-blue-100 whitespace-pre-wrap text-gray-800"><?= Security::esc($os['descricao_servico']) ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="sm:col-span-2">
                        <p class="text-gray-500 font-semibold mb-1">Defeito Apresentado pelo Cliente:</p>
                        <div class="p-3 bg-gray-50 rounded-lg border whitespace-pre-wrap"><?= Security::esc($os['defeito_relatado']) ?></div>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase text-gray-500 mb-2">Checklist de Entrada</p>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($checklistItems as $k => $lbl):
                            $ok = !empty($checklist[$k]);
                        ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $ok ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-gray-100 text-gray-500' ?>">
                                <i class="fas <?= $ok ? 'fa-check text-green-600' : 'fa-minus text-gray-400' ?> mr-1"></i>
                                <?= Security::esc($lbl) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Orçamento (Mão de Obra e Peças / Hardware Utilizado) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                <div class="flex items-center justify-between border-b pb-2">
                    <h3 class="font-bold text-gray-800">Valores — Mão de Obra e Peças / Hardware Utilizado</h3>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-800 font-semibold">
                        Status Orçamento: <?= Security::esc(ucfirst(str_replace('_', ' ', (string)$os['orcamento_status']))) ?>
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500">Tipo</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500">Descrição do Serviço / Hardware Usado</th>
                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-500">Qtd</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold text-gray-500">Subtotal</th>
                                <?php if ($isStaff): ?><th class="px-3 py-2"></th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($itens)): ?>
                                <tr><td colspan="<?= $isStaff ? 5 : 4 ?>" class="px-3 py-4 text-center text-gray-400">Nenhum item adicionado ao orçamento.</td></tr>
                            <?php else: ?>
                                <?php foreach ($itens as $it): ?>
                                <tr>
                                    <td class="px-3 py-2">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $it['tipo'] === 'peca' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' ?>">
                                            <?= $it['tipo'] === 'peca' ? 'Peça / Hardware' : 'Mão de Obra' ?>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 font-medium"><?= Security::esc($it['descricao']) ?></td>
                                    <td class="px-3 py-2 text-center"><?= (int)$it['quantidade'] ?></td>
                                    <td class="px-3 py-2 text-right font-semibold"><?= UI::money($it['subtotal']) ?></td>
                                    <?php if ($isStaff): ?>
                                    <td class="px-3 py-2 text-right">
                                        <form action="<?= BASE_URL ?>/m/assistencia-tecnica/removerItem/<?= (int)$it['id'] ?>" method="POST" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t text-sm">
                    <div class="p-3 rounded-lg bg-blue-50 border border-blue-100">
                        <span class="block text-xs text-blue-700 font-semibold uppercase">Preço da Mão de Obra</span>
                        <strong class="text-lg text-blue-900"><?= UI::money($os['valor_mao_obra']) ?></strong>
                    </div>
                    <div class="p-3 rounded-lg bg-purple-50 border border-purple-100">
                        <span class="block text-xs text-purple-700 font-semibold uppercase">Preço das Peças</span>
                        <strong class="text-lg text-purple-900"><?= UI::money($os['valor_pecas']) ?></strong>
                    </div>
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-100">
                        <span class="block text-xs text-emerald-700 font-semibold uppercase">Total da OS</span>
                        <strong class="text-lg text-emerald-900"><?= UI::money($os['valor_total']) ?></strong>
                    </div>
                </div>

                <?php if ($isStaff): ?>
                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/adicionarItem/<?= (int)$os['id'] ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-3 border-t">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                    <select name="tipo" class="sm:col-span-3 px-2 py-2 text-xs border rounded-lg">
                        <option value="peca">Peça / Hardware</option>
                        <option value="mao_obra">Mão de Obra</option>
                    </select>
                    <input type="text" name="descricao" required placeholder="Ex: SSD NVMe 500GB Kingston / Memória DDR4 8GB / Formatação" class="sm:col-span-4 px-3 py-2 text-xs border rounded-lg">
                    <input type="number" name="quantidade" value="1" min="1" class="sm:col-span-1 px-2 py-2 text-xs border rounded-lg">
                    <input type="text" name="valor_unitario" required placeholder="Preço R$" class="sm:col-span-2 px-2 py-2 text-xs border rounded-lg">
                    <button type="submit" class="sm:col-span-2 bg-corpBlue-600 text-white px-3 py-2 rounded-lg text-xs font-semibold hover:bg-corpBlue-700">+ Adicionar</button>
                </form>
                <?php endif; ?>
            </div>

            <!-- Execução / Laudo Técnico, Serviço Executado e Hardware Utilizado -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">Controle de Bancada, Laudo Técnico e Serviço Executado</h3>

                <?php if ($isStaff): ?>
                <form action="<?= BASE_URL ?>/m/assistencia-tecnica/atualizarBancada/<?= (int)$os['id'] ?>" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Status da Bancada</label>
                            <select name="status" class="w-full px-3 py-2 text-sm border rounded-lg">
                                <?php foreach ($statusLabels as $k => $lbl): ?>
                                    <option value="<?= Security::esc($k) ?>" <?= $os['status'] === $k ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Status do Orçamento</label>
                            <select name="orcamento_status" class="w-full px-3 py-2 text-sm border rounded-lg">
                                <?php foreach (['rascunho' => 'Rascunho', 'aguardando_aprovacao' => 'Aguardando Aprovação', 'aprovado' => 'Aprovado', 'recusado' => 'Recusado'] as $ok => $ol): ?>
                                    <option value="<?= $ok ?>" <?= $os['orcamento_status'] === $ok ? 'selected' : '' ?>><?= $ol ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Preço da Mão de Obra (R$)</label>
                            <input type="text" name="valor_mao_obra" value="<?= number_format((float)$os['valor_mao_obra'], 2, ',', '.') ?>" class="w-full px-3 py-2 text-sm font-semibold border border-blue-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Garantia (dias)</label>
                            <input type="number" name="garantia_dias" min="0" value="<?= (int)$os['garantia_dias'] ?>" class="w-full px-3 py-2 text-sm border rounded-lg">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Descrição do Serviço</label>
                        <input type="text" name="descricao_servico" value="<?= Security::esc($os['descricao_servico'] ?? '') ?>" placeholder="Ex: Manutenção corretiva, formatação, troca de SSD..." class="w-full px-3 py-2 text-sm border rounded-lg">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Defeito Apresentado pelo Cliente</label>
                        <textarea name="defeito_relatado" rows="2" required class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['defeito_relatado'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Laudo Técnico (Análise e Diagnóstico)</label>
                        <textarea name="laudo_inicial" rows="3" class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['laudo_inicial'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Diagnóstico Final / Testes Complementares</label>
                        <textarea name="diagnostico_final" rows="2" class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['diagnostico_final'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Serviço Executado</label>
                        <textarea name="solucao_aplicada" rows="3" class="w-full px-3 py-2 text-sm border rounded-lg"><?= Security::esc($os['solucao_aplicada'] ?? '') ?></textarea>
                    </div>

                    <div class="p-4 rounded-lg bg-purple-50/70 border border-purple-200 space-y-3">
                        <label class="inline-flex items-center gap-2 text-sm font-bold text-purple-950 cursor-pointer">
                            <input type="checkbox" name="usou_pecas" value="1" <?= (!empty($os['usou_pecas']) || (float)$os['valor_pecas'] > 0) ? 'checked' : '' ?> class="h-4 w-4 rounded text-purple-600">
                            <span>Houve uso de peças / hardware nesta manutenção</span>
                        </label>
                        <div>
                            <label class="block text-xs font-semibold text-purple-900 mb-1">Descrição de Qual Hardware / Peças Foram Usados (modelo, capacidade, nº série)</label>
                            <textarea name="pecas_trocadas" rows="3" placeholder="Ex: 1x SSD NVMe 500GB Kingston NV2, 1x Memória RAM DDR4 8GB 3200MHz Crucial..." class="w-full px-3 py-2 text-sm border border-purple-200 rounded-lg bg-white"><?= Security::esc($os['pecas_trocadas'] ?? '') ?></textarea>
                            <p class="text-[11px] text-purple-700 mt-1">Para somar o preço de cada peça ao total da OS, adicione a peça no quadro "Valores — Mão de Obra e Peças" acima.</p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-corpBlue-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-corpBlue-700">
                            <i class="fas fa-save mr-1"></i> Salvar Ordem de Serviço
                        </button>
                    </div>
                </form>
                <?php else: ?>
                    <div class="space-y-3 text-sm">
                        <div><strong>Laudo Técnico:</strong><div class="p-3 bg-gray-50 rounded border mt-1 whitespace-pre-wrap"><?= Security::esc($os['diagnostico_final'] ?: ($os['laudo_inicial'] ?: 'Em análise técnica.')) ?></div></div>
                        <?php if (!empty($os['solucao_aplicada'])): ?>
                            <div><strong>Serviço Executado:</strong><div class="p-3 bg-blue-50 rounded border mt-1 whitespace-pre-wrap"><?= Security::esc($os['solucao_aplicada']) ?></div></div>
                        <?php endif; ?>
                        <?php if (!empty($os['pecas_trocadas']) || !empty($os['usou_pecas'])): ?>
                            <div><strong>Hardware / Peças Utilizadas:</strong><div class="p-3 bg-purple-50 rounded border border-purple-100 mt-1 whitespace-pre-wrap"><?= Security::esc($os['pecas_trocadas'] ?: 'Peças listadas no orçamento acima.') ?></div></div>
                        <?php endif; ?>
                        <div><strong>Garantia:</strong> <?= (int)$os['garantia_dias'] ?> dias</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Coluna Direita: Link de Aprovação, Log e Fotos -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                <h3 class="font-bold text-gray-800 border-b pb-2">Link de Aprovação do Orçamento</h3>
                <div class="flex gap-2">
                    <input type="text" readonly value="<?= Security::esc($approvalLink) ?>" id="os-approval-link" class="w-full px-2 py-1.5 text-xs font-mono border rounded bg-gray-50">
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('os-approval-link').value); window.UI?.toast('success','Link copiado!');" class="px-2.5 py-1.5 bg-corpBlue-600 text-white rounded text-xs">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
                <?php if (!empty($os['relatorio_enviado_em'])): ?>
                    <p class="text-xs text-green-700"><i class="fas fa-check-circle mr-1"></i> Relatório enviado em <?= UI::date($os['relatorio_enviado_em'], true) ?></p>
                <?php endif; ?>

                <?php if (!empty($logs)): ?>
                    <div class="pt-2 border-t space-y-2 text-xs">
                        <p class="font-semibold text-gray-700">Auditoria de Aprovação:</p>
                        <?php foreach ($logs as $lg): ?>
                            <div class="p-2 bg-gray-50 rounded border">
                                <strong class="<?= $lg['acao'] === 'aprovado' ? 'text-green-700' : 'text-red-700' ?>"><?= ucfirst(Security::esc($lg['acao'])) ?></strong>
                                em <?= UI::date($lg['created_at'], true) ?> (IP <?= Security::esc($lg['ip_address']) ?>)
                                <?php if (!empty($lg['observacao'])): ?>
                                    <p class="italic text-gray-600 mt-1">"<?= Security::esc($lg['observacao']) ?>"</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Fotos Seguras -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                <h3 class="font-bold text-gray-800 border-b pb-2">Fotos do Equipamento</h3>
                <?php if ($isStaff): ?>
                    <form action="<?= BASE_URL ?>/m/assistencia-tecnica/uploadFoto/<?= (int)$os['id'] ?>" method="POST" enctype="multipart/form-data" class="space-y-2">
                        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                        <div class="flex gap-2">
                            <select name="categoria" class="px-2 py-1.5 text-xs border rounded">
                                <option value="entrada">Entrada</option>
                                <option value="bancada">Bancada</option>
                                <option value="saida">Saída</option>
                            </select>
                            <input type="text" name="legenda" placeholder="Legenda opcional" class="flex-1 px-2 py-1.5 text-xs border rounded">
                        </div>
                        <input type="file" name="foto" required accept="image/jpeg,image/png,image/webp" class="w-full text-xs border rounded p-1">
                        <button type="submit" class="w-full bg-indigo-600 text-white py-1.5 rounded text-xs font-semibold hover:bg-indigo-700">Enviar Foto</button>
                    </form>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-2">
                    <?php if (empty($fotos)): ?>
                        <p class="col-span-2 text-xs text-gray-400 text-center py-4">Nenhuma foto registrada.</p>
                    <?php else: ?>
                        <?php foreach ($fotos as $ft): ?>
                            <a href="<?= BASE_URL ?>/m/assistencia-tecnica/verFoto/<?= (int)$ft['id'] ?>" target="_blank" class="block border rounded-lg overflow-hidden hover:border-corpBlue-500">
                                <img src="<?= BASE_URL ?>/m/assistencia-tecnica/verFoto/<?= (int)$ft['id'] ?>" alt="<?= Security::esc($ft['legenda'] ?: 'Foto OS') ?>" class="w-full h-24 object-cover">
                                <div class="px-2 py-1 text-[10px] bg-gray-50 text-gray-600 truncate"><?= Security::esc(ucfirst($ft['categoria']) . ($ft['legenda'] ? ': ' . $ft['legenda'] : '')) ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
