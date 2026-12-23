<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Channels;

use app\Helpers\MailHelper;

class EmailChannel implements NotificationChannelInterface
{
    public function name(): string
    {
        return 'email';
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function send(array $payload): array
    {
        $to = trim((string)($payload['to'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'E-mail de destinatário ausente ou inválido.'];
        }

        $ok = MailHelper::enviarEmail(
            $to,
            (string)($payload['name'] ?? 'Cliente'),
            (string)($payload['subject'] ?? 'Aviso do Sistema'),
            (string)($payload['html'] ?? '')
        );

        return ['ok' => $ok, 'error' => $ok ? null : 'Falha no envio SMTP/PHPMailer.'];
    }
}
