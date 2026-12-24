<?php
declare(strict_types=1);

namespace app\Helpers;

/**
 * Validação real e formatação de CPF, CNPJ e telefones brasileiros.
 */
final class DocumentValidator
{
    public static function onlyDigits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string)$value) ?? '';
    }

    public static function isValidCpf(string $cpf): bool
    {
        $digits = self::onlyDigits($cpf);
        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($c = 0; $c < $t; $c++) {
                $sum += ((int)$digits[$c]) * (($t + 1) - $c);
            }
            $check = ((10 * $sum) % 11) % 10;
            if ((int)$digits[$t] !== $check) {
                return false;
            }
        }
        return true;
    }

    public static function isValidCnpj(string $cnpj): bool
    {
        $digits = self::onlyDigits($cnpj);
        if (strlen($digits) !== 14 || preg_match('/^(\d)\1{13}$/', $digits)) {
            return false;
        }
        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum1 = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum1 += ((int)$digits[$i]) * $weights1[$i];
        }
        $rem1 = $sum1 % 11;
        $d1 = $rem1 < 2 ? 0 : 11 - $rem1;
        if ((int)$digits[12] !== $d1) {
            return false;
        }

        $sum2 = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum2 += ((int)$digits[$i]) * $weights2[$i];
        }
        $rem2 = $sum2 % 11;
        $d2 = $rem2 < 2 ? 0 : 11 - $rem2;
        return (int)$digits[13] === $d2;
    }

    public static function isValidCpfOrCnpj(string $doc): bool
    {
        $digits = self::onlyDigits($doc);
        if (strlen($digits) === 11) {
            return self::isValidCpf($digits);
        }
        if (strlen($digits) === 14) {
            return self::isValidCnpj($digits);
        }
        return false;
    }

    public static function detectTipoPessoa(string $doc): string
    {
        return strlen(self::onlyDigits($doc)) > 11 ? 'PJ' : 'PF';
    }

    public static function formatCpfCnpj(?string $doc): string
    {
        $digits = self::onlyDigits($doc);
        if (strlen($digits) === 11) {
            return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
        }
        if (strlen($digits) === 14) {
            return substr($digits, 0, 2) . '.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3) . '/' . substr($digits, 8, 4) . '-' . substr($digits, 12, 2);
        }
        return trim((string)$doc);
    }

    public static function buildWhatsAppLink(?string $phone, string $message): string
    {
        $digits = self::onlyDigits($phone);
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) <= 11 && !str_starts_with($digits, '55')) {
            $digits = '55' . $digits;
        }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}
