<?php
use app\Helpers\Security;
use app\Helpers\UI;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprovação de Orçamento de OS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen py-10 px-4 text-gray-800">
    <div class="max-w-3xl mx-auto">
        <?php if (!$os): ?>
            <div class="bg-white rounded-xl shadow p-8 text-center">
                <h1 class="text-2xl font-bold text-red-700 mb-2">Link Inválido</h1>
                <p class="text-gray-600">Ordem de Serviço não encontrada ou link expirado.</p>
            </div>
        <?php else:
            $flashList = $_SESSION['flash'] ?? [];
            unset($_SESSION['flash']);
            $canDecide = !in_array($os['orcamento_status'], ['aprovado', 'recusado'], true);
        ?>
            <?php foreach ($flashList as $fl): ?>
                <div class="mb-4 p-4 rounded-lg <?= ($fl['type'] ?? '') === 'success' ? 'bg-green-100 text-green-800 border border-green-300' : 'bg-red-100 text-red-800 border border-red-300' ?>">
                    <?= Security::esc($fl['message'] ?? '') ?>
                </div>
            <?php endforeach; ?>

            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="bg-blue-900 text-white p-6">
                    <p class="text-xs uppercase text-blue-200">Orçamento de Assistência Técnica</p>
                    <h1 class="text-2xl font-bold mt-1"><?= Security::esc($os['codigo_os']) ?> — <?= Security::esc($os['marca'] . ' ' . $os['modelo']) ?></h1>
                    <p class="text-sm text-blue-100 mt-1">Cliente: <?= Security::esc($os['cliente_nome']) ?></p>
                </div>

                <div class="p-6 space-y-5">
                    <div>
                        <h2 class="text-xs font-bold uppercase text-gray-500 mb-1">Laudo Técnico Inicial</h2>
                        <div class="p-4 bg-gray-50 rounded-lg border text-sm whitespace-pre-wrap"><?= Security::esc($os['laudo_inicial'] ?: $os['defeito_relatado']) ?></div>
                    </div>

                    <div>
                        <h2 class="text-xs font-bold uppercase text-gray-500 mb-2">Itens do Orçamento</h2>
                        <table class="w-full text-sm border rounded-lg overflow-hidden">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left">Tipo</th>
                                    <th class="px-3 py-2 text-left">Descrição</th>
                                    <th class="px-3 py-2 text-center">Qtd</th>
                                    <th class="px-3 py-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <?php foreach ($itens as $it): ?>
                                <tr>
                                    <td class="px-3 py-2"><?= $it['tipo'] === 'peca' ? 'Peça' : 'Mão de Obra' ?></td>
                                    <td class="px-3 py-2"><?= Security::esc($it['descricao']) ?></td>
                                    <td class="px-3 py-2 text-center"><?= (int)$it['quantidade'] ?></td>
                                    <td class="px-3 py-2 text-right font-semibold"><?= UI::money($it['subtotal']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="text-right text-xl font-bold text-blue-900 mt-3">Total: <?= UI::money($os['valor_total']) ?></div>
                    </div>

                    <?php if ($canDecide): ?>
                        <form action="<?= BASE_URL ?>/m/assistencia-tecnica/decidirOrcamento" method="POST" class="border-t pt-5 space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token) ?>">
                            <input type="hidden" name="token" value="<?= Security::esc($os['token_aprovacao']) ?>">

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Observações (opcional)</label>
                                <textarea name="observacao" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Alguma observação ou motivo em caso de recusa..."></textarea>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-3">
                                <button type="submit" name="acao" value="aprovado" class="flex-1 bg-green-600 text-white py-3 px-4 rounded-lg font-bold hover:bg-green-700">
                                    Aprovar Orçamento e Autorizar Manutenção
                                </button>
                                <button type="submit" name="acao" value="recusado" class="flex-1 bg-red-600 text-white py-3 px-4 rounded-lg font-bold hover:bg-red-700">
                                    Recusar Orçamento
                                </button>
                            </div>
                            <p class="text-[11px] text-gray-400 text-center">Decisão auditada com registro de data, hora, IP e navegador.</p>
                        </form>
                    <?php else: ?>
                        <div class="p-4 rounded-lg <?= $os['orcamento_status'] === 'aprovado' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?> text-sm">
                            Este orçamento já foi <strong><?= Security::esc($os['orcamento_status']) ?></strong>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
