<?php
use app\Helpers\Security;

$publicConfig = $publicConfig ?? [];
$isPaid = ($cobranca['status'] ?? '') === 'pago';
$isCancelled = in_array($cobranca['status'] ?? '', ['cancelado', 'estornado'], true);
$qrImg = !empty($cobranca['qr_code_base64'])
    ? (str_starts_with((string)$cobranca['qr_code_base64'], 'data:') ? $cobranca['qr_code_base64'] : 'data:image/png;base64,' . $cobranca['qr_code_base64'])
    : '';
$hasActivePix = !$isPaid && !$isCancelled && !empty($cobranca['qr_code']);
$cpfDigits = preg_replace('/\D+/', '', (string)($cobranca['cliente_documento'] ?? ''));
$docType = strlen($cpfDigits) > 11 ? 'CNPJ' : 'CPF';
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Checkout Transparente — Mercado Pago</h2>
            <p class="text-sm text-gray-500">Ref. <span class="font-mono"><?= Security::esc($cobranca['external_reference']) ?></span>
                <?php if (!empty($cobranca['mp_payment_id'])): ?>
                    · Pagamento MP <span class="font-mono font-semibold">#<?= Security::esc($cobranca['mp_payment_id']) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= BASE_URL ?>/m/pagamentos" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i> Voltar para Pagamentos
        </a>
    </div>

    <!-- Cabeçalho Resumo -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 bg-corpBlue-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <?php if (!empty($isCliente)): ?>
                    <p class="text-xs uppercase text-blue-200"><?= Security::esc($detalheCompleto['origem_label'] ?? 'Pagamento DevSolutio') ?></p>
                    <h3 class="text-lg font-bold"><?= Security::esc($detalheCompleto['titulo'] ?? ('Pagamento #' . (int)$cobranca['id'])) ?></h3>
                    <p class="text-xs text-blue-200 mt-1">
                        Vencimento: <?= date('d/m/Y', strtotime((string)$cobranca['vencimento'])) ?>
                    </p>
                    <button type="button" onclick="document.getElementById('modal-checkout-detalhes').classList.remove('hidden')"
                            class="mt-3 inline-flex items-center px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold border border-white/20">
                        <i class="fas fa-info-circle mr-1.5"></i> Maiores detalhes
                    </button>
                <?php else: ?>
                    <p class="text-xs uppercase text-blue-200">Descrição do Serviço</p>
                    <h3 class="text-lg font-bold"><?= Security::esc($cobranca['descricao']) ?></h3>
                    <p class="text-xs text-blue-200 mt-1">
                        Cliente: <?= Security::esc($cobranca['cliente_nome']) ?>
                        · Vencimento: <?= date('d/m/Y', strtotime((string)$cobranca['vencimento'])) ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="text-left sm:text-right shrink-0">
                <p class="text-xs uppercase text-blue-200">Total a Pagar</p>
                <p class="text-3xl font-extrabold">R$ <?= number_format((float)$cobranca['valor'], 2, ',', '.') ?></p>
                <?php
                $cj = $calculoJuros ?? [];
                if (!$isPaid && !$isCancelled && !empty($cj['dias_atraso'])):
                    if (!empty($cobranca['juros_isentos'])): ?>
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-100 border border-emerald-300/30">
                            <i class="fas fa-handshake mr-1"></i> Negociação — Juros retirados
                        </span>
                    <?php elseif ((float)($cj['total_encargos'] ?? 0) > 0): ?>
                        <div class="text-[11px] text-amber-200 mt-1 space-y-0.5">
                            <div>Original: R$ <?= number_format((float)$cj['valor_original'], 2, ',', '.') ?></div>
                            <div>+ Multa (<?= number_format((float)$cj['multa_percentual'], 2, ',', '.') ?>%): R$ <?= number_format((float)$cj['valor_multa'], 2, ',', '.') ?></div>
                            <div>+ Juros (<?= (int)$cj['dias_atraso'] ?>d): R$ <?= number_format((float)$cj['valor_juros'], 2, ',', '.') ?></div>
                        </div>
                    <?php endif;
                endif; ?>
            </div>
        </div>

        <div class="p-6">
            <!-- Estado PAGO -->
            <div id="mp-paid-box" class="<?= $isPaid ? '' : 'hidden' ?> text-center py-8 space-y-3">
                <div class="w-16 h-16 rounded-full bg-green-100 text-green-600 flex items-center justify-center mx-auto text-3xl">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h4 class="text-xl font-bold text-green-800">Pagamento Aprovado!</h4>
                <p class="text-sm text-gray-600">
                    Baixa confirmada
                    <?php if (!empty($cobranca['pago_em'])): ?>
                        em <?= date('d/m/Y H:i', strtotime((string)$cobranca['pago_em'])) ?>
                    <?php endif; ?>
                    <?php if (!empty($cobranca['baixa_plataforma'])): ?>
                        via <strong><?= Security::esc($cobranca['baixa_plataforma']) ?></strong>
                    <?php elseif (!empty($cobranca['payment_method_id'])): ?>
                        via <strong class="uppercase"><?= Security::esc($cobranca['payment_method_id']) ?></strong>
                    <?php endif; ?>.
                </p>
                <?php if (!empty($cobranca['mp_payment_id'])): ?>
                    <p class="text-xs font-mono text-green-700">ID Mercado Pago: #<?= Security::esc($cobranca['mp_payment_id']) ?></p>
                <?php endif; ?>
            </div>

            <?php if ($isCancelled): ?>
                <div class="text-center py-8 space-y-2">
                    <div class="w-14 h-14 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center mx-auto text-2xl">
                        <i class="fas fa-ban"></i>
                    </div>
                    <h4 class="text-lg font-bold text-gray-700">Cobrança <?= Security::esc(ucfirst((string)$cobranca['status'])) ?></h4>
                    <p class="text-sm text-gray-500">Esta cobrança não está mais disponível para pagamento.</p>
                </div>
            <?php elseif (!$isPaid): ?>

                <!-- Alerta de feedback dinâmico (erros / análise / rejeição) -->
                <div id="mp-feedback" class="hidden mb-5 p-4 rounded-xl border text-sm"></div>

                <!-- Painel Pix (QR Code + Copia e Cola + Contador de Expiração) -->
                <div id="mp-pix-panel" class="<?= $hasActivePix ? '' : 'hidden' ?> mb-6 p-5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                    <div class="flex flex-col md:flex-row gap-6 items-center">
                        <div class="w-56 h-56 bg-white rounded-xl border border-emerald-200 flex flex-col items-center justify-center p-3 shrink-0 shadow-sm text-center">
                            <img id="pix-qr-img" src="<?= Security::esc($qrImg) ?>" alt="QR Code Pix Mercado Pago" class="w-full h-full object-contain <?= $qrImg === '' ? 'hidden' : '' ?>">
                            <div id="pix-qr-placeholder" class="<?= $qrImg !== '' ? 'hidden' : '' ?> flex flex-col items-center justify-center gap-2 text-emerald-700">
                                <i class="fas fa-qrcode text-5xl opacity-70"></i>
                                <span class="text-xs font-semibold text-emerald-900">Pix Copia e Cola Gerado</span>
                                <span class="text-[11px] text-emerald-700 leading-tight">Use o código ao lado ou abra a página oficial do Pix.</span>
                            </div>
                        </div>
                        <div class="flex-1 w-full space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="font-bold text-emerald-900 text-base"><i class="fas fa-qrcode mr-1"></i> Pix Gerado — Aguardando Pagamento</h4>
                                <span id="pix-countdown" class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800"
                                      data-expires-at="<?= Security::esc($cobranca['expires_at'] ?? '') ?>">
                                    <i class="fas fa-clock mr-1"></i> Calculando expiração...
                                </span>
                            </div>
                            <p class="text-xs text-emerald-800">Escaneie o QR Code no aplicativo do seu banco ou copie o código Pix Copia e Cola abaixo. A confirmação acontece automaticamente via Webhook.</p>
                            <textarea id="pix-copia-cola" rows="3" readonly class="w-full p-3 font-mono text-xs bg-white border border-emerald-300 rounded-lg"><?= Security::esc($cobranca['qr_code'] ?? '') ?></textarea>
                            <div class="flex flex-wrap gap-2 items-center">
                                <button type="button" id="btn-copy-pix" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                                    <i class="fas fa-copy mr-1"></i> Copiar Pix Copia e Cola
                                </button>
                                <a id="pix-ticket-link" href="<?= Security::esc($cobranca['ticket_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"
                                   class="<?= !empty($cobranca['ticket_url']) ? '' : 'hidden' ?> px-4 py-2 rounded-lg bg-white border border-emerald-400 hover:bg-emerald-100 text-emerald-800 text-xs font-bold">
                                    <i class="fas fa-external-link-alt mr-1"></i> Abrir Página Oficial do Pix
                                </a>
                                <span class="text-xs text-emerald-700" id="pix-poll-hint">
                                    <i class="fas fa-spinner fa-spin mr-1"></i> Verificando confirmação automaticamente...
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Painel Comprovante / Transferência externa -->
                <div id="mp-ticket-panel" class="<?= !empty($cobranca['ticket_url']) && empty($cobranca['qr_code']) ? '' : 'hidden' ?> mb-6 p-5 rounded-xl bg-blue-50 border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="font-bold text-blue-900 text-sm"><i class="fas fa-file-invoice mr-1"></i> Documento de Pagamento Gerado</h4>
                        <p class="text-xs text-blue-700 mt-1">Abra o comprovante de pagamento oficial do Mercado Pago no botão ao lado.</p>
                    </div>
                    <a id="mp-ticket-link" href="<?= Security::esc($cobranca['ticket_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"
                       class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow whitespace-nowrap">
                        <i class="fas fa-external-link-alt mr-1"></i> Abrir Comprovante
                    </a>
                </div>

                <?php if (empty($publicConfig['configured'])): ?>
                    <div class="p-5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm space-y-2">
                        <p class="font-bold"><i class="fas fa-exclamation-triangle mr-1"></i> Checkout Mercado Pago indisponível no momento</p>
                        <p class="text-xs">As credenciais oficiais do Mercado Pago (Public Key e Access Token) ainda não foram configuradas pelo Superadministrador.</p>
                        <?php if (!empty($isSuperAdmin)): ?>
                            <a href="<?= BASE_URL ?>/m/pagamentos/configuracoes" class="inline-block mt-1 text-xs font-bold underline text-purple-800">Ir para Configurações Mercado Pago (Superadmin) &rarr;</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Ação rápida Pix 1-clique (quando Pix está ativo) -->
                    <?php if (!empty($publicConfig['enable_pix'])): ?>
                    <div class="mb-5 p-4 rounded-xl border border-emerald-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-gray-800 text-sm"><i class="fas fa-bolt text-emerald-600 mr-1"></i> Pagamento Instantâneo via Pix</div>
                            <p class="text-xs text-gray-500">Gere o QR Code Pix imediatamente com expiração de <?= (int)($publicConfig['pix_expiration_minutes'] ?? 30) ?> minutos e aprovação em segundos.</p>
                        </div>
                        <button type="button" id="btn-generate-pix-fast" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow whitespace-nowrap">
                            <i class="fas fa-qrcode mr-1"></i> Gerar QR Code Pix Agora
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- Container oficial do Payment Brick (SDK JS v2 Mercado Pago) -->
                    <div class="border border-gray-200 rounded-xl p-4 bg-gray-50/40">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase text-gray-600"><i class="fas fa-lock text-green-600 mr-1"></i> Ambiente Seguro — Mercado Pago Checkout Transparente</span>
                            <span class="text-[11px] px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold">
                                <?= ($publicConfig['ambiente'] ?? 'sandbox') === 'production' ? 'Produção' : 'Sandbox' ?>
                            </span>
                        </div>
                        <div id="paymentBrick_container"></div>
                    </div>
                <?php endif; ?>

                <!-- Controles administrativos -->
                <?php if (!empty($isStaff)): ?>
                <div class="mt-6 pt-5 border-t border-gray-100 flex flex-wrap justify-end gap-2">
                    <?php if (!empty($isAdmin) && !empty($calculoJuros['dias_atraso'])): ?>
                        <?php if (empty($cobranca['juros_isentos'])): ?>
                            <button type="button" onclick="document.getElementById('modal-isentar-juros-ck').classList.remove('hidden')"
                                    class="px-4 py-2 rounded-lg bg-amber-100 text-amber-900 hover:bg-amber-200 text-xs font-bold">
                                <i class="fas fa-handshake mr-1"></i> Retirar Juros (Negociação — Admin)
                            </button>
                        <?php else: ?>
                            <form action="<?= BASE_URL ?>/m/pagamentos/alternarJuros/<?= (int)$cobranca['id'] ?>" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                                <input type="hidden" name="acao" value="restaurar">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-800 hover:bg-gray-200 text-xs font-semibold">
                                    <i class="fas fa-undo mr-1"></i> Restaurar Juros Automáticos
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($cobranca['mp_payment_id'])): ?>
                    <form action="<?= BASE_URL ?>/m/pagamentos/sincronizar/<?= (int)$cobranca['id'] ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold">
                            <i class="fas fa-sync mr-1"></i> Consultar Status na API Mercado Pago
                        </button>
                    </form>
                    <?php endif; ?>
                    <button type="button" onclick="document.getElementById('modal-baixa-checkout').classList.remove('hidden')"
                            class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 text-xs font-semibold shadow-sm">
                        <i class="fas fa-check-double mr-1"></i> Dar Baixa (Outra Plataforma / Manual)
                    </button>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($isAdmin) && !$isPaid && !$isCancelled): ?>
<!-- Modal Retirar Juros (Exclusivo Administrador) -->
<div id="modal-isentar-juros-ck" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="bg-amber-600 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="text-base font-bold"><i class="fas fa-handshake mr-2"></i> Retirar Juros — Negociação (Admin)</h3>
            <button type="button" onclick="document.getElementById('modal-isentar-juros-ck').classList.add('hidden')" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/m/pagamentos/alternarJuros/<?= (int)$cobranca['id'] ?>" method="POST" class="p-5 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
            <input type="hidden" name="acao" value="retirar">
            <p class="text-xs text-gray-600">
                Ao retirar os juros e a multa moratória, esta cobrança voltará ao valor principal original
                (<strong>R$ <?= number_format((float)($calculoJuros['valor_original'] ?? $cobranca['valor']), 2, ',', '.') ?></strong>) para pagamento pelo cliente.
            </p>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Motivo da Negociação *</label>
                <input type="text" name="motivo" required placeholder="Ex: Acordo comercial para quitação à vista"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t">
                <button type="button" onclick="document.getElementById('modal-isentar-juros-ck').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 text-xs font-semibold">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow">Confirmar Retirada de Juros</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Maiores Detalhes (para cliente visualizar por completo o que está sendo pago) -->
<?php if (!empty($detalheCompleto)): ?>
<div id="modal-checkout-detalhes" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[88vh] flex flex-col overflow-hidden">
        <div class="bg-corpBlue-900 text-white px-5 py-4 flex items-center justify-between shrink-0">
            <div>
                <p class="text-[11px] uppercase text-blue-200"><?= Security::esc($detalheCompleto['origem_label'] ?? 'Detalhamento') ?></p>
                <h3 class="text-base font-bold"><?= Security::esc($detalheCompleto['titulo'] ?? ('Pagamento #' . (int)$cobranca['id'])) ?></h3>
            </div>
            <button type="button" onclick="document.getElementById('modal-checkout-detalhes').classList.add('hidden')" class="text-white/80 hover:text-white text-2xl leading-none">&times;</button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4 text-sm text-gray-700">
            <?php if (!empty($detalheCompleto['campos_extras'])): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <?php foreach ($detalheCompleto['campos_extras'] as $ek => $ev): if ($ev): ?>
                        <div class="p-2.5 rounded-lg bg-blue-50/60 border border-blue-100">
                            <span class="text-gray-500"><?= Security::esc($ek) ?>:</span>
                            <strong class="text-gray-800"><?= Security::esc((string)$ev) ?></strong>
                        </div>
                    <?php endif; endforeach; ?>
                </div>
            <?php endif; ?>

            <div>
                <h4 class="text-xs font-bold uppercase text-gray-500 mb-1.5">Descrição Completa da Execução / Serviço</h4>
                <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 whitespace-pre-wrap break-words leading-relaxed">
                    <?= Security::esc($detalheCompleto['descricao'] ?? $cobranca['descricao']) ?>
                </div>
            </div>

            <?php if (!empty($detalheCompleto['itens'])): ?>
                <div>
                    <h4 class="text-xs font-bold uppercase text-gray-500 mb-1.5">Itens Discriminados</h4>
                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left">Item</th>
                                    <th class="px-3 py-2 text-center">Qtd</th>
                                    <th class="px-3 py-2 text-right">Unit.</th>
                                    <th class="px-3 py-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($detalheCompleto['itens'] as $it): ?>
                                <tr>
                                    <td class="px-3 py-2 font-medium text-gray-800"><?= Security::esc($it['descricao'] ?? '-') ?></td>
                                    <td class="px-3 py-2 text-center"><?= Security::esc((string)($it['quantidade'] ?? 1)) ?></td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap">R$ <?= number_format((float)($it['valor_unitario'] ?? 0), 2, ',', '.') ?></td>
                                    <td class="px-3 py-2 text-right font-bold whitespace-nowrap">R$ <?= number_format((float)($it['subtotal'] ?? 0), 2, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="flex flex-wrap gap-2">
                <?php if (!empty($detalheCompleto['print_url'])): ?>
                    <a href="<?= BASE_URL . Security::esc($detalheCompleto['print_url']) ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-corpBlue-600 hover:bg-corpBlue-700 text-white text-xs font-semibold">
                        <i class="fas fa-print mr-1"></i> Imprimir (A4)
                    </a>
                <?php endif; ?>
                <?php if (!empty($detalheCompleto['pdf_url'])): ?>
                    <a href="<?= BASE_URL . Security::esc($detalheCompleto['pdf_url']) ?>" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                        <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
                    </a>
                <?php endif; ?>
            </div>
            <button type="button" onclick="document.getElementById('modal-checkout-detalhes').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs font-bold">
                Fechar
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Baixa Manual Administrativa (Outra Plataforma) -->
<?php if (!empty($isStaff) && !$isPaid && !$isCancelled): ?>
<div id="modal-baixa-checkout" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="bg-emerald-700 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="text-base font-bold"><i class="fas fa-check-double mr-2"></i> Dar Baixa em Pagamento</h3>
            <button type="button" onclick="document.getElementById('modal-baixa-checkout').classList.add('hidden')" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/m/pagamentos/baixarManual/<?= (int)$cobranca['id'] ?>" method="POST" class="p-5 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= Security::esc($csrf_token ?? '') ?>">
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Plataforma / Forma de Recebimento *</label>
                <select name="plataforma" required onchange="document.getElementById('wrap-ck-outro').classList.toggle('hidden', this.value !== 'Outra Plataforma')"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <?php foreach (($plataformasBaixa ?? []) as $val => $lbl): ?>
                        <option value="<?= Security::esc($val) ?>"><?= Security::esc($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="wrap-ck-outro" class="hidden">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Informe qual plataforma / banco</label>
                <input type="text" name="plataforma_outro" placeholder="Ex: Nubank, PagSeguro, Asaas..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Data do Recebimento *</label>
                <input type="date" name="data_pagamento" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Observação / Comprovante (Opcional)</label>
                <textarea name="observacao" rows="2" placeholder="Referência do recebimento externo..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t">
                <button type="button" onclick="document.getElementById('modal-baixa-checkout').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 text-xs font-semibold">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">Confirmar Baixa</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (!$isPaid && !$isCancelled && !empty($publicConfig['configured'])): ?>
<script src="https://sdk.mercadopago.com/js/v2"></script>
<script>
(function() {
    const CONFIG = {
        cobrancaId: <?= (int)$cobranca['id'] ?>,
        amount: <?= json_encode((float)$cobranca['valor']) ?>,
        publicKey: <?= json_encode((string)$publicConfig['public_key']) ?>,
        enablePix: <?= !empty($publicConfig['enable_pix']) ? 'true' : 'false' ?>,
        enableCreditCard: <?= !empty($publicConfig['enable_credit_card']) ? 'true' : 'false' ?>,
        enableBankTransfer: <?= !empty($publicConfig['enable_bank_transfer']) ? 'true' : 'false' ?>,
        preferenceId: <?= json_encode($preferenceId) ?>,
        csrfToken: <?= json_encode((string)($csrf_token ?? '')) ?>,
        processUrl: <?= json_encode(BASE_URL . '/m/pagamentos/processar/' . (int)$cobranca['id']) ?>,
        statusUrl: <?= json_encode(BASE_URL . '/m/pagamentos/status/' . (int)$cobranca['id']) ?>,
        payerEmail: <?= json_encode((string)($cobranca['cliente_email'] ?? '')) ?>,
        payerDocType: <?= json_encode($docType) ?>,
        payerDocNumber: <?= json_encode($cpfDigits) ?>,
        hasActivePix: <?= $hasActivePix ? 'true' : 'false' ?>
    };

    const feedbackEl = document.getElementById('mp-feedback');
    const pixPanel = document.getElementById('mp-pix-panel');
    const pixImg = document.getElementById('pix-qr-img');
    const pixPlaceholder = document.getElementById('pix-qr-placeholder');
    const pixTextarea = document.getElementById('pix-copia-cola');
    const pixTicketLink = document.getElementById('pix-ticket-link');
    const countdownEl = document.getElementById('pix-countdown');
    const ticketPanel = document.getElementById('mp-ticket-panel');
    const ticketLink = document.getElementById('mp-ticket-link');
    const paidBox = document.getElementById('mp-paid-box');

    let pollTimer = null;
    let countdownTimer = null;

    function showFeedback(type, message) {
        if (!feedbackEl) return;
        const styles = {
            success: 'bg-green-50 border-green-200 text-green-800',
            warning: 'bg-amber-50 border-amber-200 text-amber-800',
            error: 'bg-red-50 border-red-200 text-red-800',
            info: 'bg-blue-50 border-blue-200 text-blue-800'
        };
        feedbackEl.className = 'mb-5 p-4 rounded-xl border text-sm font-medium ' + (styles[type] || styles.info);
        feedbackEl.textContent = message;
        feedbackEl.classList.remove('hidden');
    }

    function startCountdown(expiresAtStr) {
        if (!countdownEl || !expiresAtStr) return;
        if (countdownTimer) clearInterval(countdownTimer);

        const targetMs = new Date(expiresAtStr.replace(' ', 'T')).getTime();
        if (isNaN(targetMs)) {
            countdownEl.textContent = 'Expira em breve';
            return;
        }

        function tick() {
            const diff = Math.floor((targetMs - Date.now()) / 1000);
            if (diff <= 0) {
                countdownEl.className = 'px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800';
                countdownEl.textContent = 'QR Code Expirado — gere um novo Pix';
                clearInterval(countdownTimer);
                return;
            }
            const h = Math.floor(diff / 3600);
            const m = Math.floor((diff % 3600) / 60);
            const s = diff % 60;
            const fmt = (h > 0 ? String(h).padStart(2, '0') + ':' : '')
                + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            countdownEl.textContent = 'Expira em ' + fmt;
        }

        tick();
        countdownTimer = setInterval(tick, 1000);
    }

    function startStatusPolling() {
        if (pollTimer) return;
        pollTimer = setInterval(async function() {
            try {
                const resp = await fetch(CONFIG.statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await resp.json();
                if (json.success && json.status === 'pago') {
                    clearInterval(pollTimer);
                    if (countdownTimer) clearInterval(countdownTimer);
                    window.location.reload();
                }
            } catch (e) {
                // ignora falha momentânea de rede
            }
        }, 5000);
    }

    function handlePaymentResult(data) {
        const mpStatus = String(data.mp_status || '').toLowerCase();
        if (data.already_paid || data.status === 'pago' || mpStatus === 'approved' || mpStatus === 'processed' || mpStatus === 'paid') {
            showFeedback('success', 'Pagamento aprovado com sucesso! Atualizando comprovante...');
            if (paidBox) paidBox.classList.remove('hidden');
            setTimeout(function() { window.location.reload(); }, 1200);
            return;
        }

        if (data.qr_code) {
            pixPanel.classList.remove('hidden');
            pixTextarea.value = data.qr_code;
            if (data.qr_code_base64) {
                pixImg.src = data.qr_code_base64.startsWith('data:')
                    ? data.qr_code_base64
                    : 'data:image/png;base64,' + data.qr_code_base64;
                pixImg.classList.remove('hidden');
                if (pixPlaceholder) pixPlaceholder.classList.add('hidden');
            } else {
                pixImg.classList.add('hidden');
                if (pixPlaceholder) pixPlaceholder.classList.remove('hidden');
            }
            if (pixTicketLink) {
                if (data.ticket_url) {
                    pixTicketLink.href = data.ticket_url;
                    pixTicketLink.classList.remove('hidden');
                } else {
                    pixTicketLink.classList.add('hidden');
                }
            }
            if (data.expires_at) {
                startCountdown(data.expires_at);
            }
            showFeedback('info', 'QR Code Pix gerado! Realize o pagamento no seu banco para confirmação automática.');
            startStatusPolling();
            pixPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (data.ticket_url) {
            ticketPanel.classList.remove('hidden');
            ticketLink.href = data.ticket_url;
            showFeedback('info', 'Documento gerado com sucesso! Acesse o comprovante para concluir o pagamento.');
            startStatusPolling();
            return;
        }

        if (data.status === 'em_analise' || mpStatus === 'in_process' || mpStatus === 'processing') {
            showFeedback('warning', 'Pagamento enviado e em análise pelo Mercado Pago (' + (data.mp_status_detail || 'pending_review') + '). Você será notificado automaticamente assim que aprovado.');
            startStatusPolling();
            return;
        }

        if (data.status === 'rejeitado' || mpStatus === 'rejected' || mpStatus === 'failed') {
            showFeedback('error', 'Pagamento recusado (' + (data.mp_status_detail || 'rejected') + '). Verifique os dados do cartão ou tente outro meio de pagamento.');
            return;
        }

        showFeedback('info', 'Status atual do pagamento: ' + (data.mp_status || data.status) + '.');
    }

    async function sendPaymentToBackend(payload) {
        const resp = await fetch(CONFIG.processUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CONFIG.csrfToken
            },
            body: JSON.stringify(payload)
        });
        const json = await resp.json();
        if (!resp.ok || !json.success) {
            throw new Error(json.message || 'Não foi possível processar o pagamento.');
        }
        return json.data;
    }

    // Copiar Pix Copia e Cola
    const copyPixBtn = document.getElementById('btn-copy-pix');
    if (copyPixBtn && pixTextarea) {
        copyPixBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(pixTextarea.value).then(function() {
                copyPixBtn.innerHTML = '<i class="fas fa-check mr-1"></i> Código Copiado!';
                setTimeout(function() {
                    copyPixBtn.innerHTML = '<i class="fas fa-copy mr-1"></i> Copiar Pix Copia e Cola';
                }, 2000);
            });
        });
    }

    // Atalho Pix 1-clique
    const fastPixBtn = document.getElementById('btn-generate-pix-fast');
    if (fastPixBtn) {
        fastPixBtn.addEventListener('click', async function() {
            fastPixBtn.disabled = true;
            fastPixBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Gerando Pix...';
            try {
                const data = await sendPaymentToBackend({
                    selected_payment_method: 'pix',
                    form_data: {
                        payment_method_id: 'pix',
                        payer: {
                            email: CONFIG.payerEmail,
                            identification: CONFIG.payerDocNumber ? {
                                type: CONFIG.payerDocType,
                                number: CONFIG.payerDocNumber
                            } : undefined
                        }
                    }
                });
                handlePaymentResult(data);
            } catch (err) {
                showFeedback('error', err.message || 'Erro ao gerar Pix.');
            } finally {
                fastPixBtn.disabled = false;
                fastPixBtn.innerHTML = '<i class="fas fa-qrcode mr-1"></i> Gerar QR Code Pix Agora';
            }
        });
    }

    // Se já houver Pix pendente carregado do banco, ativa countdown e polling
    if (CONFIG.hasActivePix) {
        if (countdownEl && countdownEl.dataset.expiresAt) {
            startCountdown(countdownEl.dataset.expiresAt);
        }
        startStatusPolling();
    }

    // Inicializa SDK JS v2 oficial + Payment Brick (sem boleto — apenas Pix, Cartão e Transferência MP)
    if (typeof MercadoPago === 'function' && CONFIG.publicKey) {
        const mp = new MercadoPago(CONFIG.publicKey, { locale: 'pt-BR' });
        const bricksBuilder = mp.bricks();

        const paymentMethods = {};
        if (CONFIG.enableCreditCard) {
            paymentMethods.creditCard = 'all';
        }
        if (CONFIG.enablePix) {
            paymentMethods.bankTransfer = 'all';
        }
        if (CONFIG.enableBankTransfer && CONFIG.preferenceId) {
            paymentMethods.mercadoPago = 'all';
        }

        const initialization = {
            amount: CONFIG.amount,
            payer: {
                email: CONFIG.payerEmail || undefined
            }
        };
        if (CONFIG.enableBankTransfer && CONFIG.preferenceId) {
            initialization.preferenceId = CONFIG.preferenceId;
        }

        bricksBuilder.create('payment', 'paymentBrick_container', {
            initialization: initialization,
            customization: {
                visual: {
                    style: { theme: 'default' }
                },
                paymentMethods: paymentMethods
            },
            callbacks: {
                onReady: function() {
                    // Payment Brick pronto para tokenização PCI no browser
                },
                onSubmit: function(param, additionalData) {
                    return new Promise(function(resolve, reject) {
                        sendPaymentToBackend({
                            selected_payment_method: param.selectedPaymentMethod,
                            form_data: param.formData,
                            additional_data: additionalData || null
                        }).then(function(data) {
                            handlePaymentResult(data);
                            resolve();
                        }).catch(function(err) {
                            showFeedback('error', err.message || 'Falha ao processar pagamento.');
                            reject(err);
                        });
                    });
                },
                onError: function(error) {
                    console.error('[MercadoPago Brick]', error);
                    showFeedback('error', 'Erro ao carregar ou validar o formulário seguro do Mercado Pago.');
                }
            }
        }).then(function(controller) {
            window.paymentBrickController = controller;
        });
    }
})();
</script>
<?php endif; ?>
