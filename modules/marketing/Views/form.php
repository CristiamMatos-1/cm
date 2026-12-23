<?php
use app\Helpers\Security;
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Nova Proposta / Projeto de Marketing Digital</h2>
            <p class="text-sm text-gray-500">Defina escopo, entregáveis, valores e etapas iniciais (milestones).</p>
        </div>
        <a href="<?= BASE_URL ?>/m/marketing" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/m/marketing/salvar" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente *</label>
                <select name="cliente_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                    <option value="">Selecione o cliente...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= Security::esc($c['nome']) ?> (<?= Security::esc($c['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Responsável Interno</label>
                <select name="responsavel_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                    <option value="">Eu mesmo</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int)$f['id'] ?>"><?= Security::esc($f['nome']) ?> (<?= Security::esc($f['perfil']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Título da Proposta / Projeto *</label>
                <input type="text" name="titulo" required maxlength="180" placeholder="Ex: Gestão de Tráfego Pago + Social Media 2026" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Cobrança *</label>
                <select name="tipo_cobranca" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                    <option value="mensal">Mensalidade Recorrente</option>
                    <option value="unico">Projeto com Valor Único</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$) *</label>
                    <input type="text" name="valor" required placeholder="1.500,00" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Dia Vencimento</label>
                    <input type="number" name="dia_vencimento" value="10" min="1" max="28" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data de Início Prevista</label>
                <input type="date" name="data_inicio" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Previsão de Término / Ciclo</label>
                <input type="date" name="data_previsao_fim" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Escopo do Projeto *</label>
                <textarea name="escopo" rows="4" required placeholder="Descreva objetivos, canais (Meta Ads, Google Ads, SEO, Conteúdo) e estratégia..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Entregáveis *</label>
                <textarea name="entregaveis" rows="3" required placeholder="Ex: 12 artes mensais, 4 vídeos Reels, relatório quinzenal de ROI, gestão de campanhas..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Cronograma Macro</label>
                <textarea name="cronograma" rows="2" placeholder="Ex: Semana 1 Briefing, Semana 2 Planejamento e Setup, Semana 3 Produção e Go-live..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-corpBlue-500"></textarea>
            </div>
        </div>

        <!-- Etapas / Milestones -->
        <div class="border-t pt-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="font-bold text-gray-800">Etapas do Projeto (Milestones)</h3>
                    <p class="text-xs text-gray-500">Deixe em branco para criar automaticamente as 5 etapas padrão (Briefing → Conclusão).</p>
                </div>
                <button type="button" id="btn-add-milestone" class="text-xs bg-indigo-50 text-indigo-700 px-3 py-1.5 rounded-lg hover:bg-indigo-100 font-semibold">
                    <i class="fas fa-plus mr-1"></i> Adicionar Etapa
                </button>
            </div>

            <div id="milestones-container" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-gray-50 rounded-lg border">
                    <div class="md:col-span-5">
                        <input type="text" name="etapa_titulo[]" placeholder="Ex: Briefing e Acessos às Contas" class="w-full px-3 py-2 text-sm border border-gray-300 rounded bg-white">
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

        <div class="flex justify-end pt-4 border-t">
            <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2.5 rounded-lg shadow hover:bg-corpBlue-700 font-semibold text-sm">
                <i class="fas fa-save mr-2"></i> Salvar Proposta e Gerar Link de Aprovação
            </button>
        </div>
    </form>
</div>

<script>
document.getElementById('btn-add-milestone').addEventListener('click', function () {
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
</script>
