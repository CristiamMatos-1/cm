<?php
require_once APP_PATH . '/Views/layout/header.php';
use app\Helpers\Security;

$inputClass = 'w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-corpBlue-500';
$categorias = $categorias ?? [];
$prioridades = $prioridades ?? [];
$prefillCliente = (int)($prefillCliente ?? 0);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-headset text-corpBlue-600 mr-2"></i> Abrir Novo Chamado ITSM</h2>
            <p class="text-sm text-gray-500">Abertura direta pela equipe interna DevSolutio com vínculo a cliente, solicitante, categoria, prioridade, patrimônio e OS.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/chamados" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar para Chamados
        </a>
    </div>

    <form action="<?= BASE_URL ?>/admin/salvarChamado" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="itsm_cliente_id" class="block text-sm font-semibold text-gray-700">Cliente *</label>
                    <button type="button" onclick="window.openQuickClientModal('#itsm_cliente_id')" class="text-xs font-semibold text-corpBlue-600 hover:underline">
                        <i class="fas fa-user-plus mr-0.5"></i> + Novo Cliente
                    </button>
                </div>
                <select id="itsm_cliente_id" name="cliente_id" required class="<?= $inputClass ?>">
                    <option value="">Selecione o cliente...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $prefillCliente === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= Security::esc($c['nome']) ?><?= !empty($c['cpf_cnpj']) ? ' (' . Security::esc($c['cpf_cnpj']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="solicitante_nome" class="block text-sm font-semibold text-gray-700 mb-1">Solicitante / Contato</label>
                <input type="text" id="solicitante_nome" name="solicitante_nome" maxlength="150" placeholder="Nome de quem reportou (vazio = responsável do cliente)" class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="tipo_servico" class="block text-sm font-semibold text-gray-700 mb-1">Assunto / Tipo de Serviço *</label>
                <input type="text" id="tipo_servico" name="tipo_servico" required maxlength="150" placeholder="Ex.: Falha na VPN, Lentidão no Servidor, Troca de SSD..." class="<?= $inputClass ?>">
            </div>

            <div>
                <label for="categoria" class="block text-sm font-semibold text-gray-700 mb-1">Categoria ITSM *</label>
                <select id="categoria" name="categoria" class="<?= $inputClass ?>">
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= Security::esc($cat) ?>"><?= Security::esc($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="prioridade" class="block text-sm font-semibold text-gray-700 mb-1">Prioridade *</label>
                <select id="prioridade" name="prioridade" class="<?= $inputClass ?>">
                    <?php foreach ($prioridades as $k => $lbl): ?>
                        <option value="<?= Security::esc($k) ?>" <?= $k === 'normal' ? 'selected' : '' ?>><?= Security::esc($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="status" class="block text-sm font-semibold text-gray-700 mb-1">Status Inicial</label>
                    <select id="status" name="status" class="<?= $inputClass ?>">
                        <option value="aberto">Aberto</option>
                        <option value="andamento">Em Andamento</option>
                        <option value="em_analise">Em Análise</option>
                        <option value="em_execucao">Em Execução</option>
                        <option value="esperando_peca">Esperando Peça</option>
                    </select>
                </div>
                <div>
                    <label for="atendimento" class="block text-sm font-semibold text-gray-700 mb-1">Atendimento</label>
                    <select id="atendimento" name="atendimento" class="<?= $inputClass ?>">
                        <option value="">A definir</option>
                        <option value="remoto">Remoto</option>
                        <option value="presencial">Presencial</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Vínculos com Patrimônio e Ordem de Serviço -->
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="itsm_asset_id" class="block text-xs font-bold uppercase text-slate-700 mb-1"><i class="fas fa-desktop mr-1 text-corpBlue-600"></i> Equipamento / Patrimônio (opcional)</label>
                <select id="itsm_asset_id" name="asset_id" class="<?= $inputClass ?>">
                    <option value="">Nenhum patrimônio vinculado</option>
                    <?php foreach ($ativos as $a): ?>
                        <option value="<?= (int)$a['id'] ?>"><?= Security::esc($a['nome_equipamento']) ?><?= !empty($a['tag_patrimonio']) ? ' [' . Security::esc($a['tag_patrimonio']) . ']' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="itsm_os_id" class="block text-xs font-bold uppercase text-slate-700 mb-1"><i class="fas fa-wrench mr-1 text-corpBlue-600"></i> Ordem de Serviço (OS) Vinculada (opcional)</label>
                <select id="itsm_os_id" name="os_id" class="<?= $inputClass ?>">
                    <option value="">Nenhuma OS vinculada</option>
                    <?php foreach ($ordens as $o): ?>
                        <option value="<?= (int)$o['id'] ?>"><?= Security::esc($o['codigo_os']) ?> — <?= Security::esc(trim(($o['marca'] ?? '') . ' ' . ($o['modelo'] ?? ''))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Atribuição da Equipe DevSolutio -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Técnico Responsável</label>
                <select name="tecnico_id" class="<?= $inputClass ?>">
                    <option value="">Não atribuído</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= (int)$f['id'] === $currentUserId ? 'selected' : '' ?>>
                            <?= Security::esc($f['nome']) ?> (<?= Security::esc(ucfirst($f['perfil'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Engenheiro Responsável</label>
                <select name="engenheiro_id" class="<?= $inputClass ?>">
                    <option value="">Não atribuído</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int)$f['id'] ?>"><?= Security::esc($f['nome']) ?> (<?= Security::esc(ucfirst($f['perfil'])) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Programador Responsável</label>
                <select name="programador_id" class="<?= $inputClass ?>">
                    <option value="">Não atribuído</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= (int)$f['id'] ?>"><?= Security::esc($f['nome']) ?> (<?= Security::esc(ucfirst($f['perfil'])) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label for="descricao" class="block text-sm font-semibold text-gray-700 mb-1">Descrição Detalhada do Incidente / Solicitação *</label>
            <textarea id="descricao" name="descricao" rows="5" required placeholder="Descreva sintomas, diagnóstico inicial, contexto e ações solicitadas..." class="<?= $inputClass ?>"></textarea>
        </div>

        <div class="p-4 rounded-xl bg-indigo-50/60 border border-indigo-200 space-y-3">
            <span class="block text-xs font-bold uppercase text-indigo-900">
                <i class="fas fa-clipboard-check mr-1"></i> Requisitos da Solicitação &amp; Critérios de Aceite (ISO/IEC/IEEE 29148)
            </span>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label for="requisitos_solicitacao" class="block text-xs font-semibold text-gray-700 mb-1">Requisitos do Solicitante / Restrições</label>
                    <textarea id="requisitos_solicitacao" name="requisitos_solicitacao" rows="2" placeholder="Ex.: Janela de manutenção, impacto permitido, requisitos de segurança..." class="<?= $inputClass ?>"></textarea>
                </div>
                <div>
                    <label for="criterios_aceite" class="block text-xs font-semibold text-gray-700 mb-1">Critérios de Aceite para Encerramento</label>
                    <textarea id="criterios_aceite" name="criterios_aceite" rows="2" placeholder="Ex.: Serviço validado pelo solicitante sem erros, evidência anexada..." class="<?= $inputClass ?>"></textarea>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
            <div>
                <label for="midia" class="block text-xs font-semibold text-gray-700 mb-1">Anexar Evidência (Foto ou Vídeo opcional)</label>
                <input type="file" id="midia" name="midia" accept="image/*,video/*" class="w-full text-xs text-gray-600 border border-gray-300 rounded-lg p-1.5">
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer md:mt-4">
                <input type="checkbox" name="notificar_cliente" value="1" checked class="h-4 w-4 rounded text-corpBlue-600">
                <span>Notificar cliente sobre a abertura deste chamado (E-mail / WhatsApp)</span>
            </label>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="<?= BASE_URL ?>/admin/chamados" class="px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancelar</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-sm font-bold shadow">
                <i class="fas fa-plus-circle mr-1"></i> Abrir Chamado ITSM
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    var cliSel = document.getElementById('itsm_cliente_id');
    var assetSel = document.getElementById('itsm_asset_id');
    var osSel = document.getElementById('itsm_os_id');
    if (!cliSel || !assetSel || !osSel) return;

    cliSel.addEventListener('change', async function() {
        var cid = cliSel.value;
        assetSel.innerHTML = '<option value="">Carregando...</option>';
        osSel.innerHTML = '<option value="">Carregando...</option>';
        if (!cid) {
            assetSel.innerHTML = '<option value="">Nenhum patrimônio vinculado</option>';
            osSel.innerHTML = '<option value="">Nenhuma OS vinculada</option>';
            return;
        }
        try {
            var resp = await fetch('<?= BASE_URL ?>/admin/ativosCliente/' + encodeURIComponent(cid), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            assetSel.innerHTML = '<option value="">Nenhum patrimônio vinculado</option>';
            (data.assets || []).forEach(function(a) {
                var opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.nome_equipamento + (a.tag_patrimonio ? ' [' + a.tag_patrimonio + ']' : '');
                assetSel.appendChild(opt);
            });
            osSel.innerHTML = '<option value="">Nenhuma OS vinculada</option>';
            (data.ordens || []).forEach(function(o) {
                var opt = document.createElement('option');
                opt.value = o.id;
                opt.textContent = o.codigo_os + ' — ' + ((o.marca || '') + ' ' + (o.modelo || '')).trim();
                osSel.appendChild(opt);
            });
        } catch (e) {
            assetSel.innerHTML = '<option value="">Nenhum patrimônio vinculado</option>';
            osSel.innerHTML = '<option value="">Nenhuma OS vinculada</option>';
        }
    });
})();
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
