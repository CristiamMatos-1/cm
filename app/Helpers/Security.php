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

    /**
     * Sanitiza HTML vindo do editor de texto rico permitindo apenas tags seguras (prevenção rigorosa de XSS).
     */
    public static function sanitizeRichHtml($html) {
        $raw = trim(str_replace("\0", '', (string)$html));
        if ($raw === '') {
            return '';
        }

        $allowedTags = [
            'p', 'br', 'div', 'strong', 'b', 'em', 'i', 'u', 's',
            'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote',
            'pre', 'code', 'hr', 'a', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span'
        ];
        $forbiddenSubtrees = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'textarea', 'button', 'svg', 'math', 'link', 'meta', 'base'];

        if (!class_exists('\DOMDocument')) {
            $tagList = '<' . implode('><', $allowedTags) . '>';
            return trim(strip_tags($raw, $tagList));
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__rich_root__">' . $raw . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__rich_root__');
        if (!$root) {
            return nl2br(self::esc(strip_tags($raw)));
        }

        $cleanNode = function (\DOMNode $node) use (&$cleanNode, $allowedTags, $forbiddenSubtrees, $dom): void {
            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                if ($child instanceof \DOMComment) {
                    $node->removeChild($child);
                    continue;
                }
                if (!($child instanceof \DOMElement)) {
                    continue;
                }
                $tag = strtolower($child->tagName);
                if (in_array($tag, $forbiddenSubtrees, true)) {
                    $node->removeChild($child);
                    continue;
                }

                $cleanNode($child);

                if (!in_array($tag, $allowedTags, true)) {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                // Remove todos os atributos exceto href seguro em <a>
                $hrefSafe = null;
                if ($tag === 'a' && $child->hasAttribute('href')) {
                    $href = trim((string)$child->getAttribute('href'));
                    if (preg_match('/^(https?:\/\/|mailto:)/i', $href)) {
                        $hrefSafe = $href;
                    }
                }
                while ($child->attributes->length > 0) {
                    $child->removeAttributeNode($child->attributes->item(0));
                }
                if ($tag === 'a' && $hrefSafe !== null) {
                    $child->setAttribute('href', $hrefSafe);
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
        };

        $cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }
        $output = trim($output);
        if (trim(strip_tags($output)) === '' && stripos($output, '<table') === false && stripos($output, '<hr') === false) {
            return '';
        }
        return $output;
    }

    /**
     * Renderiza conteúdo salvo pelo editor rico (ou texto puro legado) de forma segura contra XSS.
     */
    public static function renderRichHtml($content) {
        $text = trim((string)$content);
        if ($text === '') {
            return '';
        }
        if (preg_match('/<(p|br|div|strong|b|em|i|u|s|ul|ol|li|h[2-4]|table|pre|code|blockquote|a)\b/i', $text)) {
            return self::sanitizeRichHtml($text);
        }
        return nl2br(self::esc($text));
    }
}
