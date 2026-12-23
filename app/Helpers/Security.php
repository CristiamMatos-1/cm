<?php
namespace app\Helpers;

class Security {
    
    /**
     * Gera um token CSRF e salva na sessão.
     */
    public static function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Rotaciona o token CSRF (chamado após login/elevação de privilégio).
     */
    public static function rotateCsrfToken() {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    /**
     * Valida o token CSRF enviado via POST/Header.
     */
    public static function validateCsrfToken($token) {
        if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Gera hash seguro de senha priorizando Argon2id com fallback para Bcrypt (cost 12).
     */
    public static function hashPassword($password) {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash((string)$password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost'   => 4,
                'threads'     => 1,
            ]);
        }
        return password_hash((string)$password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verifica se um hash existente precisa ser atualizado para Argon2id/Bcrypt atual.
     */
    public static function passwordNeedsRehash($hash) {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_needs_rehash((string)$hash, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost'   => 4,
                'threads'     => 1,
            ]);
        }
        return password_needs_rehash((string)$hash, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Previne ataques XSS sanitizando a saída HTML.
     */
    public static function esc($string) {
        if ($string === null) return '';
        return htmlspecialchars((string)$string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Serializa dados para uso seguro dentro de blocos <script>.
     */
    public static function jsonForScript($value) {
        return json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * Remove CR/LF para prevenir Header Injection em e-mails e redirecionamentos.
     */
    public static function sanitizeHeader($value) {
        return trim(str_replace(["\r", "\n", "\0"], '', (string)$value));
    }

    /**
     * Sanitiza inputs recebidos (Remove tags indesejadas).
     */
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            foreach ($input as $key => $value) {
                $input[$key] = self::sanitizeInput($value);
            }
        } else {
            $input = trim(strip_tags((string)$input));
        }
        return $input;
    }

    /**
     * Converte um valor monetário digitado (ex: "1.234,56" ou "12,5") em float.
     */
    public static function parseMoney($value) {
        $value = trim((string)$value);
        if ($value === '') {
            return 0.0;
        }
        if (strpos($value, ',') !== false) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }
        $value = preg_replace('/[^0-9.\-]/', '', $value);
        return is_numeric($value) ? round((float)$value, 2) : 0.0;
    }
}
