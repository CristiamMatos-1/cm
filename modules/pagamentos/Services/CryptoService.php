<?php
declare(strict_types=1);

namespace Modules\Pagamentos\Services;

use Config\Env;
use RuntimeException;

/**
 * Serviço criptográfico para proteção em repouso (AES-256-GCM) de credenciais
 * do Mercado Pago (Access Token e Webhook Secret), mascaramento seguro e geração
 * de chaves de idempotência UUID v4.
 */
final class CryptoService
{
    private const CIPHER = 'aes-256-gcm';
    private const VERSION_PREFIX = 'v1:';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    private string $key;
    private bool $explicitKey;

    public function __construct(?string $overrideKey = null)
    {
        $configured = $overrideKey !== null ? trim($overrideKey) : trim((string)Env::get('APP_ENCRYPTION_KEY', ''));

        if ($configured !== '') {
            $this->key = self::normalizeKey($configured);
            $this->explicitKey = true;
            return;
        }

        // Derivação determinística de contingência vinculada ao ambiente para não bloquear o primeiro boot
        // (o painel Superadmin exibe alerta recomendando definir APP_ENCRYPTION_KEY no .env).
        $seed = implode('|', [
            (string)Env::get('DB_HOST', 'localhost'),
            (string)Env::get('DB_NAME', 'cm_itsm'),
            (string)Env::get('DB_USER', 'root'),
            (string)Env::get('DB_PASSWORD', ''),
            defined('ROOT_PATH') ? ROOT_PATH : __DIR__,
            'mp-cred-v1',
        ]);
        $this->key = hash('sha256', $seed, true);
        $this->explicitKey = false;
    }

    public function hasExplicitKey(): bool
    {
        return $this->explicitKey;
    }

    /**
     * Criptografa um segredo em texto puro utilizando AES-256-GCM com IV aleatório.
     */
    public function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }

        if (!function_exists('openssl_encrypt')) {
            throw new RuntimeException('Extensão OpenSSL não disponível para criptografar credenciais.');
        }

        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Falha ao criptografar credencial com AES-256-GCM.');
        }

        return self::VERSION_PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    /**
     * Descriptografa um segredo previamente salvo com AES-256-GCM.
     */
    public function decrypt(?string $encoded): string
    {
        if ($encoded === null || trim($encoded) === '') {
            return '';
        }

        if (!str_starts_with($encoded, self::VERSION_PREFIX)) {
            throw new RuntimeException('Formato de credencial criptografada inválido.');
        }

        $raw = base64_decode(substr($encoded, strlen(self::VERSION_PREFIX)), true);
        if ($raw === false || strlen($raw) <= (self::IV_LENGTH + self::TAG_LENGTH)) {
            throw new RuntimeException('Payload criptografado corrompido ou truncado.');
        }

        $iv = substr($raw, 0, self::IV_LENGTH);
        $tag = substr($raw, self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($raw, self::IV_LENGTH + self::TAG_LENGTH);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Falha ao descriptografar credencial (verifique APP_ENCRYPTION_KEY no .env).');
        }

        return $plaintext;
    }

    /**
     * Mascara chaves sensíveis para exibição segura no frontend (ex.: APP_USR-****1234).
     */
    public static function maskSecret(?string $secret): string
    {
        $secret = trim((string)$secret);
        if ($secret === '') {
            return '';
        }

        $suffix = strlen($secret) >= 4 ? substr($secret, -4) : str_repeat('*', strlen($secret));

        if (str_starts_with($secret, 'APP_USR-')) {
            return 'APP_USR-****' . $suffix;
        }
        if (str_starts_with($secret, 'TEST-')) {
            return 'TEST-****' . $suffix;
        }

        return '****' . $suffix;
    }

    /**
     * Gera um UUID v4 criptograficamente seguro para o cabeçalho X-Idempotency-Key.
     */
    public static function generateUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private static function normalizeKey(string $rawKey): string
    {
        if (str_starts_with($rawKey, 'base64:')) {
            $decoded = base64_decode(substr($rawKey, 7), true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
            if ($decoded !== false && $decoded !== '') {
                return hash('sha256', $decoded, true);
            }
        }

        if (preg_match('/^[a-f0-9]{64}$/i', $rawKey)) {
            $bin = hex2bin($rawKey);
            if ($bin !== false && strlen($bin) === 32) {
                return $bin;
            }
        }

        return hash('sha256', $rawKey, true);
    }
}
