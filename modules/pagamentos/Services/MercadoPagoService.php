<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Services;

use Config\Env;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Order\OrderClient;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\PaymentMethod\PaymentMethodClient;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\User\UserClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Net\MPSearchRequest;
use Modules\Pagamentos\Repositories\MercadoPagoConfigRepository;
use RuntimeException;

/**
 * Camada de integração oficial com a API do Mercado Pago utilizando o SDK oficial PHP (mercadopago/dx-php v3).
 *
 * Boas práticas implementadas:
 * - Suporte dual oficial: Orders API v1 (/v1/orders — Checkout Transparente 2026) e Payments API v1 (/v1/payments).
 * - Roteamento automático: credenciais de Teste APP_USR- (test_user) utilizam Orders API v1 nativamente;
 *   credenciais TEST- ou Produção utilizam Payments API v1 com fallback automático para Orders API v1 em HTTP 401/code 7.
 * - Credenciais carregadas descriptografadas apenas em memória a partir de mp_configuracoes.
 * - Cabeçalho X-Idempotency-Key único e obrigatório em todas as requisições de criação de pagamento/order.
 * - Cartão de crédito aceita exclusivamente token gerado no browser pelo SDK JS v2 / Payment Brick (PCI).
 * - Pix via /v1/payments ou /v1/orders com tempo de expiração e retorno de qr_code, qr_code_base64 e ticket_url.
 * - Suporte a Transferência / Boleto / Conta Mercado Pago conforme toggles habilitados pelo Superadmin.
 */
final class MercadoPagoService
{
    private MercadoPagoConfigRepository $configRepo;

    public function __construct(?MercadoPagoConfigRepository $configRepo = null)
    {
        $this->configRepo = $configRepo ?? new MercadoPagoConfigRepository();
    }

    public function getSafeConfig(): array
    {
        return $this->configRepo->getSafeConfig();
    }

    public function getPublicCheckoutConfig(): array
    {
        return $this->configRepo->getPublicCheckoutConfig();
    }

    public function getRuntimeCredentials(): array
    {
        return $this->configRepo->getRuntimeCredentials();
    }

    public function webhookUrl(): string
    {
        return Env::appUrl('api/webhooks/mercadopago');
    }

    /**
     * Executa diagnóstico completo em tempo real das credenciais salvas (sem criar cobranças e sem expor tokens):
     * 1. Paridade de prefixos Public Key vs Access Token (TEST- vs APP_USR-)
     * 2. Conta proprietária do Access Token via GET /users/me (Real vs Conta de Teste)
     * 3. Meios de pagamento disponíveis via GET /v1/payment_methods
     * 4. Permissão efetiva na Orders API (/v1/orders) e Payments API (/v1/payments/search)
     */
    public function testConnection(): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        $pkPrefix = self::extractKeyPrefix((string)$creds['public_key']);
        $atPrefix = self::extractKeyPrefix((string)$creds['access_token']);
        $ambiente = (string)$creds['ambiente'];
        $checks = [];
        $warnings = [];

        // 1. Paridade de prefixos
        if ($pkPrefix === '' || $atPrefix === '') {
            $warnings[] = 'Public Key ou Access Token sem prefixo padrão (TEST- ou APP_USR-).';
            $checks[] = ['item' => 'Prefixo das chaves', 'ok' => false, 'detail' => "Public Key: {$pkPrefix} | Access Token: {$atPrefix}"];
        } elseif ($pkPrefix !== $atPrefix) {
            $warnings[] = "Incompatibilidade detectada: Public Key começa com {$pkPrefix}, mas o Access Token começa com {$atPrefix}. Ambos precisam ser da mesma aba (Teste ou Produção).";
            $checks[] = ['item' => 'Paridade Public Key / Access Token', 'ok' => false, 'detail' => "Public Key ({$pkPrefix}) ≠ Access Token ({$atPrefix})"];
        } else {
            $checks[] = ['item' => 'Paridade Public Key / Access Token', 'ok' => true, 'detail' => "Ambos com prefixo {$atPrefix}"];
        }

        // 2. Identidade da conta proprietária do token (/users/me)
        $accountInfo = [
            'user_id'      => null,
            'nickname'     => null,
            'site_id'      => null,
            'is_test_user' => null,
            'site_status'  => null,
        ];
        try {
            $userClient = new UserClient();
            $user = $userClient->get($this->buildRequestOptions($creds['access_token']));
            $uArr = $this->toArray($user);
            $tags = is_array($uArr['tags'] ?? null) ? $uArr['tags'] : [];
            $nickname = (string)($uArr['nickname'] ?? '');
            $isTestUser = in_array('test_user', $tags, true) || str_starts_with(strtoupper($nickname), 'TESTUSER');

            $accountInfo = [
                'user_id'      => $uArr['id'] ?? null,
                'nickname'     => $nickname,
                'site_id'      => $uArr['site_id'] ?? null,
                'is_test_user' => $isTestUser,
                'site_status'  => $uArr['status']['site_status'] ?? null,
            ];

            $tipoConta = $isTestUser ? 'CONTA DE TESTE (test_user)' : 'CONTA REAL (Produção)';
            $checks[] = [
                'item'   => 'Conta dona do Access Token (/users/me)',
                'ok'     => true,
                'detail' => "ID #{$accountInfo['user_id']} · {$nickname} · {$accountInfo['site_id']} · {$tipoConta}",
            ];

            if ($atPrefix === 'APP_USR-' && !$isTestUser && $ambiente === 'sandbox') {
                $warnings[] = 'O Access Token salvo (APP_USR-) pertence à sua CONTA REAL, mas o painel está marcado como "Sandbox". Para cobrar em produção selecione "Produção"; para testar com cartões fictícios (APRO) utilize as Credenciais de Teste da sua aplicação.';
            } elseif ($isTestUser && $ambiente === 'production') {
                $warnings[] = 'O Access Token salvo pertence a uma Conta de Teste (TESTUSER), mas o painel está marcado como "Produção". Selecione "Sandbox / Teste" ou substitua pelas Credenciais de Produção da sua conta real.';
            }
        } catch (MPApiException $e) {
            $checks[] = ['item' => 'Conta dona do Access Token (/users/me)', 'ok' => false, 'detail' => $this->formatApiException($e, $creds)];
        }

        // 3. Meios de pagamento (/v1/payment_methods)
        try {
            $client = new PaymentMethodClient();
            $options = $this->buildRequestOptions($creds['access_token']);
            $result = $client->list($options);
            $data = $this->toArray($result);
            $methods = is_array($data['data'] ?? null) ? $data['data'] : (is_array($data) ? $data : []);

            $ids = [];
            foreach ($methods as $m) {
                if (is_array($m) && !empty($m['id'])) {
                    $ids[] = (string)$m['id'];
                }
            }

            $checks[] = [
                'item'   => 'Meios de pagamento (/v1/payment_methods)',
                'ok'     => count($ids) > 0,
                'detail' => count($ids) . ' meios (Pix na conta: ' . (in_array('pix', $ids, true) ? 'Sim' : 'Somente via Orders API / chave Pix pendente em produção') . ')',
            ];
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }

        // 4. Motor ativo & Permissão Orders API v1 (/v1/orders)
        $preferOrders = $this->shouldPreferOrdersApi($creds);
        $ordersApiOk = false;
        try {
            $orderClient = new OrderClient();
            $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $beginUtc = $nowUtc->modify('-7 days');
            $searchReq = new MPSearchRequest(null, null, [
                'begin_date' => $beginUtc->format('Y-m-d\TH:i:s\Z'),
                'end_date'   => $nowUtc->format('Y-m-d\TH:i:s\Z'),
                'page'       => 1,
                'page_size'  => 1,
            ]);
            $orderClient->search($searchReq, $this->buildRequestOptions($creds['access_token']));
            $ordersApiOk = true;
            $checks[] = [
                'item'   => 'Orders API v1 (/v1/orders)',
                'ok'     => true,
                'detail' => $preferOrders
                    ? 'Ativa e selecionada automaticamente para Credenciais de Teste APP_USR- (Checkout Transparente 2026).'
                    : 'Autorizada e pronta (fallback automático ativo).',
            ];
        } catch (MPApiException $e) {
            $checks[] = [
                'item'   => 'Orders API v1 (/v1/orders)',
                'ok'     => false,
                'detail' => $this->formatApiException($e, $creds),
            ];
        }

        // 5. Escopo de leitura da API /v1/payments (/v1/payments/search)
        $paymentsApiOk = false;
        try {
            $payClient = new PaymentClient();
            $payClient->search(new MPSearchRequest(1, 0), $this->buildRequestOptions($creds['access_token']));
            $paymentsApiOk = true;
            $checks[] = [
                'item'   => 'Payments API v1 (/v1/payments)',
                'ok'     => true,
                'detail' => $preferOrders
                    ? 'Autenticado (em Sandbox com APP_USR-, o Checkout usa Orders API v1).'
                    : 'Token autenticado na API de Pagamentos.',
            ];
        } catch (MPApiException $e) {
            $errMsg = $this->formatApiException($e, $creds);
            if (!$ordersApiOk) {
                $warnings[] = 'Falha no escopo /v1/payments: ' . $errMsg;
            }
            $checks[] = [
                'item'   => 'Payments API v1 (/v1/payments)',
                'ok'     => false,
                'detail' => $errMsg,
            ];
        }

        return [
            'ok'              => true,
            'ambiente'        => $ambiente,
            'api_engine'      => $preferOrders ? 'orders' : 'payments',
            'pk_prefix'       => $pkPrefix,
            'at_prefix'       => $atPrefix,
            'account'         => $accountInfo,
            'total_methods'   => count($ids),
            'has_pix'         => in_array('pix', $ids, true) || $ordersApiOk,
            'has_cards'       => count(array_intersect(['visa', 'master', 'elo', 'amex'], $ids)) > 0,
            'has_ticket'      => count(array_intersect(['bolbradesco', 'pec'], $ids)) > 0,
            'orders_api_ok'   => $ordersApiOk,
            'payments_api_ok' => $paymentsApiOk,
            'checks'          => $checks,
            'warnings'        => $warnings,
            'message'         => empty($warnings)
                ? 'Conexão validada com sucesso (' . count($ids) . ' meios · Motor: ' . ($preferOrders ? 'Orders API v1' : 'Payments API v1') . ' · conta #' . ($accountInfo['user_id'] ?? '-') . ').'
                : 'Conexão estabelecida com alertas importantes — verifique o diagnóstico abaixo.',
        ];
    }

    /**
     * Cria um pagamento Pix oficial via /v1/orders (Checkout Transparente 2026) ou /v1/payments com X-Idempotency-Key obrigatório.
     */
    public function createPixPayment(array $params, string $idempotencyKey): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        $expMinutes = max(5, (int)($params['expiration_minutes'] ?? $creds['pix_expiration_minutes'] ?? 30));
        $payer = $this->buildPayerPayload($params['payer'] ?? []);

        if ($this->shouldPreferOrdersApi($creds)) {
            return $this->createPixOrder($params, $payer, $expMinutes, $creds, $idempotencyKey);
        }

        $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))
            ->modify('+' . $expMinutes . ' minutes');

        $request = [
            'transaction_amount' => round((float)$params['amount'], 2),
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'payment_method_id'  => 'pix',
            'external_reference' => (string)$params['external_reference'],
            'date_of_expiration' => $expiresAt->format('Y-m-d\TH:i:s.000P'),
            'payer'              => $payer,
        ];

        $notificationUrl = $this->resolveNotificationUrl();
        if ($notificationUrl !== null) {
            $request['notification_url'] = $notificationUrl;
        }

        try {
            return $this->executePaymentCreate($request, $creds, $idempotencyKey);
        } catch (MPApiException $e) {
            if ($this->shouldFallbackToOrdersApi($e, $creds)) {
                return $this->createPixOrder($params, $payer, $expMinutes, $creds, CryptoService::generateUuidV4());
            }
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Processa pagamento com Cartão de Crédito/Débito utilizando exclusivamente o token PCI gerado no frontend.
     */
    public function createCardPayment(array $params, string $idempotencyKey): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        $token = trim((string)($params['token'] ?? ''));
        $paymentMethodId = trim((string)($params['payment_method_id'] ?? ''));
        if ($token === '' || $paymentMethodId === '') {
            throw new RuntimeException('Token do cartão ou bandeira (payment_method_id) ausentes.');
        }

        $payer = $this->buildPayerPayload($params['payer'] ?? []);

        if ($this->shouldPreferOrdersApi($creds)) {
            return $this->createCardOrder($params, $payer, $token, $paymentMethodId, $creds, $idempotencyKey);
        }

        $request = [
            'transaction_amount' => round((float)$params['amount'], 2),
            'token'              => $token,
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'installments'       => max(1, min(24, (int)($params['installments'] ?? 1))),
            'payment_method_id'  => $paymentMethodId,
            'external_reference' => (string)$params['external_reference'],
            'payer'              => $payer,
        ];

        if (!empty($params['issuer_id'])) {
            $request['issuer_id'] = (int)$params['issuer_id'];
        }

        $notificationUrl = $this->resolveNotificationUrl();
        if ($notificationUrl !== null) {
            $request['notification_url'] = $notificationUrl;
        }

        try {
            return $this->executePaymentCreate($request, $creds, $idempotencyKey);
        } catch (MPApiException $e) {
            if ($this->shouldFallbackToOrdersApi($e, $creds)) {
                return $this->createCardOrder($params, $payer, $token, $paymentMethodId, $creds, CryptoService::generateUuidV4());
            }
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Processa outros meios habilitados para Transferência / Boleto / PEC via /v1/orders ou /v1/payments.
     */
    public function createTicketOrTransferPayment(array $params, string $idempotencyKey): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        $paymentMethodId = trim((string)($params['payment_method_id'] ?? 'bolbradesco'));
        if ($paymentMethodId === '') {
            throw new RuntimeException('Meio de pagamento (payment_method_id) não informado.');
        }

        $payer = $this->buildPayerPayload($params['payer'] ?? [], true);

        if ($this->shouldPreferOrdersApi($creds)) {
            return $this->createTicketOrder($params, $payer, $paymentMethodId, $creds, $idempotencyKey);
        }

        $request = [
            'transaction_amount' => round((float)$params['amount'], 2),
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'payment_method_id'  => $paymentMethodId,
            'external_reference' => (string)$params['external_reference'],
            'payer'              => $payer,
        ];

        $notificationUrl = $this->resolveNotificationUrl();
        if ($notificationUrl !== null) {
            $request['notification_url'] = $notificationUrl;
        }

        try {
            return $this->executePaymentCreate($request, $creds, $idempotencyKey);
        } catch (MPApiException $e) {
            if ($this->shouldFallbackToOrdersApi($e, $creds)) {
                return $this->createTicketOrder($params, $payer, $paymentMethodId, $creds, CryptoService::generateUuidV4());
            }
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Cria uma Preference oficial para habilitar Transferência via Conta Mercado Pago no Payment Brick.
     */
    public function createWalletPreference(array $params, string $idempotencyKey): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        try {
            $client = new PreferenceClient();
            $request = [
                'items' => [[
                    'id'          => (string)$params['external_reference'],
                    'title'       => mb_substr((string)$params['description'], 0, 250),
                    'quantity'    => 1,
                    'currency_id' => 'BRL',
                    'unit_price'  => round((float)$params['amount'], 2),
                ]],
                'external_reference' => (string)$params['external_reference'],
                'back_urls' => [
                    'success' => (string)($params['return_url'] ?? Env::appUrl('m/pagamentos')),
                    'pending' => (string)($params['return_url'] ?? Env::appUrl('m/pagamentos')),
                    'failure' => (string)($params['return_url'] ?? Env::appUrl('m/pagamentos')),
                ],
                'auto_return' => 'approved',
            ];

            $notificationUrl = $this->resolveNotificationUrl();
            if ($notificationUrl !== null) {
                $request['notification_url'] = $notificationUrl;
            }

            $options = $this->buildRequestOptions($creds['access_token'], $idempotencyKey);
            $preference = $client->create($request, $options);
            $arr = $this->toArray($preference);

            return [
                'preference_id' => (string)($arr['id'] ?? ''),
                'init_point'    => (string)($arr['init_point'] ?? ''),
            ];
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Consulta autoritativa de um pagamento na Payments API v1 (GET /v1/payments/{id}).
     */
    public function getPayment(int $paymentId): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        try {
            $client = new PaymentClient();
            $options = $this->buildRequestOptions($creds['access_token']);
            $payment = $client->get($paymentId, $options);
            return $this->normalizePaymentResponse($payment, $creds['ambiente']);
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Consulta autoritativa de uma Order na Orders API v1 (GET /v1/orders/{id}).
     */
    public function getOrder(string $orderId): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        try {
            $client = new OrderClient();
            $options = $this->buildRequestOptions($creds['access_token']);
            $order = $client->get($orderId, $options);
            return $this->normalizeOrderResponse($order, (string)$creds['ambiente']);
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Consulta autoritativa inteligente: escolhe automaticamente Payments API (ID numérico) ou Orders API (ORD...).
     */
    public function getPaymentOrOrder(string $resourceId): array
    {
        $cleanId = trim($resourceId);
        if ($cleanId === '') {
            throw new RuntimeException('Identificador de pagamento/order do Mercado Pago ausente.');
        }

        if (ctype_digit($cleanId)) {
            return $this->getPayment((int)$cleanId);
        }

        return $this->getOrder($cleanId);
    }

    /**
     * Cria um pagamento Pix oficial via POST /v1/orders (Checkout Transparente 2026).
     */
    private function createPixOrder(array $params, array $payer, int $expMinutes, array $creds, string $idempotencyKey): array
    {
        $amountStr = number_format(round((float)$params['amount'], 2), 2, '.', '');
        // Orders API exige validade de Pix entre 30 minutos (PT30M) e 30 dias (P30D)
        $expMinutesOrders = max(30, min(43200, $expMinutes));

        $orderPayer = ['email' => $payer['email']];
        if (($creds['ambiente'] ?? 'sandbox') === 'sandbox') {
            // Documentação oficial MP Orders API (Teste Pix): first_name = "APRO" gera QR Code de teste válido
            $orderPayer['first_name'] = 'APRO';
        } else {
            if (!empty($payer['first_name'])) {
                $orderPayer['first_name'] = $payer['first_name'];
            }
            if (!empty($payer['last_name'])) {
                $orderPayer['last_name'] = $payer['last_name'];
            }
            if (!empty($payer['identification'])) {
                $orderPayer['identification'] = $payer['identification'];
            }
        }

        $request = [
            'type'               => 'online',
            'processing_mode'    => 'automatic',
            'total_amount'       => $amountStr,
            'external_reference' => (string)$params['external_reference'],
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'payer'              => $orderPayer,
            'transactions'       => [
                'payments' => [[
                    'amount'          => $amountStr,
                    'expiration_time' => 'PT' . $expMinutesOrders . 'M',
                    'payment_method'  => [
                        'id'   => 'pix',
                        'type' => 'bank_transfer',
                    ],
                ]],
            ],
        ];

        $result = $this->executeOrderCreate($request, $creds, $idempotencyKey);
        if (empty($result['expires_at'])) {
            $result['expires_at'] = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))
                ->modify('+' . $expMinutesOrders . ' minutes')
                ->format('Y-m-d H:i:s');
        }
        return $result;
    }

    /**
     * Processa Cartão de Crédito/Débito tokenizado via POST /v1/orders (Checkout Transparente 2026).
     */
    private function createCardOrder(
        array $params,
        array $payer,
        string $token,
        string $paymentMethodId,
        array $creds,
        string $idempotencyKey
    ): array {
        $amountStr = number_format(round((float)$params['amount'], 2), 2, '.', '');
        $paymentType = strtolower(trim((string)($params['payment_type_id'] ?? 'credit_card')));
        if (!in_array($paymentType, ['credit_card', 'debit_card', 'prepaid_card'], true)) {
            $paymentType = 'credit_card';
        }

        $orderPayer = ['email' => $payer['email']];
        if (!empty($payer['identification'])) {
            $orderPayer['identification'] = $payer['identification'];
        }

        $request = [
            'type'               => 'online',
            'processing_mode'    => 'automatic',
            'total_amount'       => $amountStr,
            'external_reference' => (string)$params['external_reference'],
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'payer'              => $orderPayer,
            'transactions'       => [
                'payments' => [[
                    'amount'         => $amountStr,
                    'payment_method' => [
                        'id'           => $paymentMethodId,
                        'type'         => $paymentType,
                        'token'        => $token,
                        'installments' => max(1, min(24, (int)($params['installments'] ?? 1))),
                    ],
                ]],
            ],
        ];

        return $this->executeOrderCreate($request, $creds, $idempotencyKey);
    }

    /**
     * Processa Boleto / Transferência via POST /v1/orders (Checkout Transparente 2026).
     */
    private function createTicketOrder(
        array $params,
        array $payer,
        string $paymentMethodId,
        array $creds,
        string $idempotencyKey
    ): array {
        $amountStr = number_format(round((float)$params['amount'], 2), 2, '.', '');
        $addr = is_array($payer['address'] ?? null) ? $payer['address'] : [];
        $orderPayer = [
            'email'      => $payer['email'],
            'first_name' => $payer['first_name'] ?? 'Cliente',
            'last_name'  => $payer['last_name'] ?? 'DevSolutio',
            'address'    => [
                'zip_code'      => (string)($addr['zip_code'] ?? '01310100'),
                'street_name'   => (string)($addr['street_name'] ?? 'Av. Paulista'),
                'street_number' => (string)($addr['street_number'] ?? '1000'),
                'neighborhood'  => (string)($addr['neighborhood'] ?? 'Centro'),
                'city'          => (string)($addr['city'] ?? 'São Paulo'),
                'state'         => (string)($addr['state'] ?? ($addr['federal_unit'] ?? 'SP')),
            ],
        ];
        if (!empty($payer['identification'])) {
            $orderPayer['identification'] = $payer['identification'];
        } else {
            $orderPayer['identification'] = ['type' => 'CPF', 'number' => '19119119100'];
        }

        $ordersPmId = in_array(strtolower($paymentMethodId), ['bolbradesco', 'boleto'], true)
            ? 'bolbradesco'
            : $paymentMethodId;

        $request = [
            'type'               => 'online',
            'processing_mode'    => 'automatic',
            'total_amount'       => $amountStr,
            'external_reference' => (string)$params['external_reference'],
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'payer'              => $orderPayer,
            'transactions'       => [
                'payments' => [[
                    'amount'         => $amountStr,
                    'payment_method' => [
                        'id'   => $ordersPmId,
                        'type' => 'ticket',
                    ],
                ]],
            ],
        ];

        return $this->executeOrderCreate($request, $creds, $idempotencyKey);
    }

    /**
     * Executa POST /v1/payments (deixa MPApiException propagar para permitir fallback automático à Orders API).
     */
    private function executePaymentCreate(array $request, array $creds, string $idempotencyKey): array
    {
        if (trim($idempotencyKey) === '') {
            throw new RuntimeException('Cabeçalho X-Idempotency-Key obrigatório ausente.');
        }

        $client = new PaymentClient();
        $options = $this->buildRequestOptions((string)$creds['access_token'], $idempotencyKey);
        $payment = $client->create($request, $options);
        return $this->normalizePaymentResponse($payment, (string)$creds['ambiente']);
    }

    /**
     * Executa POST /v1/orders com X-Idempotency-Key obrigatório.
     */
    private function executeOrderCreate(array $request, array $creds, string $idempotencyKey): array
    {
        if (trim($idempotencyKey) === '') {
            throw new RuntimeException('Cabeçalho X-Idempotency-Key obrigatório ausente.');
        }

        try {
            $client = new OrderClient();
            $options = $this->buildRequestOptions((string)$creds['access_token'], $idempotencyKey);
            $order = $client->create($request, $options);
            return $this->normalizeOrderResponse($order, (string)$creds['ambiente']);
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
    }

    /**
     * Determina se a requisição deve ir diretamente para a Orders API v1 (/v1/orders).
     * Em 2026, credenciais de Teste de Checkout Transparente usam prefixo APP_USR- (conta TESTUSER)
     * e são nativas da Orders API v1 (/v1/orders), sendo recusadas com 401/code 7 na Payments API legada.
     */
    private function shouldPreferOrdersApi(array $creds): bool
    {
        $ambiente = (string)($creds['ambiente'] ?? 'sandbox');
        $atPrefix = self::extractKeyPrefix((string)($creds['access_token'] ?? ''));
        return $ambiente === 'sandbox' && $atPrefix === 'APP_USR-';
    }

    /**
     * Verifica se um erro da Payments API (/v1/payments) indica token exclusivo de Orders API (HTTP 401 / code 7).
     */
    private function shouldFallbackToOrdersApi(MPApiException $e, array $creds): bool
    {
        if (self::extractKeyPrefix((string)($creds['access_token'] ?? '')) !== 'APP_USR-') {
            return false;
        }
        if ($e->getStatusCode() !== 401) {
            return false;
        }
        $content = $e->getApiResponse()?->getContent();
        if (is_array($content)) {
            $msg = strtolower((string)($content['message'] ?? ''));
            $causeCode = (string)($content['cause'][0]['code'] ?? '');
            if (str_contains($msg, 'live credentials') || $causeCode === '7') {
                return true;
            }
        }
        return false;
    }

    private function buildRequestOptions(string $accessToken, ?string $idempotencyKey = null): RequestOptions
    {
        $options = new RequestOptions();
        $options->setAccessToken($accessToken);
        $options->setConnectionTimeout(20000);

        if ($idempotencyKey !== null && trim($idempotencyKey) !== '') {
            $options->setCustomHeaders([
                'X-Idempotency-Key: ' . trim($idempotencyKey),
            ]);
        }

        return $options;
    }

    private function configureSdk(array $creds): void
    {
        MercadoPagoConfig::setAccessToken($creds['access_token']);
        // Mantém verificação TLS/SSL ativa sempre em servidor remoto
        MercadoPagoConfig::setRuntimeEnviroment(MercadoPagoConfig::SERVER);
    }

    private function requireConfiguredCredentials(): array
    {
        $creds = $this->configRepo->getRuntimeCredentials();
        if (trim((string)$creds['access_token']) === '') {
            throw new RuntimeException('Access Token do Mercado Pago ainda não foi configurado pelo Superadministrador.');
        }
        return $creds;
    }

    private function resolveNotificationUrl(): ?string
    {
        $url = $this->webhookUrl();
        // Mercado Pago rejeita notification_url com localhost/127.0.0.1
        if (preg_match('#^https?://(localhost|127\.0\.0\.1)(:|/|$)#i', $url)) {
            return null;
        }
        return $url;
    }

    private function buildPayerPayload(array $payerInput, bool $requireAddressFallback = false): array
    {
        $email = trim((string)($payerInput['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = 'cliente@devsolutio.com.br';
        }

        $fullName = trim((string)($payerInput['name'] ?? 'Cliente'));
        $parts = preg_split('/\s+/', $fullName, 2) ?: ['Cliente'];
        $firstName = trim((string)($payerInput['first_name'] ?? $parts[0] ?? 'Cliente'));
        $lastName = trim((string)($payerInput['last_name'] ?? $parts[1] ?? 'DevSolutio'));

        $payer = [
            'email'      => $email,
            'first_name' => $firstName !== '' ? $firstName : 'Cliente',
            'last_name'  => $lastName !== '' ? $lastName : 'DevSolutio',
        ];

        $docNumber = preg_replace('/\D+/', '', (string)($payerInput['identification']['number'] ?? ($payerInput['document'] ?? '')));
        if ($docNumber !== '') {
            $docType = (string)($payerInput['identification']['type'] ?? (strlen($docNumber) > 11 ? 'CNPJ' : 'CPF'));
            $payer['identification'] = [
                'type'   => strtoupper($docType),
                'number' => $docNumber,
            ];
        }

        if ($requireAddressFallback) {
            $address = is_array($payerInput['address'] ?? null) ? $payerInput['address'] : [];
            $uf = strtoupper(substr(trim((string)($address['federal_unit'] ?? ($address['state'] ?? 'SP'))), 0, 2)) ?: 'SP';
            $payer['address'] = [
                'zip_code'      => preg_replace('/\D+/', '', (string)($address['zip_code'] ?? '01310100')) ?: '01310100',
                'street_name'   => trim((string)($address['street_name'] ?? 'Av. Paulista')) ?: 'Av. Paulista',
                'street_number' => trim((string)($address['street_number'] ?? '1000')) ?: '1000',
                'neighborhood'  => trim((string)($address['neighborhood'] ?? 'Centro')) ?: 'Centro',
                'city'          => trim((string)($address['city'] ?? 'São Paulo')) ?: 'São Paulo',
                'federal_unit'  => $uf,
            ];
        }

        return $payer;
    }

    private function normalizePaymentResponse(object $payment, string $ambiente): array
    {
        $arr = $this->toArray($payment);
        $txData = $arr['point_of_interaction']['transaction_data'] ?? [];
        $txDetails = $arr['transaction_details'] ?? [];

        $qrCode = (string)($txData['qr_code'] ?? '');
        $qrBase64 = (string)($txData['qr_code_base64'] ?? '');
        $ticketUrl = (string)($txData['ticket_url'] ?? ($txDetails['external_resource_url'] ?? ''));

        $expiresAt = null;
        if (!empty($arr['date_of_expiration'])) {
            try {
                $dt = new DateTimeImmutable((string)$arr['date_of_expiration']);
                $expiresAt = $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $expiresAt = null;
            }
        }

        return [
            'mp_payment_id'      => isset($arr['id']) ? (string)$arr['id'] : null,
            'api_engine'         => 'payments',
            'ambiente'           => $ambiente,
            'external_reference' => isset($arr['external_reference']) ? (string)$arr['external_reference'] : null,
            'payment_method_id'  => isset($arr['payment_method_id']) ? (string)$arr['payment_method_id'] : null,
            'payment_type_id'    => isset($arr['payment_type_id']) ? (string)$arr['payment_type_id'] : null,
            'installments'       => isset($arr['installments']) ? (int)$arr['installments'] : 1,
            'mp_status'          => isset($arr['status']) ? (string)$arr['status'] : 'pending',
            'mp_status_detail'   => isset($arr['status_detail']) ? (string)$arr['status_detail'] : null,
            'qr_code'            => $qrCode !== '' ? $qrCode : null,
            'qr_code_base64'     => $qrBase64 !== '' ? $qrBase64 : null,
            'ticket_url'         => $ticketUrl !== '' ? $ticketUrl : null,
            'expires_at'         => $expiresAt,
            'raw_response'       => json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    private function normalizeOrderResponse(object $order, string $ambiente): array
    {
        $arr = $this->toArray($order);
        $payments = $arr['transactions']['payments'] ?? [];
        $firstPay = (is_array($payments) && isset($payments[0]) && is_array($payments[0])) ? $payments[0] : [];
        $pm = is_array($firstPay['payment_method'] ?? null) ? $firstPay['payment_method'] : [];

        $qrCode = (string)($pm['qr_code'] ?? '');
        $qrBase64 = (string)($pm['qr_code_base64'] ?? '');
        $ticketUrl = (string)($pm['ticket_url'] ?? ($arr['checkout_url'] ?? ''));

        $expiresAt = null;
        $expRaw = (string)($firstPay['date_of_expiration'] ?? ($firstPay['expiration_time'] ?? ($arr['expiration_time'] ?? '')));
        if ($expRaw !== '') {
            try {
                if (str_starts_with($expRaw, 'P')) {
                    $dt = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))
                        ->add(new DateInterval($expRaw));
                } else {
                    $dt = (new DateTimeImmutable($expRaw))
                        ->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                }
                $expiresAt = $dt->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $expiresAt = null;
            }
        }

        $mpStatus = (string)($firstPay['status'] ?? ($arr['status'] ?? 'pending'));
        $mpStatusDetail = isset($firstPay['status_detail'])
            ? (string)$firstPay['status_detail']
            : (isset($arr['status_detail']) ? (string)$arr['status_detail'] : null);

        return [
            'mp_payment_id'      => isset($arr['id']) ? (string)$arr['id'] : null,
            'api_engine'         => 'orders',
            'ambiente'           => $ambiente,
            'external_reference' => isset($arr['external_reference']) ? (string)$arr['external_reference'] : null,
            'payment_method_id'  => isset($pm['id']) ? (string)$pm['id'] : null,
            'payment_type_id'    => isset($pm['type']) ? (string)$pm['type'] : null,
            'installments'       => isset($pm['installments']) ? (int)$pm['installments'] : 1,
            'mp_status'          => $mpStatus,
            'mp_status_detail'   => $mpStatusDetail,
            'qr_code'            => $qrCode !== '' ? $qrCode : null,
            'qr_code_base64'     => $qrBase64 !== '' ? $qrBase64 : null,
            'ticket_url'         => $ticketUrl !== '' ? $ticketUrl : null,
            'expires_at'         => $expiresAt,
            'raw_response'       => json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    private function formatApiException(MPApiException $e, ?array $creds = null): string
    {
        $status = $e->getStatusCode();
        $content = $e->getApiResponse()?->getContent();
        $detail = '';
        $causeCode = null;
        if (is_array($content)) {
            $detail = (string)($content['message'] ?? '');
            if (!empty($content['cause'][0]['code'])) {
                $causeCode = (string)$content['cause'][0]['code'];
            }
            if (!empty($content['cause'][0]['description'])) {
                $desc = (string)$content['cause'][0]['description'];
                if (strcasecmp($desc, $detail) !== 0) {
                    $detail .= ($detail !== '' ? ' — ' : '') . $desc;
                }
            }
            // Formato Orders API v1: { "errors": [{ "code": "...", "message": "...", "details": [...] }] }
            if (!empty($content['errors']) && is_array($content['errors'])) {
                $parts = [];
                foreach ($content['errors'] as $err) {
                    if (!is_array($err)) {
                        continue;
                    }
                    $code = (string)($err['code'] ?? '');
                    if ($causeCode === null && $code !== '') {
                        $causeCode = $code;
                    }
                    $msg = (string)($err['message'] ?? '');
                    $extra = (!empty($err['details']) && is_array($err['details']))
                        ? ' (' . implode('; ', array_map('strval', $err['details'])) . ')'
                        : '';
                    $line = trim(($code !== '' ? "[{$code}] " : '') . $msg . $extra);
                    if ($line !== '') {
                        $parts[] = $line;
                    }
                }
                if (!empty($parts)) {
                    $detail = implode(' | ', $parts);
                }
            }
        } elseif (is_string($content)) {
            $detail = $content;
        }

        $base = 'Erro na API Mercado Pago (HTTP ' . $status
            . ($causeCode !== null ? ' / código ' . $causeCode : '')
            . ')' . ($detail !== '' ? ': ' . $detail : '.');

        if ($status === 401 && stripos($detail, 'live credentials') !== false) {
            $pkPref = $creds ? self::extractKeyPrefix((string)($creds['public_key'] ?? '')) : '?';
            $atPref = $creds ? self::extractKeyPrefix((string)($creds['access_token'] ?? '')) : '?';
            $amb = $creds ? (string)($creds['ambiente'] ?? '?') : '?';
            $base .= " [Diagnóstico: Ambiente={$amb}, PublicKey={$pkPref}..., AccessToken={$atPref}...]. "
                . 'Acesse Config. Mercado Pago e clique em "Testar Conexão & Diagnosticar Credenciais" para validar as permissões das chaves.';
        }

        return $base;
    }

    private static function extractKeyPrefix(string $key): string
    {
        $key = trim($key);
        if (str_starts_with($key, 'APP_USR-')) {
            return 'APP_USR-';
        }
        if (str_starts_with($key, 'TEST-')) {
            return 'TEST-';
        }
        return $key !== '' ? substr($key, 0, 8) : '';
    }

    private function toArray(mixed $obj): array
    {
        $json = json_encode($obj);
        if ($json === false) {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
}
