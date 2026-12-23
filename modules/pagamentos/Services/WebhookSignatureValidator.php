<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Services;

/**
 * Validador criptográfico oficial da assinatura x-signature dos Webhooks do Mercado Pago.
 *
 * Especificação oficial Mercado Pago Developers:
 * - Header x-signature: "ts=<timestamp>,v1=<hmac_sha256_hex>"
 * - Header x-request-id: "<uuid>"
 * - Query param data.id: identificador do recurso (convertido para lowercase se alfanumérico)
 * - Manifest: "id:<data.id>;request-id:<x-request-id>;ts:<ts>;" (omitindo campos ausentes)
 * - Assinatura esperada: HMAC-SHA256(manifest, webhook_secret) comparado em tempo constante.
 */
final class WebhookSignatureValidator
{
    /**
     * Valida a assinatura HMAC-SHA256 de uma requisição Webhook do Mercado Pago.
     *
     * @param array<string, string> $headers Cabeçalhos HTTP recebidos
     * @param string $dataId Valor de data.id extraído da query string (ou payload)
     * @param string $webhookSecret Assinatura secreta configurada pelo Superadministrador
     * @param int|null $maxToleranceSeconds Janela máxima opcional contra replay (null desativa checagem de relógio)
     * @return array{valid: bool, reason: string, ts: string, v1: string, request_id: string, manifest: string}
     */
    public static function validate(
        array $headers,
        string $dataId,
        string $webhookSecret,
        ?int $maxToleranceSeconds = null
    ): array {
        $normalized = [];
        foreach ($headers as $k => $v) {
            $normalized[strtolower(trim((string)$k))] = trim((string)$v);
        }

        $xSignature = $normalized['x-signature'] ?? '';
        $xRequestId = $normalized['x-request-id'] ?? '';

        if (trim($webhookSecret) === '') {
            return [
                'valid'      => false,
                'reason'     => 'Webhook Secret não configurado pelo Superadministrador.',
                'ts'         => '',
                'v1'         => '',
                'request_id' => $xRequestId,
                'manifest'   => '',
            ];
        }

        if ($xSignature === '') {
            return [
                'valid'      => false,
                'reason'     => 'Cabeçalho x-signature ausente.',
                'ts'         => '',
                'v1'         => '',
                'request_id' => $xRequestId,
                'manifest'   => '',
            ];
        }

        $ts = '';
        $v1 = '';
        foreach (explode(',', $xSignature) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            $key = strtolower(trim($kv[0]));
            $val = trim($kv[1]);
            if ($key === 'ts') {
                $ts = $val;
            } elseif ($key === 'v1') {
                $v1 = strtolower($val);
            }
        }

        if ($ts === '' || $v1 === '' || !ctype_digit($ts) || !preg_match('/^[a-f0-9]{64}$/', $v1)) {
            return [
                'valid'      => false,
                'reason'     => 'Formato do cabeçalho x-signature inválido.',
                'ts'         => $ts,
                'v1'         => $v1,
                'request_id' => $xRequestId,
                'manifest'   => '',
            ];
        }

        if ($maxToleranceSeconds !== null && $maxToleranceSeconds > 0) {
            $tsInt = (int)$ts;
            // Mercado Pago pode enviar ts em segundos ou milissegundos
            if ($tsInt > 9999999999) {
                $tsInt = (int)floor($tsInt / 1000);
            }
            if (abs(time() - $tsInt) > $maxToleranceSeconds) {
                return [
                    'valid'      => false,
                    'reason'     => 'Timestamp do webhook fora da janela de tolerância permitida.',
                    'ts'         => $ts,
                    'v1'         => $v1,
                    'request_id' => $xRequestId,
                    'manifest'   => '',
                ];
            }
        }

        $manifestParts = [];
        $cleanDataId = trim($dataId);
        if ($cleanDataId !== '') {
            // Regra oficial: se data.id for alfanumérico, deve estar em letras minúsculas
            if (ctype_alnum($cleanDataId)) {
                $cleanDataId = strtolower($cleanDataId);
            }
            $manifestParts[] = 'id:' . $cleanDataId . ';';
        }
        if ($xRequestId !== '') {
            $manifestParts[] = 'request-id:' . $xRequestId . ';';
        }
        $manifestParts[] = 'ts:' . $ts . ';';

        $manifest = implode('', $manifestParts);
        $expected = hash_hmac('sha256', $manifest, trim($webhookSecret));
        $valid = hash_equals($expected, $v1);

        return [
            'valid'      => $valid,
            'reason'     => $valid ? 'Assinatura válida.' : 'Assinatura HMAC-SHA256 divergente.',
            'ts'         => $ts,
            'v1'         => $v1,
            'request_id' => $xRequestId,
            'manifest'   => $manifest,
        ];
    }

    /**
     * Extrai data.id da query string bruta (contornando a conversão automática de "." para "_" do $_GET no PHP).
     *
     * @param string $rawQueryString $_SERVER['QUERY_STRING']
     * @param array<string, mixed> $queryParams $_GET
     * @param array<string, mixed>|null $payload Corpo JSON decodificado (fallback)
     */
    public static function extractDataId(string $rawQueryString, array $queryParams = [], ?array $payload = null): string
    {
        if ($rawQueryString !== '') {
            foreach (explode('&', $rawQueryString) as $pair) {
                if ($pair === '') {
                    continue;
                }
                $kv = explode('=', $pair, 2);
                $rawKey = urldecode($kv[0]);
                if ($rawKey === 'data.id' || $rawKey === 'id') {
                    $val = isset($kv[1]) ? trim(urldecode($kv[1])) : '';
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        }

        if (!empty($queryParams['data_id'])) {
            return trim((string)$queryParams['data_id']);
        }
        if (isset($queryParams['data']) && is_array($queryParams['data']) && !empty($queryParams['data']['id'])) {
            return trim((string)$queryParams['data']['id']);
        }
        if (!empty($queryParams['id'])) {
            return trim((string)$queryParams['id']);
        }
        if (is_array($payload) && isset($payload['data']['id'])) {
            return trim((string)$payload['data']['id']);
        }

        return '';
    }
}
