<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Repositories;

use Config\Database;
use Modules\Pagamentos\Services\CryptoService;
use PDO;

/**
 * Repositório de configurações do Mercado Pago (armazenamento criptografado em repouso)
 * e log de auditoria das alterações realizadas exclusivamente pelo Superadministrador.
 */
final class MercadoPagoConfigRepository
{
    private PDO $db;
    private CryptoService $crypto;

    public function __construct(?PDO $db = null, ?CryptoService $crypto = null)
    {
        $this->db = $db ?? Database::connection();
        $this->crypto = $crypto ?? new CryptoService();
    }

    /**
     * Retorna apenas dados seguros para exibição no frontend/painel.
     * NUNCA retorna o Access Token ou o Webhook Secret descriptografados.
     */
    public function getSafeConfig(): array
    {
        $stmt = $this->db->query("
            SELECT
                c.id,
                c.ambiente,
                c.public_key,
                c.access_token_mask,
                (c.access_token_enc IS NOT NULL AND c.access_token_enc <> '') AS has_access_token,
                c.webhook_secret_mask,
                (c.webhook_secret_enc IS NOT NULL AND c.webhook_secret_enc <> '') AS has_webhook_secret,
                c.enable_pix,
                c.enable_credit_card,
                c.enable_bank_transfer,
                c.pix_expiration_minutes,
                c.updated_by,
                c.updated_at,
                u.nome AS updated_by_name
            FROM mp_configuracoes c
            LEFT JOIN users u ON u.id = c.updated_by
            WHERE c.id = 1
            LIMIT 1
        ");
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'ambiente'               => 'sandbox',
                'public_key'             => '',
                'access_token_mask'      => '',
                'has_access_token'       => false,
                'webhook_secret_mask'    => '',
                'has_webhook_secret'     => false,
                'enable_pix'             => true,
                'enable_credit_card'     => true,
                'enable_bank_transfer'   => false,
                'pix_expiration_minutes' => 30,
                'updated_by'             => null,
                'updated_by_name'        => null,
                'updated_at'             => null,
            ];
        }

        return [
            'ambiente'               => (string)($row['ambiente'] ?? 'sandbox'),
            'public_key'             => (string)($row['public_key'] ?? ''),
            'access_token_mask'      => (string)($row['access_token_mask'] ?? ''),
            'has_access_token'       => (bool)$row['has_access_token'],
            'webhook_secret_mask'    => (string)($row['webhook_secret_mask'] ?? ''),
            'has_webhook_secret'     => (bool)$row['has_webhook_secret'],
            'enable_pix'             => (bool)$row['enable_pix'],
            'enable_credit_card'     => (bool)$row['enable_credit_card'],
            'enable_bank_transfer'   => (bool)$row['enable_bank_transfer'],
            'pix_expiration_minutes' => max(5, (int)($row['pix_expiration_minutes'] ?? 30)),
            'updated_by'             => $row['updated_by'] !== null ? (int)$row['updated_by'] : null,
            'updated_by_name'        => $row['updated_by_name'] ?? null,
            'updated_at'             => $row['updated_at'] ?? null,
        ];
    }

    /**
     * Retorna apenas as configurações públicas necessárias para inicializar o Checkout Transparente no browser.
     * Nunca inclui segredos, máscaras de tokens ou metadados internos.
     */
    public function getPublicCheckoutConfig(): array
    {
        $safe = $this->getSafeConfig();
        $isReady = $safe['public_key'] !== '' && $safe['has_access_token']
            && ($safe['enable_pix'] || $safe['enable_credit_card'] || $safe['enable_bank_transfer']);

        return [
            'configured'             => $isReady,
            'ambiente'               => $safe['ambiente'],
            'public_key'             => $safe['public_key'],
            'enable_pix'             => $safe['enable_pix'],
            'enable_credit_card'     => $safe['enable_credit_card'],
            'enable_bank_transfer'   => $safe['enable_bank_transfer'],
            'pix_expiration_minutes' => $safe['pix_expiration_minutes'],
        ];
    }

    /**
     * Uso exclusivo interno do servidor (SDK Mercado Pago / validação de Webhook).
     * Nunca exponha o retorno deste método em views ou respostas JSON.
     */
    public function getRuntimeCredentials(): array
    {
        $stmt = $this->db->query('SELECT * FROM mp_configuracoes WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'ambiente'               => 'sandbox',
                'public_key'             => '',
                'access_token'           => '',
                'webhook_secret'         => '',
                'enable_pix'             => true,
                'enable_credit_card'     => true,
                'enable_bank_transfer'   => false,
                'pix_expiration_minutes' => 30,
            ];
        }

        return [
            'ambiente'               => (string)($row['ambiente'] ?? 'sandbox'),
            'public_key'             => (string)($row['public_key'] ?? ''),
            'access_token'           => !empty($row['access_token_enc']) ? $this->crypto->decrypt((string)$row['access_token_enc']) : '',
            'webhook_secret'         => !empty($row['webhook_secret_enc']) ? $this->crypto->decrypt((string)$row['webhook_secret_enc']) : '',
            'enable_pix'             => (bool)$row['enable_pix'],
            'enable_credit_card'     => (bool)$row['enable_credit_card'],
            'enable_bank_transfer'   => (bool)$row['enable_bank_transfer'],
            'pix_expiration_minutes' => max(5, (int)($row['pix_expiration_minutes'] ?? 30)),
        ];
    }

    /**
     * Salva configurações criptografadas em transação PDO e registra log de auditoria do Superadministrador.
     */
    public function saveConfig(int $superadminId, array $input, string $ip, string $userAgent): array
    {
        $ambiente = ($input['ambiente'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
        $publicKey = trim((string)($input['public_key'] ?? ''));
        $newAccessToken = trim((string)($input['access_token'] ?? ''));
        $newWebhookSecret = trim((string)($input['webhook_secret'] ?? ''));
        $enablePix = !empty($input['enable_pix']) ? 1 : 0;
        $enableCreditCard = !empty($input['enable_credit_card']) ? 1 : 0;
        $enableBankTransfer = !empty($input['enable_bank_transfer']) ? 1 : 0;
        $pixExpMinutes = max(5, min(1440, (int)($input['pix_expiration_minutes'] ?? 30)));

        $this->db->beginTransaction();
        try {
            $current = $this->db->query('SELECT * FROM mp_configuracoes WHERE id = 1 FOR UPDATE')->fetch();

            $accessTokenEnc = $current['access_token_enc'] ?? null;
            $accessTokenMask = $current['access_token_mask'] ?? null;
            $webhookSecretEnc = $current['webhook_secret_enc'] ?? null;
            $webhookSecretMask = $current['webhook_secret_mask'] ?? null;

            $changedFields = [];
            if (!$current || ($current['ambiente'] ?? '') !== $ambiente) {
                $changedFields[] = 'ambiente:' . $ambiente;
            }
            if (!$current || (string)($current['public_key'] ?? '') !== $publicKey) {
                $changedFields[] = 'public_key';
            }
            if ($newAccessToken !== '') {
                $accessTokenEnc = $this->crypto->encrypt($newAccessToken);
                $accessTokenMask = CryptoService::maskSecret($newAccessToken);
                $changedFields[] = 'access_token(rotacionado)';
            }
            if ($newWebhookSecret !== '') {
                $webhookSecretEnc = $this->crypto->encrypt($newWebhookSecret);
                $webhookSecretMask = CryptoService::maskSecret($newWebhookSecret);
                $changedFields[] = 'webhook_secret(rotacionado)';
            }
            if (!$current || (int)($current['enable_pix'] ?? 0) !== $enablePix) {
                $changedFields[] = 'enable_pix:' . ($enablePix ? 'on' : 'off');
            }
            if (!$current || (int)($current['enable_credit_card'] ?? 0) !== $enableCreditCard) {
                $changedFields[] = 'enable_credit_card:' . ($enableCreditCard ? 'on' : 'off');
            }
            if (!$current || (int)($current['enable_bank_transfer'] ?? 0) !== $enableBankTransfer) {
                $changedFields[] = 'enable_bank_transfer:' . ($enableBankTransfer ? 'on' : 'off');
            }
            if (!$current || (int)($current['pix_expiration_minutes'] ?? 30) !== $pixExpMinutes) {
                $changedFields[] = 'pix_expiration_minutes:' . $pixExpMinutes;
            }

            if ($current) {
                $stmt = $this->db->prepare("
                    UPDATE mp_configuracoes SET
                        ambiente = :ambiente,
                        public_key = :public_key,
                        access_token_enc = :access_token_enc,
                        access_token_mask = :access_token_mask,
                        webhook_secret_enc = :webhook_secret_enc,
                        webhook_secret_mask = :webhook_secret_mask,
                        enable_pix = :enable_pix,
                        enable_credit_card = :enable_credit_card,
                        enable_bank_transfer = :enable_bank_transfer,
                        pix_expiration_minutes = :pix_expiration_minutes,
                        updated_by = :updated_by
                    WHERE id = 1
                ");
            } else {
                $stmt = $this->db->prepare("
                    INSERT INTO mp_configuracoes (
                        id, ambiente, public_key, access_token_enc, access_token_mask,
                        webhook_secret_enc, webhook_secret_mask, enable_pix, enable_credit_card,
                        enable_bank_transfer, pix_expiration_minutes, updated_by
                    ) VALUES (
                        1, :ambiente, :public_key, :access_token_enc, :access_token_mask,
                        :webhook_secret_enc, :webhook_secret_mask, :enable_pix, :enable_credit_card,
                        :enable_bank_transfer, :pix_expiration_minutes, :updated_by
                    )
                ");
            }

            $stmt->bindValue(':ambiente', $ambiente);
            $stmt->bindValue(':public_key', $publicKey !== '' ? $publicKey : null);
            $stmt->bindValue(':access_token_enc', $accessTokenEnc);
            $stmt->bindValue(':access_token_mask', $accessTokenMask);
            $stmt->bindValue(':webhook_secret_enc', $webhookSecretEnc);
            $stmt->bindValue(':webhook_secret_mask', $webhookSecretMask);
            $stmt->bindValue(':enable_pix', $enablePix, PDO::PARAM_INT);
            $stmt->bindValue(':enable_credit_card', $enableCreditCard, PDO::PARAM_INT);
            $stmt->bindValue(':enable_bank_transfer', $enableBankTransfer, PDO::PARAM_INT);
            $stmt->bindValue(':pix_expiration_minutes', $pixExpMinutes, PDO::PARAM_INT);
            $stmt->bindValue(':updated_by', $superadminId, PDO::PARAM_INT);
            $stmt->execute();

            $this->insertAuditRow(
                $superadminId,
                'atualizar_config',
                $ambiente,
                $changedFields ?: ['sem_alteracoes_de_valor'],
                $ip,
                $userAgent
            );

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->getSafeConfig();
    }

    public function logAudit(int $superadminId, string $acao, string $ambiente, array $detalhes, string $ip, string $userAgent): void
    {
        $this->insertAuditRow($superadminId, $acao, $ambiente, $detalhes, $ip, $userAgent);
    }

    public function listAuditLogs(int $limit = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT a.*, u.nome AS superadmin_nome, u.email AS superadmin_email
            FROM mp_config_auditoria a
            LEFT JOIN users u ON u.id = a.superadmin_id
            ORDER BY a.id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function insertAuditRow(
        int $superadminId,
        string $acao,
        string $ambiente,
        array $campos,
        string $ip,
        string $userAgent
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO mp_config_auditoria (superadmin_id, acao, ambiente, campos_alterados, ip_address, user_agent)
            VALUES (:uid, :acao, :ambiente, :campos, :ip, :ua)
        ");
        $stmt->bindValue(':uid', $superadminId, PDO::PARAM_INT);
        $stmt->bindValue(':acao', substr($acao, 0, 60));
        $stmt->bindValue(':ambiente', $ambiente === 'production' ? 'production' : 'sandbox');
        $stmt->bindValue(':campos', json_encode(array_values($campos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $stmt->bindValue(':ip', substr($ip, 0, 45));
        $stmt->bindValue(':ua', substr($userAgent, 0, 500));
        $stmt->execute();
    }
}
