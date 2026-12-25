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

                    <?php
                    $laborItems = array_values(array_filter($itens, static fn(array $it): bool => ($it['tipo'] ?? '') === 'mao_obra'));
                    $partItems  = array_values(array_filter($itens, static fn(array $it): bool => ($it['tipo'] ?? '') !== 'mao_obra'));
                    $resFin     = $resumoFinanceiro ?? [];
                    ?>
                    <div class="space-y-4">
                        <div>
                            <h2 class="text-xs font-bold uppercase text-blue-800 mb-2">Mão de Obra Especializada (Serviços Discriminados)</h2>
                            <table class="w-full text-sm border rounded-lg overflow-hidden">
                                <thead class="bg-blue-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Descrição do Serviço</th>
                                        <th class="px-3 py-2 text-center">Qtd</th>
                                        <th class="px-3 py-2 text-right">Unitário</th>
                                        <th class="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <?php if (empty($laborItems)): ?>
                                        <tr><td colspan="4" class="px-3 py-3 text-center text-gray-400 text-xs">Nenhum serviço discriminado.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($laborItems as $it):
                                            $aliqIss = isset($it['aliquota_iss']) ? (float)$it['aliquota_iss'] : 2.00;
                                            $aliqFed = isset($it['aliquota_federal']) ? (float)$it['aliquota_federal'] : 4.00;
                                            $aliqTot = round($aliqIss + $aliqFed, 2);
                                        ?>
                                        <tr>
                                            <td class="px-3 py-2">
                                                <div class="font-medium"><?= Security::esc($it['descricao']) ?></div>
                                                <div class="text-[11px] text-gray-500">LC 116/2003: <?= Security::esc((string)($it['codigo_servico_lc116'] ?? '14.01')) ?> · Tributos Nova Lima/MG: <?= number_format($aliqTot, 2, ',', '.') ?>%</div>
                                            </td>
                                            <td class="px-3 py-2 text-center"><?= (int)$it['quantidade'] ?></td>
                                            <td class="px-3 py-2 text-right"><?= UI::money($it['valor_unitario']) ?></td>
                                            <td class="px-3 py-2 text-right font-semibold"><?= UI::money($it['subtotal']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (!empty($partItems)): ?>
                        <div>
                            <h2 class="text-xs font-bold uppercase text-purple-800 mb-2">Peças / Hardware Utilizados</h2>
                            <table class="w-full text-sm border rounded-lg overflow-hidden">
                                <thead class="bg-purple-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Descrição da Peça / Hardware</th>
                                        <th class="px-3 py-2 text-center">Qtd</th>
                                        <th class="px-3 py-2 text-right">Unitário</th>
                                        <th class="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <?php foreach ($partItems as $it): ?>
                                    <tr>
                                        <td class="px-3 py-2 font-medium"><?= Security::esc($it['descricao']) ?></td>
                                        <td class="px-3 py-2 text-center"><?= (int)$it['quantidade'] ?></td>
                                        <td class="px-3 py-2 text-right"><?= UI::money($it['valor_unitario']) ?></td>
                                        <td class="px-3 py-2 text-right font-semibold"><?= UI::money($it['subtotal']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-sm">
                            <div class="p-3 rounded-lg bg-blue-50 border border-blue-100">
                                <span class="block text-[11px] text-blue-700 font-semibold uppercase">Total Mão de Obra</span>
                                <strong class="text-base text-blue-900"><?= UI::money($os['valor_mao_obra']) ?></strong>
                            </div>
                            <div class="p-3 rounded-lg bg-purple-50 border border-purple-100">
                                <span class="block text-[11px] text-purple-700 font-semibold uppercase">Total Peças</span>
                                <strong class="text-base text-purple-900"><?= UI::money($os['valor_pecas']) ?></strong>
                            </div>
                            <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                                <span class="block text-[11px] text-emerald-700 font-semibold uppercase">Valor Total</span>
                                <strong class="text-lg text-emerald-900"><?= UI::money($os['valor_total']) ?></strong>
                            </div>
                        </div>

                        <?php if (($resFin['total_mao_obra'] ?? 0) > 0): ?>
                        <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
                            <p class="font-bold uppercase">Incidência de Impostos sobre Serviços — <?= Security::esc($resFin['municipio'] ?? 'Nova Lima - MG') ?> (Lei nº 12.741/2012)</p>
                            <p>
                                ISSQN Municipal (Nova Lima - MG — <?= number_format((float)($resFin['aliquota_iss_efetiva'] ?? 2.00), 2, ',', '.') ?>%):
                                <strong><?= UI::money($resFin['iss_mao_obra'] ?? 0) ?></strong> ·
                                Tributos Federais (<?= number_format((float)($resFin['aliquota_federal_efetiva'] ?? 4.00), 2, ',', '.') ?>%):
                                <strong><?= UI::money($resFin['federal_mao_obra'] ?? 0) ?></strong> ·
                                Total de Tributos sobre a Mão de Obra (<?= number_format((float)($resFin['aliquota_servico_efetiva'] ?? 6.00), 2, ',', '.') ?>%):
                                <strong><?= UI::money($resFin['imposto_mao_obra'] ?? 0) ?></strong>.
                            </p>
                            <p class="text-[11px] text-amber-800">Valores tributários já incluídos no preço total acima.</p>
                        </div>
                        <?php endif; ?>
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
