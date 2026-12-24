<?php
declare(strict_types=1);

namespace app\Services;

use app\Helpers\DocumentValidator;
use app\Helpers\MailHelper;
use app\Helpers\Security;
use Config\Env;
use Modules\AgenteNotificacoes\Channels\WhatsAppWebhookChannel;
use Throwable;

/**
 * Serviço central de Espelhamento Administrativo (cristiammatos@icloud.com)
 * e Disparo Multicanal (E-mail SMTP + WhatsApp API / fallback wa.me).
 *
 * Garante que TUDO que acontece no sistema (cadastros, chamados, OS, orçamentos,
 * contratos, vendas e especialmente pagamentos confirmados) notifique automaticamente
 * o administrador em cristiammatos@icloud.com sem quebrar o fluxo caso o SMTP falhe.
 */
final class AdminMirrorNotifier
{
    public const DEFAULT_ADMIN_EMAIL = 'cristiammatos@icloud.com';

    public static function adminEmail(): string
    {
        $envEmail = trim((string)Env::get('ADMIN_MIRROR_EMAIL', self::DEFAULT_ADMIN_EMAIL));
        return filter_var($envEmail, FILTER_VALIDATE_EMAIL) ? $envEmail : self::DEFAULT_ADMIN_EMAIL;
    }

    /**
     * Envia cópia/espelho imediato para o administrador (cristiammatos@icloud.com).
     *
     * @param string $evento Título curto do evento (ex.: "Pagamento Confirmado", "Novo Cliente Cadastrado")
     * @param array<string, string> $detalhes Pares chave => valor para tabela resumo
     * @param string|null $actionUrl URL direta para abrir o registro no painel
     * @param string $actionLabel Texto do botão de ação
     * @param bool $highPriority Destaca visualmente (ex.: pagamentos confirmados)
     */
    public static function notifyAdmin(
        string $evento,
        array $detalhes = [],
        ?string $actionUrl = null,
        string $actionLabel = 'Abrir no Sistema',
        bool $highPriority = false
    ): bool {
        try {
            $badgeColor = $highPriority ? '#059669' : '#1e3a8a';
            $prefix = $highPriority ? '[PAGAMENTO / ALERTA] ' : '[DevSolutio] ';
            $subject = $prefix . $evento;

            $rows = '';
            foreach ($detalhes as $label => $val) {
                $rows .= '<tr>'
                    . '<td style="padding:8px 10px;border:1px solid #e5e7eb;background:#f8fafc;font-weight:bold;width:36%;color:#374151;">' . Security::esc((string)$label) . '</td>'
                    . '<td style="padding:8px 10px;border:1px solid #e5e7eb;color:#111827;">' . nl2br(Security::esc((string)$val)) . '</td>'
                    . '</tr>';
            }

            $html = "<div style='margin-bottom:14px;padding:10px 14px;border-radius:6px;background:{$badgeColor};color:#ffffff;font-weight:bold;font-size:14px;'>"
                . Security::esc($evento) . ' · ' . date('d/m/Y H:i:s')
                . '</div>';

            if ($rows !== '') {
                $html .= "<table style='width:100%;border-collapse:collapse;font-size:13px;margin-bottom:16px;'>{$rows}</table>";
            }

            if ($actionUrl !== null && $actionUrl !== '') {
                $html .= "<p style='margin:18px 0;'><a href='" . Security::esc($actionUrl) . "' style='display:inline-block;padding:10px 20px;background:{$badgeColor};color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>"
                    . Security::esc($actionLabel) . '</a></p>';
            }

            return MailHelper::enviarEmail(
                self::adminEmail(),
                'Cristiam Matos (Admin DevSolutio)',
                $subject,
                $html
            );
        } catch (Throwable $e) {
            error_log('[AdminMirrorNotifier] Erro ao espelhar evento "' . $evento . '": ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Dispara notificação para o cliente via E-mail SMTP + WhatsApp API (Evolution/Z-API/Cloud Webhook),
     * retornando também o link wa.me pronto como fallback imediato para o operador.
     *
     * @return array{email_sent: bool, whatsapp_sent: bool, wa_link: string}
     */
    public static function notifyClient(
        string $nome,
        string $email,
        string $telefone,
        string $assunto,
        string $htmlBody,
        string $plainText,
        array $attachments = []
    ): array {
        $emailSent = false;
        $whatsappSent = false;

        $email = trim($email);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                $emailSent = MailHelper::enviarEmail($email, $nome ?: 'Cliente', $assunto, $htmlBody, $attachments);
            } catch (Throwable $e) {
                error_log('[AdminMirrorNotifier] Erro ao enviar e-mail ao cliente: ' . $e->getMessage());
            }
        }

        $telefone = trim($telefone);
        if ($telefone !== '') {
            try {
                $wa = new WhatsAppWebhookChannel();
                if ($wa->isEnabled()) {
                    $res = $wa->send([
                        'to'      => $telefone,
                        'name'    => $nome ?: 'Cliente',
                        'subject' => $assunto,
                        'text'    => $plainText,
                        'html'    => $htmlBody,
                    ]);
                    $whatsappSent = !empty($res['ok']);
                }
            } catch (Throwable $e) {
                error_log('[AdminMirrorNotifier] Erro ao enviar WhatsApp API: ' . $e->getMessage());
            }
        }

        return [
            'email_sent'    => $emailSent,
            'whatsapp_sent' => $whatsappSent,
            'wa_link'       => DocumentValidator::buildWhatsAppLink($telefone, $plainText),
        ];
    }
}
