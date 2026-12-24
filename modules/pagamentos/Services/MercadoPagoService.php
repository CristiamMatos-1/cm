<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Services;

use Config\Env;
use DateTimeImmutable;
use DateTimeZone;
use MercadoPago\Client\Common\RequestOptions;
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
 * - Credenciais carregadas descriptografadas apenas em memória a partir de mp_configuracoes.
 * - Cabeçalho X-Idempotency-Key único e obrigatório em todas as requisições de criação de pagamento.
 * - Cartão de crédito aceita exclusivamente token gerado no browser pelo SDK JS v2 / Payment Brick (PCI).
 * - Pix via /v1/payments (payment_method_id: 'pix') com data de expiração e retorno de qr_code + qr_code_base64.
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
     * 4. Permissão efetiva na API /v1/payments via GET /v1/payments/search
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
                $warnings[] = 'ATENÇÃO (Causa do erro 401 "Unauthorized use of live credentials"): o Access Token salvo (APP_USR-) pertence à sua CONTA REAL, não a uma Conta de Teste nem a uma chave TEST-. Em conta real: (a) cartões de teste como APRO sempre retornam HTTP 401; (b) para usar APP_USR- real em produção, ative as Credenciais de Produção no Mercado Pago Developers (produto Checkout Transparente) e selecione o ambiente "Produção". Para testar com cartões fictícios (APRO), crie uma Conta de Teste Vendedor no Mercado Pago Developers ou use credenciais da aba "Credenciais de teste".';
            } elseif ($isTestUser && $ambiente === 'production') {
                $warnings[] = 'O Access Token salvo pertence a uma Conta de Teste, mas o painel está marcado como "Produção".';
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
                'detail' => count($ids) . ' meios (Pix: ' . (in_array('pix', $ids, true) ? 'Sim' : 'Não') . ')',
            ];
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }

        // 4. Escopo de leitura da API /v1/payments (/v1/payments/search)
        $paymentsApiOk = false;
        try {
            $payClient = new PaymentClient();
            $payClient->search(new MPSearchRequest(1, 0), $this->buildRequestOptions($creds['access_token']));
            $paymentsApiOk = true;
            $checks[] = [
                'item'   => 'Permissão API Pagamentos (/v1/payments/search)',
                'ok'     => true,
                'detail' => 'Token autenticado na API de Pagamentos.',
            ];
        } catch (MPApiException $e) {
            $errMsg = $this->formatApiException($e, $creds);
            $warnings[] = 'Falha no escopo /v1/payments: ' . $errMsg;
            $checks[] = [
                'item'   => 'Permissão API Pagamentos (/v1/payments/search)',
                'ok'     => false,
                'detail' => $errMsg,
            ];
        }

        return [
            'ok'              => true,
            'ambiente'        => $ambiente,
            'pk_prefix'       => $pkPrefix,
            'at_prefix'       => $atPrefix,
            'account'         => $accountInfo,
            'total_methods'   => count($ids),
            'has_pix'         => in_array('pix', $ids, true),
            'has_cards'       => count(array_intersect(['visa', 'master', 'elo', 'amex'], $ids)) > 0,
            'has_ticket'      => count(array_intersect(['bolbradesco', 'pec'], $ids)) > 0,
            'payments_api_ok' => $paymentsApiOk,
            'checks'          => $checks,
            'warnings'        => $warnings,
            'message'         => empty($warnings)
                ? 'Conexão validada com sucesso (' . count($ids) . ' meios disponíveis · conta #' . ($accountInfo['user_id'] ?? '-') . ').'
                : 'Conexão estabelecida com alertas importantes — verifique o diagnóstico abaixo.',
        ];
    }

    /**
     * Cria um pagamento Pix oficial via POST /v1/payments com X-Idempotency-Key obrigatório.
     */
    public function createPixPayment(array $params, string $idempotencyKey): array
    {
        $creds = $this->requireConfiguredCredentials();
        $this->configureSdk($creds);

        $expMinutes = max(5, (int)($params['expiration_minutes'] ?? $creds['pix_expiration_minutes'] ?? 30));
        $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))
            ->modify('+' . $expMinutes . ' minutes');

        $payer = $this->buildPayerPayload($params['payer'] ?? []);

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

        return $this->executePaymentCreate($request, $creds, $idempotencyKey);
    }

    /**
     * Processa pagamento com Cartão de Crédito utilizando exclusivamente o token PCI gerado no frontend.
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

        $request = [
            'transaction_amount' => round((float)$params['amount'], 2),
            'token'              => $token,
            'description'        => mb_substr((string)$params['description'], 0, 250),
            'installments'       => max(1, min(24, (int)($params['installments'] ?? 1))),
            'payment_method_id'  => $paymentMethodId,
            'external_reference' => (string)$params['external_reference'],
            'payer'              => $this->buildPayerPayload($params['payer'] ?? []),
        ];

        if (!empty($params['issuer_id'])) {
            $request['issuer_id'] = (int)$params['issuer_id'];
        }

        $notificationUrl = $this->resolveNotificationUrl();
        if ($notificationUrl !== null) {
            $request['notification_url'] = $notificationUrl;
        }

        return $this->executePaymentCreate($request, $creds, $idempotencyKey);
    }

    /**
     * Processa outros meios habilitados para Transferência / Boleto / PEC via /v1/payments.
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

        return $this->executePaymentCreate($request, $creds, $idempotencyKey);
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
     * Consulta autoritativa de um pagamento diretamente na API do Mercado Pago (GET /v1/payments/{id}).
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

    private function executePaymentCreate(array $request, array $creds, string $idempotencyKey): array
    {
        if (trim($idempotencyKey) === '') {
            throw new RuntimeException('Cabeçalho X-Idempotency-Key obrigatório ausente.');
        }

        try {
            $client = new PaymentClient();
            $options = $this->buildRequestOptions((string)$creds['access_token'], $idempotencyKey);
            $payment = $client->create($request, $options);
            return $this->normalizePaymentResponse($payment, (string)$creds['ambiente']);
        } catch (MPApiException $e) {
            throw new RuntimeException($this->formatApiException($e, $creds), 0, $e);
        }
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
            $payer['address'] = [
                'zip_code'      => preg_replace('/\D+/', '', (string)($address['zip_code'] ?? '01310100')) ?: '01310100',
                'street_name'   => trim((string)($address['street_name'] ?? 'Av. Paulista')) ?: 'Av. Paulista',
                'street_number' => trim((string)($address['street_number'] ?? '1000')) ?: '1000',
                'neighborhood'  => trim((string)($address['neighborhood'] ?? 'Centro')) ?: 'Centro',
                'city'          => trim((string)($address['city'] ?? 'São Paulo')) ?: 'São Paulo',
                'federal_unit'  => strtoupper(substr(trim((string)($address['federal_unit'] ?? 'SP')), 0, 2)) ?: 'SP',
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
                . 'O Mercado Pago recusou o uso deste Access Token em /v1/payments. Acesse Config. Mercado Pago e clique em "Testar Conexão & Diagnosticar Credenciais" para ver se a conta proprietária do token é Real ou de Teste e se as Credenciais de Produção estão ativadas para Checkout Transparente.';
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
