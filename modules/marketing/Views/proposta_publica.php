<?php
use app\Helpers\Security;
use app\Helpers\UI;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprovação de Proposta - Marketing Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen py-10 px-4 text-gray-800">
    <div class="max-w-3xl mx-auto">
        <?php if (!$projeto): ?>
            <div class="bg-white rounded-xl shadow p-8 text-center">
                <h1 class="text-2xl font-bold text-red-700 mb-2">Link de Proposta Inválido</h1>
                <p class="text-gray-600">Esta proposta não foi localizada ou o token informado é inválido.</p>
            </div>
        <?php else:
            $canDecide = in_array($projeto['status'], ['proposta', 'ajuste_solicitado'], true);
            $flashList = $_SESSION['flash'] ?? [];
            unset($_SESSION['flash']);
        ?>
            <?php foreach ($flashList as $fl): ?>
                <div class="mb-4 p-4 rounded-lg <?= ($fl['type'] ?? '') === 'success' ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-red-100 text-red-800 border border-red-300' ?>">
                    <?= Security::esc($fl['message'] ?? '') ?>
                </div>
            <?php endforeach; ?>

            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="bg-blue-900 text-white p-6">
                    <p class="text-xs uppercase tracking-wider text-blue-200">Proposta de Marketing Digital</p>
                    <h1 class="text-2xl font-bold mt-1"><?= Security::esc($projeto['titulo']) ?></h1>
                    <p class="text-sm text-blue-100 mt-1">Cliente: <?= Security::esc($projeto['cliente_nome']) ?></p>
                </div>

                <div class="p-6 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-4 p-4 bg-blue-50 rounded-lg border border-blue-100">
                        <div>
                            <p class="text-xs uppercase text-blue-700 font-semibold">Investimento</p>
                            <p class="text-2xl font-bold text-blue-900"><?= UI::money($projeto['valor']) ?></p>
                            <p class="text-xs text-blue-700"><?= $projeto['tipo_cobranca'] === 'mensal' ? 'Cobrança Mensal (Venc. dia ' . (int)$projeto['dia_vencimento'] . ')' : 'Pagamento Único' ?></p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white border text-blue-900">
                            <?= Security::esc($projetoStatuses[$projeto['status']] ?? $projeto['status']) ?>
                        </span>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold uppercase text-gray-500 mb-1">Escopo</h2>
                        <div class="p-4 bg-gray-50 rounded-lg whitespace-pre-wrap text-sm"><?= Security::esc($projeto['escopo']) ?></div>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold uppercase text-gray-500 mb-1">Entregáveis</h2>
                        <div class="p-4 bg-gray-50 rounded-lg whitespace-pre-wrap text-sm"><?= Security::esc($projeto['entregaveis']) ?></div>
                    </div>

                    <?php if (!empty($etapas)): ?>
                    <div>
                        <h2 class="text-sm font-bold uppercase text-gray-500 mb-2">Etapas Previstas</h2>
                        <ul class="space-y-2">
                            <?php foreach ($etapas as $e): ?>
                                <li class="p-3 bg-gray-50 rounded-lg border text-sm flex justify-between">
                                    <span><strong>#<?= (int)$e['ordem'] ?></strong> <?= Security::esc($e['titulo']) ?></span>
                                    <?php if (!empty($e['prazo'])): ?>
                                        <span class="text-xs text-gray-500">Prazo: <?= UI::date($e['prazo']) ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <?php if ($canDecide): ?>
                        <form action="<?= BASE_URL ?>/m/marketing/decidirProposta" method="POST" class="border-t pt-6 space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                            <input type="hidden" name="token" value="<?= Security::esc($projeto['token_aprovacao']) ?>">

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Observações ou Ajustes Desejados (opcional)</label>
                                <textarea name="observacao" rows="3" placeholder="Informe detalhes caso queira solicitar ajustes..." class="w-full px-3 py-2 border rounded-lg text-sm"></textarea>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-3">
                                <button type="submit" name="acao" value="aprovado" class="flex-1 bg-green-600 text-white py-3 px-4 rounded-lg font-bold hover:bg-green-700">
                                    Aprovar Proposta e Iniciar Projeto
                                </button>
                                <button type="submit" name="acao" value="ajuste_solicitado" class="flex-1 bg-orange-500 text-white py-3 px-4 rounded-lg font-bold hover:bg-orange-600">
                                    Solicitar Ajustes
                                </button>
                            </div>
                            <p class="text-[11px] text-gray-400 text-center">Ao responder, data, hora, IP e navegador serão registrados em log de auditoria.</p>
                        </form>
                    <?php else: ?>
                        <div class="p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm">
                            Esta proposta já foi aprovada/processada em <?= UI::date($projeto['aprovado_em'] ?? $projeto['updated_at'], true) ?>.
                            Acesse o portal do cliente para acompanhar a timeline em tempo real.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
