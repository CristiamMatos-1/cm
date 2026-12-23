<?php
namespace app\Helpers;

use app\Models\ConfigModel;
use Config\Env;

class MailHelper
{
    /**
     * Envia e-mail HTML responsivo via PHPMailer (SMTP autenticado via .env),
     * com fallback seguro para mail() nativo caso o Composer ainda não esteja instalado.
     */
    public static function enviarEmail(
        string $para_email,
        string $para_nome,
        string $assunto,
        string $mensagem_html,
        array $attachments = []
    ): bool {
        $para_email = Security::sanitizeHeader($para_email);
        if (!filter_var($para_email, FILTER_VALIDATE_EMAIL)) {
            error_log('[MailHelper] E-mail de destino inválido: ' . $para_email);
            return false;
        }

        $para_nome = Security::sanitizeHeader($para_nome);
        $assunto = Security::sanitizeHeader($assunto);

        $empresa = [];
        try {
            $configModel = new ConfigModel();
            $empresa = $configModel->getCompanyInfo() ?: [];
        } catch (\Throwable $e) {
            // Permite envio mesmo fora de contexto com tabela companies populada
        }

        $remetente_email = Security::sanitizeHeader(
            Env::get('SMTP_FROM_EMAIL', '') ?: ($empresa['email_contato'] ?? 'no-reply@devsolutio.com.br')
        );
        $remetente_nome = Security::sanitizeHeader(
            Env::get('SMTP_FROM_NAME', '') ?: ($empresa['razao_social'] ?? 'ITSM Pro')
        );

        $logo = !empty($empresa['logo_url'])
            ? "<img src='" . Security::esc(Env::appUrl('uploads/company/' . rawurlencode($empresa['logo_url']))) . "' alt='Logo' style='max-height:70px;'>"
            : "<h1 style='margin:0;color:#1e3a8a;font-size:22px;'>" . Security::esc($remetente_nome) . "</h1>";

        $body = "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'></head>
        <body style='margin:0;padding:20px;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;'>
            <div style='max-width:620px;margin:0 auto;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
                <div style='padding:24px;text-align:center;border-bottom:3px solid #1e3a8a;background:#f8fafc;'>
                    {$logo}
                </div>
                <div style='padding:28px 24px;color:#1f2937;line-height:1.65;font-size:15px;'>
                    <p style='margin-top:0;'>Olá, <strong>" . Security::esc($para_nome) . "</strong>!</p>
                    {$mensagem_html}
                </div>
                <div style='padding:16px 24px;background:#f9fafb;border-top:1px solid #e5e7eb;text-align:center;font-size:12px;color:#6b7280;'>
                    <p style='margin:0;'>Mensagem automática enviada por <strong>" . Security::esc($remetente_nome) . "</strong>.</p>
                </div>
            </div>
        </body></html>";

        // 1. Preferência: PHPMailer com SMTP autenticado configurado no .env
        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class) && Env::bool('SMTP_ENABLED', true) && Env::get('SMTP_HOST', '') !== '') {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->CharSet = 'UTF-8';
                $mail->isSMTP();
                $mail->Host = (string)Env::get('SMTP_HOST', '');
                $mail->Port = Env::int('SMTP_PORT', 465);
                $mail->SMTPAuth = Env::get('SMTP_USER', '') !== '';
                $mail->Username = (string)Env::get('SMTP_USER', '');
                $mail->Password = (string)Env::get('SMTP_PASS', '');

                $enc = strtolower((string)Env::get('SMTP_ENCRYPTION', 'smtps'));
                if ($enc === 'smtps' || $enc === 'ssl') {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($enc === 'tls' || $enc === 'starttls') {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }

                $mail->setFrom($remetente_email, $remetente_nome);
                $mail->addAddress($para_email, $para_nome);
                $mail->addReplyTo($remetente_email, $remetente_nome);
                $mail->isHTML(true);
                $mail->Subject = $assunto;
                $mail->Body = $body;
                $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $mensagem_html)));

                foreach ($attachments as $att) {
                    if (is_array($att) && !empty($att['content']) && !empty($att['filename'])) {
                        $mail->addStringAttachment($att['content'], $att['filename'], 'base64', $att['mime'] ?? 'application/pdf');
                    } elseif (is_string($att) && is_file($att)) {
                        $mail->addAttachment($att);
                    }
                }

                return $mail->send();
            } catch (\Throwable $e) {
                error_log('[MailHelper][PHPMailer] Erro SMTP: ' . $e->getMessage());
                return false;
            }
        }

        // 2. Fallback seguro via mail() nativo (cabeçalhos já sanitizados contra CRLF injection)
        $encodedSubject = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($remetente_nome) . "?= <{$remetente_email}>\r\n";
        $headers .= "Reply-To: {$remetente_email}\r\n";

        return @mail($para_email, $encodedSubject, $body, $headers);
    }
}
