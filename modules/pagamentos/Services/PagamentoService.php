<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Services;

use Config\Database;
use Modules\Pagamentos\Repositories\MercadoPagoConfigRepository;
use Modules\Pagamentos\Repositories\PagamentoRepository;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Orquestrador transacional de cobranças, Checkout Transparente e Webhooks do Mercado Pago.
 */
final class PagamentoService
{
    private PagamentoRepository $repo;
    private MercadoPagoConfigRepository $configRepo;
    private MercadoPagoService $mp;

    public function __construct(
        ?PagamentoRepository $repo = null,
        ?MercadoPagoConfigRepository $configRepo = null,
        ?MercadoPagoService $mp = null
    ) {
        $this->repo = $repo ?? new PagamentoRepository();
        $this->configRepo = $configRepo ?? new MercadoPagoConfigRepository();
        $this->mp = $mp ?? new MercadoPagoService($this->configRepo);
    }

    /**
     * Mapeia o status oficial da API do Mercado Pago (Payments API v1 e Orders API v1) para o status interno.
     */
    public static function mapMercadoPagoStatus(?string $mpStatus): string
    {
        return match (strtolower(trim((string)$mpStatus))) {
            'approved', 'processed', 'paid'            => 'pago',
            'in_process', 'authorized', 'processing'   => 'em_analise',
            'rejected', 'failed'                       => 'rejeitado',
            'cancelled', 'canceled', 'expired'         => 'cancelado',
            'refunded', 'charged_back', 'partially_refunded' => 'estornado',
            default                                    => 'pendente',
        };
    }

    /**
     * Cria uma nova cobrança local (pronta para Checkout Transparente Mercado Pago) e lança no financeiro_contabil.
     */
    public function criarCobranca(array $input): array
    {
        $pdo = Database::connection();
        $clienteId = (int)($input['cliente_id'] ?? 0);
        $valor = round((float)str_replace(',', '.', (string)($input['valor'] ?? 0)), 2);
        $descricao = trim((string)($input['descricao'] ?? 'Cobrança de Serviço'));
        $vencimento = !empty($input['vencimento']) ? (string)$input['vencimento'] : date('Y-m-d', strtotime('+5 days'));
        $origemTipo = in_array($input['origem_tipo'] ?? 'avulso', ['marketing_mensalidade', 'os', 'contrato', 'avulso', 'venda', 'orcamento'], true)
            ? (string)$input['origem_tipo']
            : 'avulso';
        $origemId = !empty($input['origem_id']) ? (int)$input['origem_id'] : null;
        $competencia = !empty($input['competencia']) ? (string)$input['competencia'] : date('Y-m');

        if ($clienteId <= 0 || $valor <= 0) {
            throw new RuntimeException('Cliente e valor maiores que zero são obrigatórios.');
        }

        $stmt = $pdo->prepare("SELECT id, nome, cpf_cnpj, email FROM users WHERE id = :id AND perfil = 'cliente' LIMIT 1");
        $stmt->bindValue(':id', $clienteId, PDO::PARAM_INT);
        $stmt->execute();
        $cliente = $stmt->fetch();
        if (!$cliente) {
            throw new RuntimeException('Cliente não encontrado.');
        }

        $safeConfig = $this->configRepo->getSafeConfig();
        $externalRef = 'DEVSOLUTIO-' . strtoupper(bin2hex(random_bytes(8)));
        $idempotencyKey = CryptoService::generateUuidV4();

        $pdo->beginTransaction();
        try {
            $finStmt = $pdo->prepare("
                INSERT INTO financeiro_contabil (tipo, descricao, valor, data_vencimento, data_pagamento, status, cliente_fornecedor_id, ticket_id)
                VALUES ('receita', :descricao, :valor, :data_vencimento, NULL, 'pendente', :cliente_fornecedor_id, NULL)
            ");

            $finStmt->bindValue(':descricao', mb_substr('[Mercado Pago] ' . $descricao, 0, 255));
            $finStmt->bindValue(':valor', number_format($valor, 2, '.', ''));
            $finStmt->bindValue(':data_vencimento', $vencimento);
            $finStmt->bindValue(':cliente_fornecedor_id', $clienteId, PDO::PARAM_INT);
            $finStmt->execute();
            $financeiroId = (int)$pdo->lastInsertId();

            $cobrancaId = $this->repo->create([
                'external_reference'     => $externalRef,
                'idempotency_key'        => $idempotencyKey,
                'cliente_id'             => $clienteId,
                'origem_tipo'            => $origemTipo,
                'origem_id'              => $origemId,
                'competencia'            => $competencia,
                'descricao'              => $descricao,
                'valor'                  => number_format($valor, 2, '.', ''),
                'vencimento'             => $vencimento,
                'gateway'                => 'mercadopago',
                'ambiente'               => $safeConfig['ambiente'],
                'status'                 => 'pendente',
                'financeiro_contabil_id' => $financeiroId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'id'                 => $cobrancaId,
            'external_reference' => $externalRef,
        ];
    }

    /**
     * Gera cobranças mensais para todos os projetos ativos de Marketing Digital.
     */
    public function gerarMensalidadesMarketing(?string $competencia = null): array
    {
        $competencia = $competencia ?: date('Y-m');
        $projetos = $this->repo->listProjetosMarketingMensaisAtivos();
        $criadas = 0;
        $ignoradas = 0;
        $erros = [];

        foreach ($projetos as $p) {
            $pid = (int)$p['id'];
            if ($this->repo->existeCobrancaMensalMarketing($pid, $competencia)) {
                $ignoradas++;
                continue;
            }
            $dia = max(1, min(28, (int)($p['dia_vencimento'] ?? 10)));
            $vencimento = $competencia . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);
            $valorDevSolutio = (float)($p['valor_devsolutio'] ?? 0);
            $valorCobrar = $valorDevSolutio > 0 ? $valorDevSolutio : (float)$p['valor'];
            if ($valorCobrar <= 0) {
                $ignoradas++;
                continue;
            }

            try {
                $this->criarCobranca([
                    'cliente_id'  => (int)$p['cliente_id'],
                    'origem_tipo' => 'marketing_mensalidade',
                    'origem_id'   => $pid,
                    'competencia' => $competencia,
                    'descricao'   => 'Mensalidade Marketing Digital (DevSolutio): ' . $p['titulo'] . ' (' . $competencia . ')',
                    'valor'       => $valorCobrar,
                    'vencimento'  => $vencimento,
                ]);
                $criadas++;
            } catch (Throwable $e) {
                $erros[] = 'Projeto #' . $pid . ': ' . $e->getMessage();
            }
        }

        return ['criadas' => $criadas, 'ignoradas' => $ignoradas, 'erros' => $erros];
    }

    /**
     * Processa uma tentativa de pagamento do Checkout Transparente (Pix, Cartão tokenizado ou Transferência/Boleto).
     */
    public function processarCheckoutTransparente(int $cobrancaId, array $payload): array
    {
        $cobranca = $this->repo->findById($cobrancaId);
        if (!$cobranca) {
            throw new RuntimeException('Cobrança não encontrada.');
        }
        if ($cobranca['status'] === 'pago') {
            return [
                'already_paid' => true,
                'status'       => 'pago',
                'mp_status'    => 'approved',
                'message'      => 'Esta cobrança já está paga.',
            ];
        }
        if ($cobranca['status'] === 'cancelado') {
            throw new RuntimeException('Esta cobrança foi cancelada e não pode ser paga.');
        }

        // Recalcula automaticamente juros/multa legais por atraso (ou respeita isenção do Admin em negociação)
        $sync = $this->sincronizarEncargosCobranca($cobranca);
        $cobranca = $sync['cobranca'];

        $config = $this->configRepo->getSafeConfig();
        if (!$config['has_access_token'] || $config['public_key'] === '') {
            throw new RuntimeException('A integração do Mercado Pago ainda não foi configurada pelo Superadministrador.');
        }

        $selectedType = strtolower(trim((string)($payload['selected_payment_method'] ?? ($payload['payment_type'] ?? ''))));
        $formData = is_array($payload['form_data'] ?? null) ? $payload['form_data'] : $payload;
        $additionalData = is_array($payload['additional_data'] ?? null) ? $payload['additional_data'] : [];
        $paymentMethodId = strtolower(trim((string)($formData['payment_method_id'] ?? '')));
        $paymentTypeId = strtolower(trim((string)($additionalData['paymentTypeId'] ?? ($formData['payment_type_id'] ?? $selectedType))));

        // Determina o fluxo (Pix, Cartão ou Transferência/Boleto) e valida rigorosamente contra os toggles do Superadmin
        $isPix = $paymentMethodId === 'pix' || $selectedType === 'bank_transfer' || $selectedType === 'pix';
        $isCard = !$isPix && (!empty($formData['token']) || $selectedType === 'credit_card' || $selectedType === 'debit_card');
        $isTransferOther = !$isPix && !$isCard;

        if ($isPix && !$config['enable_pix']) {
            throw new RuntimeException('O pagamento via Pix está desabilitado nas configurações do sistema.');
        }
        if ($isCard && !$config['enable_credit_card']) {
            throw new RuntimeException('O pagamento via Cartão de Crédito está desabilitado nas configurações do sistema.');
        }
        if ($isTransferOther && !$config['enable_bank_transfer']) {
            throw new RuntimeException('Este meio de pagamento/transferência está desabilitado nas configurações do sistema.');
        }

        // Gera um UUID v4 único para esta tentativa de criação no Mercado Pago (X-Idempotency-Key)
        $idempotencyKey = CryptoService::generateUuidV4();

        $payerInput = is_array($formData['payer'] ?? null) ? $formData['payer'] : [];
        $payer = [
            'email'          => trim((string)($payerInput['email'] ?? $cobranca['cliente_email'] ?? '')),
            'name'           => (string)($cobranca['cliente_nome'] ?? 'Cliente'),
            'first_name'     => (string)($payerInput['first_name'] ?? ''),
            'last_name'      => (string)($payerInput['last_name'] ?? ''),
            'document'       => (string)($cobranca['cliente_documento'] ?? ''),
            'identification' => is_array($payerInput['identification'] ?? null) ? $payerInput['identification'] : [],
            'address'        => is_array($payerInput['address'] ?? null) ? $payerInput['address'] : [],
        ];

        $common = [
            'amount'             => (float)$cobranca['valor'],
            'description'        => (string)$cobranca['descricao'],
            'external_reference' => (string)$cobranca['external_reference'],
            'payer'              => $payer,
        ];

        if ($isPix) {
            $result = $this->mp->createPixPayment(
                $common + ['expiration_minutes' => $config['pix_expiration_minutes']],
                $idempotencyKey
            );
        } elseif ($isCard) {
            $result = $this->mp->createCardPayment(
                $common + [
                    'token'             => (string)($formData['token'] ?? ''),
                    'payment_method_id' => $paymentMethodId,
                    'payment_type_id'   => $paymentTypeId ?: 'credit_card',
                    'issuer_id'         => $formData['issuer_id'] ?? null,
                    'installments'      => (int)($formData['installments'] ?? 1),
                ],
                $idempotencyKey
            );
        } else {
            $result = $this->mp->createTicketOrTransferPayment(
                $common + ['payment_method_id' => $paymentMethodId ?: 'bolbradesco'],
                $idempotencyKey
            );
        }

        $result['idempotency_key'] = $idempotencyKey;
        $updated = $this->aplicarResultadoPagamento($cobrancaId, $result);

        return [
            'already_paid'     => false,
            'id'               => $cobrancaId,
            'mp_payment_id'    => $result['mp_payment_id'],
            'api_engine'       => $result['api_engine'] ?? 'payments',
            'mp_status'        => $result['mp_status'],
            'mp_status_detail' => $result['mp_status_detail'],
            'status'           => $updated['status'],
            'payment_method'   => $result['payment_method_id'],
            'qr_code'          => $result['qr_code'],
            'qr_code_base64'   => $result['qr_code_base64'],
            'ticket_url'       => $result['ticket_url'],
            'expires_at'       => $result['expires_at'],
        ];
    }

    /**
     * Consulta o status real na API oficial do Mercado Pago (Payments ou Orders) e sincroniza o banco em transação PDO.
     */
    public function sincronizarPagamento(int $cobrancaId): array
    {
        $cobranca = $this->repo->findById($cobrancaId);
        if (!$cobranca) {
            throw new RuntimeException('Cobrança não encontrada.');
        }
        if (empty($cobranca['mp_payment_id'])) {
            throw new RuntimeException('Esta cobrança ainda não possui um pagamento iniciado no Mercado Pago.');
        }

        $payment = $this->mp->getPaymentOrOrder((string)$cobranca['mp_payment_id']);
        return $this->aplicarResultadoPagamento($cobrancaId, $payment);
    }

    /**
     * Processa uma notificação Webhook oficial do Mercado Pago (/api/webhooks/mercadopago).
     * Valida obrigatoriamente x-signature via HMAC-SHA256 ANTES de consultar a API ou alterar pedidos.
     * Suporta eventos de Payments API (payment.created / payment.updated) e Orders API (order.*).
     */
    public function processarWebhook(
        string $rawBody,
        array $headers,
        array $queryParams,
        string $rawQueryString,
        string $ip
    ): array {
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $eventType = (string)($payload['type'] ?? ($queryParams['type'] ?? ($queryParams['topic'] ?? 'unknown')));
        $eventAction = (string)($payload['action'] ?? '');
        $eventId = isset($payload['id']) ? (string)$payload['id'] : null;
        $dataId = WebhookSignatureValidator::extractDataId($rawQueryString, $queryParams, $payload);

        $normalizedHeaders = [];
        foreach ($headers as $k => $v) {
            $normalizedHeaders[strtolower((string)$k)] = (string)$v;
        }
        $xSignature = $normalizedHeaders['x-signature'] ?? '';
        $xRequestId = $normalizedHeaders['x-request-id'] ?? '';

        // 1. Validação criptográfica obrigatória com o Webhook Secret configurado pelo Superadministrador
        $creds = $this->configRepo->getRuntimeCredentials();
        $sigCheck = WebhookSignatureValidator::validate($headers, $dataId, (string)$creds['webhook_secret']);

        $safeHeadersToLog = array_filter([
            'x-signature'  => $xSignature,
            'x-request-id' => $xRequestId,
            'user-agent'   => $normalizedHeaders['user-agent'] ?? '',
            'content-type' => $normalizedHeaders['content-type'] ?? '',
        ]);

        $logId = $this->repo->logWebhook([
            'mp_event_id'        => $eventId,
            'mp_data_id'         => $dataId !== '' ? $dataId : null,
            'event_type'         => $eventType,
            'event_action'       => $eventAction !== '' ? $eventAction : null,
            'x_request_id'       => $xRequestId !== '' ? $xRequestId : null,
            'x_signature_header' => $xSignature !== '' ? $xSignature : null,
            'assinatura_valida'  => $sigCheck['valid'],
            'processado'         => false,
            'ip_origem'          => $ip,
            'headers_json'       => json_encode($safeHeadersToLog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'payload_raw'        => $rawBody,
            'mensagem_erro'      => $sigCheck['valid'] ? null : $sigCheck['reason'],
        ]);

        if (!$sigCheck['valid']) {
            return [
                'http_status' => 401,
                'ok'          => false,
                'message'     => 'Assinatura x-signature inválida: ' . $sigCheck['reason'],
                'log_id'      => $logId,
            ];
        }

        // 2. Filtra eventos de pagamento (Payments API: payment.*) e pedidos (Orders API: order.*)
        $eventTypeLower = strtolower($eventType);
        $eventActionLower = strtolower($eventAction);
        $isOrderEvent = $eventTypeLower === 'order'
            || str_starts_with($eventActionLower, 'order.')
            || str_starts_with(strtoupper($dataId), 'ORD');
        $isPaymentEvent = !$isOrderEvent && (
            $eventTypeLower === 'payment'
            || str_starts_with($eventActionLower, 'payment.')
        );

        if ((!$isOrderEvent && !$isPaymentEvent) || $dataId === '' || ($isPaymentEvent && !ctype_digit($dataId))) {
            $this->repo->updateWebhookLog($logId, true, 'Evento ignorado: ' . $eventType . '/' . $eventAction);
            return [
                'http_status' => 200,
                'ok'          => true,
                'message'     => 'Notificação recebida e ignorada (evento não-pagamento/order).',
                'log_id'      => $logId,
            ];
        }

        // 3. Consulta autoritativa na API oficial do Mercado Pago (Orders ou Payments) antes de atualizar o banco
        try {
            $payment = $isOrderEvent
                ? $this->mp->getOrder($dataId)
                : $this->mp->getPayment((int)$dataId);

            $cobranca = $this->repo->findByMpPaymentId($dataId);
            if (!$cobranca && !empty($payment['external_reference'])) {
                $cobranca = $this->repo->findByExternalReference((string)$payment['external_reference']);
            }

            if (!$cobranca) {
                $this->repo->updateWebhookLog($logId, true, 'Recurso #' . $dataId . ' consultado, mas sem cobrança correspondente no banco local.');
                return [
                    'http_status' => 200,
                    'ok'          => true,
                    'message'     => 'Webhook validado; cobrança não encontrada localmente.',
                    'log_id'      => $logId,
                ];
            }

            $updated = $this->aplicarResultadoPagamento((int)$cobranca['id'], $payment);
            $this->repo->updateWebhookLog($logId, true, null);

            return [
                'http_status' => 200,
                'ok'          => true,
                'message'     => 'Webhook processado com sucesso.',
                'cobranca_id' => (int)$cobranca['id'],
                'status'      => $updated['status'],
                'mp_status'   => $payment['mp_status'],
                'log_id'      => $logId,
            ];
        } catch (Throwable $e) {
            error_log('[Webhook MercadoPago] Erro ao processar recurso #' . $dataId . ': ' . $e->getMessage());
            $this->repo->updateWebhookLog($logId, false, $e->getMessage());
            return [
                'http_status' => 500,
                'ok'          => false,
                'message'     => 'Erro interno ao consultar/atualizar pagamento.',
                'log_id'      => $logId,
            ];
        }
    }

    /**
     * Atualiza o registro local de pagamento e efetua baixa financeira/OS dentro de transação PDO (FOR UPDATE).
     */
    public function aplicarResultadoPagamento(int $cobrancaId, array $paymentData): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM mp_pagamentos WHERE id = :id FOR UPDATE');
            $stmt->bindValue(':id', $cobrancaId, PDO::PARAM_INT);
            $stmt->execute();
            $cobranca = $stmt->fetch();

            if (!$cobranca) {
                $pdo->rollBack();
                throw new RuntimeException('Cobrança não encontrada durante a atualização.');
            }

            $novoStatus = self::mapMercadoPagoStatus($paymentData['mp_status'] ?? null);
            $jaEstavaPago = $cobranca['status'] === 'pago';
            $pagoEm = $cobranca['pago_em'];

            if ($novoStatus === 'pago' && empty($pagoEm)) {
                $pagoEm = date('Y-m-d H:i:s');
            }

            $this->repo->updatePaymentResult($cobrancaId, [
                'idempotency_key'   => $paymentData['idempotency_key'] ?? null,
                'ambiente'          => $paymentData['ambiente'] ?? null,
                'mp_payment_id'     => $paymentData['mp_payment_id'] ?? null,
                'payment_method_id' => $paymentData['payment_method_id'] ?? null,
                'payment_type_id'   => $paymentData['payment_type_id'] ?? null,
                'installments'      => $paymentData['installments'] ?? null,
                'mp_status'         => $paymentData['mp_status'] ?? null,
                'mp_status_detail'  => $paymentData['mp_status_detail'] ?? null,
                'status'            => $novoStatus,
                'qr_code'           => $paymentData['qr_code'] ?? null,
                'qr_code_base64'    => $paymentData['qr_code_base64'] ?? null,
                'ticket_url'        => $paymentData['ticket_url'] ?? null,
                'expires_at'        => $paymentData['expires_at'] ?? null,
                'pago_em'           => $pagoEm,
                'raw_response'      => $paymentData['raw_response'] ?? null,
            ]);

            // Baixa automática idempotente quando o pagamento é aprovado
            $settledNow = ($novoStatus === 'pago' && !$jaEstavaPago);
            if ($settledNow) {
                $this->efetuarBaixaRelacionada($pdo, $cobranca);
            } elseif (in_array($novoStatus, ['cancelado', 'estornado'], true) && !empty($cobranca['financeiro_contabil_id'])) {
                $updFin = $pdo->prepare("UPDATE financeiro_contabil SET status = 'cancelado' WHERE id = :fid");
                $updFin->bindValue(':fid', (int)$cobranca['financeiro_contabil_id'], PDO::PARAM_INT);
                $updFin->execute();
            }

            $pdo->commit();

            if ($settledNow) {
                $this->notificarPagamentoConfirmado($cobranca, [
                    'Forma'       => strtoupper((string)($paymentData['payment_method_id'] ?? 'Mercado Pago')),
                    'ID MP'       => (string)($paymentData['mp_payment_id'] ?? '-'),
                    'Status MP'   => (string)($paymentData['mp_status'] ?? 'approved'),
                    'Confirmação' => 'Automática (Mercado Pago / Webhook)',
                ]);
            }

            return [
                'id'        => $cobrancaId,
                'status'    => $novoStatus,
                'mp_status' => $paymentData['mp_status'] ?? null,
                'settled'   => $settledNow,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Baixa manual administrativa (em transação PDO), com suporte a recebimento por outra plataforma.
     */
    public function baixarManualmente(
        int $cobrancaId,
        string $plataforma = 'Outra Plataforma / Manual',
        ?string $dataPagamento = null,
        ?string $observacao = null,
        ?int $baixadoPor = null
    ): bool {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        $plataforma = trim($plataforma) !== '' ? mb_substr(trim($plataforma), 0, 80) : 'Outra Plataforma / Manual';
        $dataDate = ($dataPagamento && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPagamento)) ? $dataPagamento : date('Y-m-d');
        $pagoEm = $dataDate . ' ' . date('H:i:s');
        $observacao = $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null;

        try {
            $stmt = $pdo->prepare('SELECT * FROM mp_pagamentos WHERE id = :id FOR UPDATE');
            $stmt->bindValue(':id', $cobrancaId, PDO::PARAM_INT);
            $stmt->execute();
            $cobranca = $stmt->fetch();

            if (!$cobranca || $cobranca['status'] === 'pago') {
                $pdo->rollBack();
                return false;
            }

            // Calcula encargos até a data do pagamento (ou zero se o Admin retirou os juros em negociação)
            $lateFee = new \app\Services\LateFeeService($pdo);
            $valorBase = isset($cobranca['valor_original']) && $cobranca['valor_original'] !== null
                ? (float)$cobranca['valor_original']
                : (float)$cobranca['valor'];
            $calc = $lateFee->calcular($valorBase, (string)$cobranca['vencimento'], false, !empty($cobranca['juros_isentos']), $dataDate);

            $up = $pdo->prepare("
                UPDATE mp_pagamentos
                SET status = 'pago',
                    valor_original = :vo,
                    valor_multa = :vm,
                    valor_juros = :vj,
                    dias_atraso = :da,
                    valor = :va,
                    mp_status = COALESCE(mp_status, 'approved'),
                    mp_status_detail = COALESCE(mp_status_detail, 'manual_settlement'),
                    payment_method_id = COALESCE(NULLIF(payment_method_id, ''), :pm),
                    pago_em = :pago_em,
                    baixa_plataforma = :plat,
                    baixa_observacao = :obs,
                    baixado_por = :bpor
                WHERE id = :id
            ");
            $up->bindValue(':vo', number_format($calc['valor_original'], 2, '.', ''));
            $up->bindValue(':vm', number_format($calc['valor_multa'], 2, '.', ''));
            $up->bindValue(':vj', number_format($calc['valor_juros'], 2, '.', ''));
            $up->bindValue(':da', (int)$calc['dias_atraso'], PDO::PARAM_INT);
            $up->bindValue(':va', number_format($calc['valor_atualizado'], 2, '.', ''));
            $up->bindValue(':pm', mb_substr($plataforma, 0, 50));
            $up->bindValue(':pago_em', $pagoEm);
            $up->bindValue(':plat', $plataforma);
            $up->bindValue(':obs', $observacao, $observacao !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $up->bindValue(':bpor', $baixadoPor, $baixadoPor !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $up->bindValue(':id', $cobrancaId, PDO::PARAM_INT);
            $up->execute();

            $cobranca['valor'] = $calc['valor_atualizado'];
            $this->efetuarBaixaRelacionada($pdo, $cobranca, [
                'data_pagamento'      => $dataDate,
                'forma_recebimento'   => $plataforma,
                'observacao_baixa'    => $observacao,
                'baixado_por'         => $baixadoPor,
                'valor_final'         => $calc['valor_atualizado'],
                'valor_juros_cobrado' => $calc['total_encargos'],
            ]);
            $pdo->commit();

            $this->notificarPagamentoConfirmado($cobranca, array_filter([
                'Confirmação' => 'Baixa Manual (' . $plataforma . ')',
                'Data Pgto'   => date('d/m/Y', strtotime($dataDate)),
                'Observação'  => $observacao,
            ]));
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Recalcula e sincroniza multa moratória e juros diários de uma cobrança em aberto (ou respeita isenção de negociação do Admin).
     * Se o valor cobrável mudar, invalida QR Code Pix antigo para garantir cobrança do valor exato atualizado/negociado.
     */
    public function sincronizarEncargosCobranca(array $cobranca, ?string $dataRef = null): array
    {
        $isPaid = ($cobranca['status'] ?? '') === 'pago';
        $isCancelled = in_array($cobranca['status'] ?? '', ['cancelado', 'estornado'], true);
        $jurosIsentos = !empty($cobranca['juros_isentos']);

        $valorBase = isset($cobranca['valor_original']) && $cobranca['valor_original'] !== null
            ? (float)$cobranca['valor_original']
            : (float)($cobranca['valor'] ?? 0);

        $lateFee = new \app\Services\LateFeeService();
        $calc = $lateFee->calcular(
            $valorBase,
            (string)($cobranca['vencimento'] ?? ''),
            $isPaid || $isCancelled,
            $jurosIsentos,
            $dataRef
        );

        if (!$isPaid && !$isCancelled && !empty($cobranca['id'])) {
            $oldVal = round((float)($cobranca['valor'] ?? 0), 2);
            $newVal = round((float)$calc['valor_atualizado'], 2);
            $changedVal = abs($oldVal - $newVal) >= 0.01;
            $changedMeta = abs((float)($cobranca['valor_multa'] ?? 0) - $calc['valor_multa']) >= 0.01
                || abs((float)($cobranca['valor_juros'] ?? 0) - $calc['valor_juros']) >= 0.01
                || (int)($cobranca['dias_atraso'] ?? 0) !== (int)$calc['dias_atraso']
                || ($cobranca['valor_original'] ?? null) === null
                || ($calc['em_atraso'] && ($cobranca['status'] ?? '') === 'pendente');

            if ($changedVal || $changedMeta) {
                $pdo = Database::connection();
                $sql = "
                    UPDATE mp_pagamentos
                    SET valor_original = :vo,
                        valor_multa    = :vm,
                        valor_juros    = :vj,
                        dias_atraso    = :da,
                        valor          = :va,
                        status         = CASE WHEN status = 'pendente' AND :em_atraso = 1 THEN 'vencido' ELSE status END
                ";
                if ($changedVal) {
                    $sql .= ", qr_code = NULL, qr_code_base64 = NULL, ticket_url = NULL, expires_at = NULL";
                }
                $sql .= " WHERE id = :id";

                $up = $pdo->prepare($sql);
                $up->bindValue(':vo', number_format($calc['valor_original'], 2, '.', ''));
                $up->bindValue(':vm', number_format($calc['valor_multa'], 2, '.', ''));
                $up->bindValue(':vj', number_format($calc['valor_juros'], 2, '.', ''));
                $up->bindValue(':da', (int)$calc['dias_atraso'], PDO::PARAM_INT);
                $up->bindValue(':va', number_format($calc['valor_atualizado'], 2, '.', ''));
                $up->bindValue(':em_atraso', $calc['em_atraso'] ? 1 : 0, PDO::PARAM_INT);
                $up->bindValue(':id', (int)$cobranca['id'], PDO::PARAM_INT);
                $up->execute();

                $cobranca['valor_original'] = $calc['valor_original'];
                $cobranca['valor_multa']    = $calc['valor_multa'];
                $cobranca['valor_juros']    = $calc['valor_juros'];
                $cobranca['dias_atraso']    = $calc['dias_atraso'];
                $cobranca['valor']          = $calc['valor_atualizado'];
                if ($calc['em_atraso'] && ($cobranca['status'] ?? '') === 'pendente') {
                    $cobranca['status'] = 'vencido';
                }
                if ($changedVal) {
                    $cobranca['qr_code'] = null;
                    $cobranca['qr_code_base64'] = null;
                    $cobranca['ticket_url'] = null;
                    $cobranca['expires_at'] = null;
                }
            }
        }

        return [
            'cobranca' => $cobranca,
            'calculo'  => $calc,
        ];
    }

    /**
     * Retira ou restaura juros/multa de uma cobrança (EXCLUSIVO ADMINISTRADOR em caso de negociação).
     */
    public function alterarIsencaoJuros(int $cobrancaId, bool $isentar, ?int $adminId = null, ?string $motivo = null): array
    {
        $pdo = Database::connection();
        $cobranca = $this->repo->findById($cobrancaId);
        if (!$cobranca) {
            throw new RuntimeException('Cobrança não encontrada.');
        }
        if ($cobranca['status'] === 'pago') {
            throw new RuntimeException('Não é possível alterar juros de uma cobrança já paga.');
        }

        $motivoClean = $motivo !== null && trim($motivo) !== '' ? mb_substr(trim($motivo), 0, 255) : null;
        $valorBase = isset($cobranca['valor_original']) && $cobranca['valor_original'] !== null
            ? (float)$cobranca['valor_original']
            : (float)$cobranca['valor'];

        $up = $pdo->prepare("
            UPDATE mp_pagamentos
            SET valor_original       = COALESCE(valor_original, :vo),
                juros_isentos        = :ji,
                juros_isentos_por    = :jpor,
                juros_isentos_em     = :jem,
                juros_isentos_motivo = :jmot,
                qr_code              = NULL,
                qr_code_base64       = NULL,
                ticket_url           = NULL,
                expires_at           = NULL
            WHERE id = :id
        ");
        $up->bindValue(':vo', number_format($valorBase, 2, '.', ''));
        $up->bindValue(':ji', $isentar ? 1 : 0, PDO::PARAM_INT);
        $up->bindValue(':jpor', $isentar && $adminId !== null ? $adminId : null, ($isentar && $adminId !== null) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $up->bindValue(':jem', $isentar ? date('Y-m-d H:i:s') : null, $isentar ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $up->bindValue(':jmot', $isentar ? $motivoClean : null, ($isentar && $motivoClean !== null) ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $up->bindValue(':id', $cobrancaId, PDO::PARAM_INT);
        $up->execute();

        if (!empty($cobranca['financeiro_contabil_id'])) {
            $upFin = $pdo->prepare("
                UPDATE financeiro_contabil
                SET juros_isentos = :ji, juros_isentos_por = :jpor, juros_isentos_em = :jem, juros_isentos_motivo = :jmot
                WHERE id = :fid
            ");
            $upFin->bindValue(':ji', $isentar ? 1 : 0, PDO::PARAM_INT);
            $upFin->bindValue(':jpor', $isentar && $adminId !== null ? $adminId : null, ($isentar && $adminId !== null) ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $upFin->bindValue(':jem', $isentar ? date('Y-m-d H:i:s') : null, $isentar ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $upFin->bindValue(':jmot', $isentar ? $motivoClean : null, ($isentar && $motivoClean !== null) ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $upFin->bindValue(':fid', (int)$cobranca['financeiro_contabil_id'], PDO::PARAM_INT);
            $upFin->execute();
        }

        $reloaded = $this->repo->findById($cobrancaId) ?: $cobranca;
        return $this->sincronizarEncargosCobranca($reloaded);
    }

    /**
     * Retorna ou cria de forma idempotente a cobrança mensal (mp_pagamentos) de um contrato para a competência informada.
     */
    public function obterOuCriarCobrancaContratoMes(array $contrato, ?string $competencia = null): array
    {
        $competencia = $competencia ?: date('Y-m');
        $contratoId = (int)($contrato['id'] ?? 0);
        $clienteId = (int)($contrato['cliente_id'] ?? 0);
        if ($contratoId <= 0 || $clienteId <= 0) {
            throw new RuntimeException('Contrato inválido para geração de cobrança.');
        }

        $pdo = Database::connection();
        $chk = $pdo->prepare("
            SELECT id, external_reference, status, valor, vencimento, juros_isentos
            FROM mp_pagamentos
            WHERE origem_tipo = 'contrato' AND origem_id = :oid AND competencia = :comp
            ORDER BY id DESC
            LIMIT 1
        ");
        $chk->bindValue(':oid', $contratoId, PDO::PARAM_INT);
        $chk->bindValue(':comp', $competencia);
        $chk->execute();
        $existing = $chk->fetch();
        if ($existing) {
            return [
                'id'                 => (int)$existing['id'],
                'external_reference' => (string)$existing['external_reference'],
                'status'             => (string)$existing['status'],
                'juros_isentos'      => !empty($existing['juros_isentos']),
                'created'            => false,
            ];
        }

        $dia = max(1, min(28, (int)($contrato['dia_vencimento'] ?? 10)));
        $vencimento = $competencia . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);
        $desc = 'Mensalidade Contrato #' . $contratoId . ' (' . $competencia . ')';
        if (!empty($contrato['objeto_contrato'])) {
            $desc .= ' — ' . mb_substr((string)$contrato['objeto_contrato'], 0, 80);
        }

        $created = $this->criarCobranca([
            'cliente_id'  => $clienteId,
            'origem_tipo' => 'contrato',
            'origem_id'   => $contratoId,
            'competencia' => $competencia,
            'descricao'   => $desc,
            'valor'       => (float)$contrato['valor_mensal'],
            'vencimento'  => $vencimento,
        ]);

        return [
            'id'                 => (int)$created['id'],
            'external_reference' => (string)$created['external_reference'],
            'status'             => 'pendente',
            'juros_isentos'      => false,
            'created'            => true,
        ];
    }

    /**
     * Prepara uma Preference da Conta Mercado Pago quando Transferência/Wallet estiver habilitada.
     */
    public function criarPreferenceCheckout(int $cobrancaId, string $returnUrl): ?string
    {
        $cobranca = $this->repo->findById($cobrancaId);
        if (!$cobranca || $cobranca['status'] === 'pago') {
            return null;
        }
        $sync = $this->sincronizarEncargosCobranca($cobranca);
        $cobranca = $sync['cobranca'];

        $config = $this->configRepo->getSafeConfig();
        if (!$config['enable_bank_transfer'] || !$config['has_access_token']) {
            return null;
        }

        try {
            $pref = $this->mp->createWalletPreference([
                'amount'             => (float)$cobranca['valor'],
                'description'        => (string)$cobranca['descricao'],
                'external_reference' => (string)$cobranca['external_reference'],
                'return_url'         => $returnUrl,
            ], CryptoService::generateUuidV4());
            return $pref['preference_id'] !== '' ? $pref['preference_id'] : null;
        } catch (Throwable $e) {
            error_log('[MercadoPago][Preference] Falha opcional ao criar preference: ' . $e->getMessage());
            return null;
        }
    }

    private function efetuarBaixaRelacionada(PDO $pdo, array $cobranca, array $meta = []): void
    {
        $dataPgto = !empty($meta['data_pagamento']) ? (string)$meta['data_pagamento'] : date('Y-m-d');
        $forma = !empty($meta['forma_recebimento']) ? (string)$meta['forma_recebimento'] : null;
        $obs = $meta['observacao_baixa'] ?? null;
        $baixadoPor = isset($meta['baixado_por']) ? (int)$meta['baixado_por'] : null;
        $valorFinal = isset($meta['valor_final']) ? (float)$meta['valor_final'] : (float)($cobranca['valor'] ?? 0);
        $valorJurosCobrado = isset($meta['valor_juros_cobrado'])
            ? (float)$meta['valor_juros_cobrado']
            : round((float)($cobranca['valor_multa'] ?? 0) + (float)($cobranca['valor_juros'] ?? 0), 2);

        if (!empty($cobranca['financeiro_contabil_id'])) {
            $updFin = $pdo->prepare("
                UPDATE financeiro_contabil
                SET status = 'pago',
                    valor = :val,
                    valor_juros_cobrado = :vjc,
                    data_pagamento = :dp,
                    forma_recebimento = COALESCE(:forma, forma_recebimento),
                    observacao_baixa = COALESCE(:obs, observacao_baixa),
                    baixado_por = COALESCE(:bpor, baixado_por)
                WHERE id = :fid
            ");
            $updFin->bindValue(':val', number_format($valorFinal, 2, '.', ''));
            $updFin->bindValue(':vjc', number_format($valorJurosCobrado, 2, '.', ''));
            $updFin->bindValue(':dp', $dataPgto);
            $updFin->bindValue(':forma', $forma, $forma !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $updFin->bindValue(':obs', $obs, $obs !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $updFin->bindValue(':bpor', $baixadoPor, $baixadoPor !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $updFin->bindValue(':fid', (int)$cobranca['financeiro_contabil_id'], PDO::PARAM_INT);
            $updFin->execute();
        } else {
            // Garante registro de receita paga no contábil mesmo se a cobrança foi criada sem vínculo prévio
            $insFin = $pdo->prepare("
                INSERT INTO financeiro_contabil (tipo, descricao, valor, data_vencimento, data_pagamento, status, cliente_fornecedor_id, ticket_id, forma_recebimento, observacao_baixa, baixado_por)
                VALUES ('receita', :desc, :valor, :venc, :dp, 'pago', :cid, NULL, :forma, :obs, :bpor)
            ");
            $insFin->bindValue(':desc', mb_substr((string)($cobranca['descricao'] ?? 'Recebimento #' . (int)$cobranca['id']), 0, 255));
            $insFin->bindValue(':valor', number_format((float)($cobranca['valor'] ?? 0), 2, '.', ''));
            $insFin->bindValue(':venc', (string)($cobranca['vencimento'] ?? $dataPgto));
            $insFin->bindValue(':dp', $dataPgto);
            $insFin->bindValue(':cid', !empty($cobranca['cliente_id']) ? (int)$cobranca['cliente_id'] : null, !empty($cobranca['cliente_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $insFin->bindValue(':forma', $forma ?? 'Mercado Pago');
            $insFin->bindValue(':obs', $obs, $obs !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $insFin->bindValue(':bpor', $baixadoPor, $baixadoPor !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $insFin->execute();
            $newFinId = (int)$pdo->lastInsertId();
            if ($newFinId > 0 && !empty($cobranca['id'])) {
                $linkFin = $pdo->prepare('UPDATE mp_pagamentos SET financeiro_contabil_id = :fid WHERE id = :id');
                $linkFin->bindValue(':fid', $newFinId, PDO::PARAM_INT);
                $linkFin->bindValue(':id', (int)$cobranca['id'], PDO::PARAM_INT);
                $linkFin->execute();
            }
        }

        $origemTipo = (string)($cobranca['origem_tipo'] ?? '');
        $origemId = !empty($cobranca['origem_id']) ? (int)$cobranca['origem_id'] : 0;

        if ($origemTipo === 'os' && $origemId > 0) {
            $updOs = $pdo->prepare('UPDATE os_ordens SET pago = 1 WHERE id = :oid');
            $updOs->bindValue(':oid', $origemId, PDO::PARAM_INT);
            $updOs->execute();
        } elseif ($origemTipo === 'venda' && $origemId > 0) {
            $updVenda = $pdo->prepare("UPDATE vendas SET status = 'paga', pagar_depois = 0, pago_em = COALESCE(pago_em, :pe) WHERE id = :oid");
            $updVenda->bindValue(':pe', $dataPgto . ' ' . date('H:i:s'));
            $updVenda->bindValue(':oid', $origemId, PDO::PARAM_INT);
            $updVenda->execute();
        } elseif ($origemTipo === 'orcamento' && $origemId > 0) {
            $updBud = $pdo->prepare("UPDATE budgets SET status = IF(status = 'pendente', 'aprovado', status), pago = 1, pago_em = COALESCE(pago_em, :pe), pagar_depois = 0 WHERE id = :oid");
            $updBud->bindValue(':pe', $dataPgto . ' ' . date('H:i:s'));
            $updBud->bindValue(':oid', $origemId, PDO::PARAM_INT);
            $updBud->execute();
        } elseif (in_array($origemTipo, ['avulso', 'servico_avulso'], true) && $origemId > 0) {
            $updAv = $pdo->prepare("UPDATE avulso_services SET status = 'concluido', pagar_depois = 0, aprovado_em = COALESCE(aprovado_em, NOW()), updated_at = NOW() WHERE id = :oid");
            $updAv->bindValue(':oid', $origemId, PDO::PARAM_INT);
            $updAv->execute();
        }
    }

    private function notificarPagamentoConfirmado(array $cobranca, array $extra = []): void
    {
        try {
            $full = $this->repo->findById((int)$cobranca['id']) ?: $cobranca;
            $valorFmt = 'R$ ' . number_format((float)($full['valor'] ?? 0), 2, ',', '.');
            $details = array_merge([
                'Cobrança ID' => '#' . (int)$full['id'],
                'Referência'  => (string)($full['external_reference'] ?? '-'),
                'Cliente'     => (string)($full['cliente_nome'] ?? 'Cliente #' . (int)($full['cliente_id'] ?? 0)),
                'Descrição'   => (string)($full['descricao'] ?? '-'),
                'Origem'      => strtoupper((string)($full['origem_tipo'] ?? 'avulso')) . (!empty($full['origem_id']) ? ' #' . (int)$full['origem_id'] : ''),
                'Valor Pago'  => $valorFmt,
                'Data/Hora'   => date('d/m/Y H:i:s'),
            ], $extra);

            \app\Services\AdminMirrorNotifier::notifyAdmin(
                'PAGAMENTO CONFIRMADO — ' . $valorFmt . ' (' . ($full['cliente_nome'] ?? 'Cliente') . ')',
                $details,
                \Config\Env::appUrl('m/pagamentos/pagar/' . (int)$full['id']),
                'Ver Pagamento',
                true
            );
        } catch (Throwable $e) {
            error_log('[PagamentoService][Mirror] ' . $e->getMessage());
        }
    }
}
