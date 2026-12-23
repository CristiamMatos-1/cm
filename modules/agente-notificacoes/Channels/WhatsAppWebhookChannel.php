<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Channels;

use Config\Env;

/**
 * Adaptador pronto para disparo via Webhook de mensagens (WhatsApp / API externa como Evolution API, Z-API, etc.).
 */
class WhatsAppWebhookChannel implements NotificationChannelInterface
{
    private bool $enabled;
    private string $webhookUrl;
    private string $token;

    public function __construct()
    {
        $this->enabled    = Env::bool('WHATSAPP_WEBHOOK_ENABLED', false);
        $this->webhookUrl = trim((string)Env::get('WHATSAPP_WEBHOOK_URL', ''));
        $this->token      = trim((string)Env::get('WHATSAPP_WEBHOOK_TOKEN', ''));
    }

    public function name(): string
    {
        return 'whatsapp';
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->webhookUrl !== '' && preg_match('#^https?://#i', $this->webhookUrl) === 1;
    }

    public function send(array $payload): array
    {
        if (!$this->isEnabled()) {
            return ['ok' => false, 'error' => 'Webhook WhatsApp desabilitado no .env.'];
        }

        $phone = preg_replace('/\D/', '', (string)($payload['to'] ?? ''));
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Telefone/WhatsApp do destinatário não informado.'];
        }
        if (strlen($phone) <= 11 && strpos($phone, '55') !== 0) {
            $phone = '55' . $phone;
        }

        $body = json_encode([
            'phone'   => $phone,
            'name'    => (string)($payload['name'] ?? ''),
            'subject' => (string)($payload['subject'] ?? ''),
            'message' => (string)($payload['text'] ?? strip_tags((string)($payload['html'] ?? ''))),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($this->token !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        $ch = curl_init($this->webhookUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $body,
        ]);

        $resp = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($resp === false || $status < 200 || $status >= 300) {
            return ['ok' => false, 'error' => $err !== '' ? $err : "Webhook retornou HTTP {$status}"];
        }

        return ['ok' => true, 'error' => null];
    }
}
