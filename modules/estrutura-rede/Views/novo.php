<?php
require_once APP_PATH . '/Views/layout/header.php';

use app\Helpers\Security;

$clientes = $clientes ?? [];
$funcionarios = $funcionarios ?? [];
$ordens = $ordens ?? [];
$tipoLabels = $tipoLabels ?? [];
$alturaLabels = $alturaLabels ?? [];
$prefillCliente = (int)($prefillCliente ?? 0);
$prefillOs = (int)($prefillOs ?? 0);
$csrf = Security::esc($csrf_token ?? '');
?>

<div class="max-w-4xl mx-auto space-y-5 pb-10">
    <div>
        <a href="<?= BASE_URL ?>/m/estrutura-rede" class="text-xs font-semibold text-corpBlue-600 hover:underline">
            <i class="fas fa-arrow-left mr-1"></i> Voltar para Projetos de Estrutura de Rede
        </a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">Novo Projeto / OS de Estrutura de Rede</h1>
        <p class="text-xs text-gray-600 mt-0.5">Registre os dados iniciais e o checklist de levantamento técnico em campo.</p>
    </div>

    <form action="<?= BASE_URL ?>/m/estrutura-rede/salvarProjeto" method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 md:p-6 space-y-6 text-xs">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <!-- Identificação -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide border-b border-gray-100 pb-2">
                <i class="fas fa-folder-plus mr-1"></i> 1. Identificação do Projeto
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Cliente *</label>
                    <select name="cliente_id" id="rede_cliente_id" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg bg-white">
                        <option value="">Selecione o cliente...</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $prefillCliente === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($c['nome']) ?><?= !empty($c['cpf_cnpj']) ? ' (' . Security::esc($c['cpf_cnpj']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block font-semibold text-gray-700 mb-1">Título do Projeto / Obra *</label>
                    <input type="text" name="titulo" required placeholder="Ex.: Cabeamento Estruturado Cat6 — Matriz 2º Andar (24 Pontos)" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Fluxo / Modalidade *</label>
                    <select name="tipo_projeto" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg bg-white font-semibold">
                        <?php foreach ($tipoLabels as $k => $lbl): ?>
                            <option value="<?= $k ?>"><?= Security::esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Vínculo com OS Existente (opcional)</label>
                    <select name="os_id" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg bg-white">
                        <option value="">Sem vínculo com OS</option>
                        <?php foreach ($ordens as $o): ?>
                            <option value="<?= (int)$o['id'] ?>" <?= $prefillOs === (int)$o['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($o['codigo_os']) ?> — <?= Security::esc($o['cliente_nome'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Responsável Técnico</label>
                    <select name="responsavel_id" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg bg-white">
                        <option value="">Selecione...</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int)$f['id'] ?>" <?= (int)($_SESSION['user_id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>>
                                <?= Security::esc($f['nome']) ?> (<?= Security::esc($f['perfil']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Endereço da Obra</label>
                    <input type="text" name="endereco_obra" placeholder="Deixe vazio para usar o endereço do cadastro do cliente" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg">
                </div>
            </div>
        </div>

        <!-- Checklist de Visita Técnica -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide border-b border-gray-100 pb-2">
                <i class="fas fa-clipboard-check mr-1"></i> 2. Checklist de Levantamento de Campo
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Distância Média ao Rack (m)</label>
                    <input type="text" name="distancia_media_rack_m" placeholder="Ex.: 25" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Qtd. Pontos Estimada</label>
                    <input type="number" name="qtd_pontos_estimada" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Trabalho em Altura</label>
                    <select name="trabalho_altura" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <?php foreach ($alturaLabels as $k => $lbl): ?>
                            <option value="<?= $k ?>"><?= Security::esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Tipo de Infraestrutura</label>
                    <input type="text" name="tipo_infraestrutura" placeholder="Forro de gesso, eletrocalha, alvenaria, piso elevado..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Observações da Visita Técnica</label>
                <textarea name="observacoes_levantamento" rows="3" placeholder="Horário permitido para obra, necessidade de passagem por laje/shaft, pontos elétricos..." class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
            </div>
        </div>

        <!-- Parâmetros Comerciais -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-corpBlue-900 uppercase tracking-wide border-b border-gray-100 pb-2">
                <i class="fas fa-percentage mr-1"></i> 3. Parâmetros de Cálculo e Prazo
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">% Perda / Sobra de Cabo</label>
                    <input type="text" name="percentual_perda_cabo" value="15" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-bold text-amber-800">
                    <span class="text-[11px] text-gray-500">Padrão técnico: 10% a 15%</span>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">% BDI (Impostos / Indiretos)</label>
                    <input type="text" name="percentual_bdi" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg font-bold text-indigo-800">
                    <span class="text-[11px] text-gray-500">Aplicado sobre os unitários</span>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Início Previsto</label>
                    <input type="date" name="data_inicio" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Previsão de Entrega</label>
                    <input type="date" name="data_previsao" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="<?= BASE_URL ?>/m/estrutura-rede" class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50">Cancelar</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-corpBlue-600 hover:bg-corpBlue-700 text-white font-bold shadow cursor-pointer">
                <i class="fas fa-check mr-1"></i> Criar Projeto e Montar Orçamento
            </button>
        </div>
    </form>
</div>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
