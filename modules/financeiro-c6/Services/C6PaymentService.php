<?php
declare(strict_types=1);

namespace Modules\FinanceiroC6\Services;

use Config\Env;
use RuntimeException;

/**
 * Camada de integração com a API Pix/Cobranças do Banco C6 via cURL nativo
 * com autenticação OAuth2 (client_credentials) e certificado digital mTLS.
 */
class C6PaymentService
{
    private string $apiBaseUrl;
    private string $tokenUrl;
    private string $clientId;
    private string $clientSecret;
    private string $certPath;
    private string $keyPath;
    private string $keyPassphrase;
    private string $pixKey;
    private string $webhookSecret;

    private ?string $accessToken = null;
    private int $tokenExpiresAt = 0;

    public function __construct()
    {
        $this->apiBaseUrl    = rtrim((string)Env::get('C6_API_BASE_URL', 'https://baas-api-sandbox.c6bank.info'), '/');
        $this->tokenUrl      = (string)Env::get('C6_TOKEN_URL', $this->apiBaseUrl . '/v1/auth');
        $this->clientId      = (string)Env::get('C6_CLIENT_ID', '');
        $this->clientSecret  = (string)Env::get('C6_CLIENT_SECRET', '');
        $this->certPath      = $this->resolveCertPath((string)Env::get('C6_CERT_PATH', ''));
        $this->keyPath       = $this->resolveCertPath((string)Env::get('C6_KEY_PATH', ''));
        $this->keyPassphrase = (string)Env::get('C6_KEY_PASSPHRASE', '');
        $this->pixKey        = (string)Env::get('C6_PIX_KEY', '');
        $this->webhookSecret = (string)Env::get('C6_WEBHOOK_SECRET', '');
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== ''
            && $this->clientSecret !== ''
            && $this->pixKey !== ''
            && $this->certPath !== '' && is_file($this->certPath)
            && $this->keyPath !== '' && is_file($this->keyPath);
    }

    /**
     * Obtém Bearer Token OAuth2 usando mTLS (CURLOPT_SSLCERT + CURLOPT_SSLKEY).
     */
    public function getAccessToken(): string
    {
        if ($this->accessToken !== null && time() < ($this->tokenExpiresAt - 30)) {
            return $this->accessToken;
        }

        if (!$this->isConfigured()) {
            throw new RuntimeException(
                'Credenciais ou certificados mTLS do Banco C6 não configurados no .env (C6_CLIENT_ID, C6_CLIENT_SECRET, C6_PIX_KEY, C6_CERT_PATH, C6_KEY_PATH).'
            );
        }

        $payload = http_build_query([
            'grant_type'    => 'client_credentials',
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope'         => 'cob.write cob.read pix.read webhook.write webhook.read',
        ]);

        $response = $this->request(
            'POST',
            $this->tokenUrl,
            [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ],
            $payload
        );

        $data = json_decode($response['body'], true);
        if ($response['status'] < 200 || $response['status'] >= 300 || empty($data['access_token'])) {
            error_log('[C6PaymentService] Falha OAuth2 HTTP ' . $response['status'] . ': ' . $response['body']);
            throw new RuntimeException('Falha ao autenticar na API do Banco C6 (HTTP ' . $response['status'] . ').');
        }

        $this->accessToken = (string)$data['access_token'];
        $this->tokenExpiresAt = time() + (int)($data['expires_in'] ?? 300);

        return $this->accessToken;
    }

    /**
     * Cria uma cobrança Pix imediata (PUT /v1/pix/cob/{txid}) e retorna QR Code Base64 + Pix Copia e Cola.
     *
     * @param array{txid:string, valor:float, descricao:string, devedor_nome:string, devedor_doc:string, expiracao_segundos?:int} $dados
     * @return array{txid:string, pix_copia_cola:string, pix_qrcode_base64:?string, c6_loc_id:?string, raw:string}
     */
    public function criarCobrancaPix(array $dados): array
    {
        $token = $this->getAccessToken();
        $txid = preg_replace('/[^A-Za-z0-9]/', '', (string)$dados['txid']);
        $docDigits = preg_replace('/\D/', '', (string)($dados['devedor_doc'] ?? ''));

        $devedor = ['nome' => substr((string)($dados['devedor_nome'] ?? 'Cliente'), 0, 200)];
        if (strlen($docDigits) === 11) {
            $devedor['cpf'] = $docDigits;
        } elseif (strlen($docDigits) === 14) {
            $devedor['cnpj'] = $docDigits;
        }

        $body = [
            'calendario'         => ['expiracao' => (int)($dados['expiracao_segundos'] ?? 86400)],
            'devedor'            => $devedor,
            'valor'              => ['original' => number_format((float)$dados['valor'], 2, '.', '')],
            'chave'              => $this->pixKey,
            'solicitacaoPagador' => substr((string)($dados['descricao'] ?? 'Pagamento de Serviço'), 0, 140),
        ];

        $url = $this->apiBaseUrl . '/v1/pix/cob/' . rawurlencode($txid);
        $resp = $this->request(
            'PUT',
            $url,
            [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $decoded = json_decode($resp['body'], true);
        if ($resp['status'] < 200 || $resp['status'] >= 300 || !is_array($decoded)) {
            error_log('[C6PaymentService] Erro criarCobrancaPix HTTP ' . $resp['status'] . ': ' . $resp['body']);
            throw new RuntimeException('Banco C6 recusou a criação da cobrança Pix (HTTP ' . $resp['status'] . ').');
        }

        $copiaCola = (string)($decoded['pixCopiaECola'] ?? '');
        $qrBase64 = null;
        $locId = isset($decoded['loc']['id']) ? (string)$decoded['loc']['id'] : null;

        // Consulta o QR Code Base64 oficial no endpoint /loc/{id}/qrcode quando retornado pelo C6
        if ($locId !== null) {
            $qrResp = $this->request(
                'GET',
                $this->apiBaseUrl . '/v1/pix/loc/' . rawurlencode($locId) . '/qrcode',
                [
                    'Authorization: Bearer ' . $token,
                    'Accept: application/json',
                ]
            );
            $qrData = json_decode($qrResp['body'], true);
            if ($qrResp['status'] >= 200 && $qrResp['status'] < 300 && is_array($qrData)) {
                if (!empty($qrData['imagemQrcode'])) {
                    $qrBase64 = (string)$qrData['imagemQrcode'];
                }
                if ($copiaCola === '' && !empty($qrData['qrcode'])) {
                    $copiaCola = (string)$qrData['qrcode'];
                }
            }
        }

        return [
            'txid'              => $txid,
            'pix_copia_cola'    => $copiaCola,
            'pix_qrcode_base64' => $qrBase64,
            'c6_loc_id'         => $locId,
            'raw'               => $resp['body'],
        ];
    }

    /**
     * Consulta status de uma cobrança Pix na API do C6 Bank.
     */
    public function consultarCobrancaPix(string $txid): array
    {
        $token = $this->getAccessToken();
        $url = $this->apiBaseUrl . '/v1/pix/cob/' . rawurlencode($txid);
        $resp = $this->request('GET', $url, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ]);

        $decoded = json_decode($resp['body'], true);
        if ($resp['status'] < 200 || $resp['status'] >= 300 || !is_array($decoded)) {
            throw new RuntimeException('Não foi possível consultar a cobrança no C6 Bank (HTTP ' . $resp['status'] . ').');
        }
        return $decoded;
    }

    /**
     * Valida a autenticidade do webhook recebido do Banco C6 (HMAC-SHA256 ou token compartilhado via header).
     */
    public function validarWebhook(string $rawPayload, array $headers): bool
    {
        if ($this->webhookSecret === '') {
            // Se não houver segredo configurado, exige ambiente explícito ou bloqueia em produção
            return Env::get('C6_ENV', 'sandbox') !== 'production';
        }

        $normalized = [];
        foreach ($headers as $k => $v) {
            $normalized[strtolower((string)$k)] = is_array($v) ? (string)reset($v) : (string)$v;
        }

        // 1. Validação por assinatura HMAC-SHA256 (X-C6-Signature ou X-Hub-Signature-256)
        $signature = $normalized['x-c6-signature'] ?? ($normalized['x-webhook-signature'] ?? '');
        if ($signature !== '') {
            $cleanSig = preg_replace('/^sha256=/i', '', trim($signature));
            $expected = hash_hmac('sha256', $rawPayload, $this->webhookSecret);
            if (hash_equals($expected, (string)$cleanSig)) {
                return true;
            }
        }

        // 2. Validação por Token no header (X-Webhook-Token ou Authorization: Bearer ...)
        $headerToken = $normalized['x-webhook-token'] ?? '';
        if ($headerToken === '' && isset($normalized['authorization']) && stripos($normalized['authorization'], 'Bearer ') === 0) {
            $headerToken = trim(substr($normalized['authorization'], 7));
        }

        if ($headerToken !== '' && hash_equals($this->webhookSecret, $headerToken)) {
            return true;
        }

        return false;
    }

    /**
     * Executa chamada cURL configurada com certificado digital mTLS (CURLOPT_SSLCERT e CURLOPT_SSLKEY).
     *
     * @return array{status:int, body:string}
     */
    private function request(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Falha ao inicializar cliente cURL.');
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLCERT        => $this->certPath,
            CURLOPT_SSLKEY         => $this->keyPath,
        ];

        if ($this->keyPassphrase !== '') {
            $opts[CURLOPT_KEYPASSWD] = $this->keyPassphrase;
        }
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($ch, $opts);
        $responseBody = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            error_log('[C6PaymentService][cURL] ' . $curlError);
            throw new RuntimeException('Erro de comunicação mTLS com o Banco C6: ' . $curlError);
        }

        return ['status' => $httpCode, 'body' => (string)$responseBody];
    }

    private function resolveCertPath(string $path): string
    {
        if ($path === '') {
            return '';
        }
        if ($path[0] === '/' || preg_match('/^[A-Za-z]:\\\\/', $path)) {
            return $path;
        }
        return Env::rootPath($path);
    }
}
