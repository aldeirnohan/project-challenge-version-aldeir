<?php

namespace App\Utils;

class PIIRedactor
{
    /**
     * Padrões de dados sensíveis (PII - Personally Identifiable Information)
     */
    private const PATTERNS = [
        'email' => '/(?<=[^@\s])[^@]*(?=@)|@[^.]*/',
        'phone' => '/(\d{2})(\d{4,5})(\d{4})/',
        'cpf' => '/(\d{3})\.(\d{3})\.(\d{3})-(\d{2})/',
        'cnpj' => '/(\d{2})\.(\d{3})\.(\d{3})\/(\d{4})-(\d{2})/',
        'credit_card' => '/\d{4}[\s-]?\d{4}[\s-]?\d{4}[\s-]?\d{4}/',
    ];

    /**
     * Mascara dados sensíveis em um array
     *
     * @param array $data
     * @return array
     */
    public static function redact(array $data): array
    {
        $sensitive_keys = [
            'email', 'phone', 'cellphone', 'cpf', 'cnpj',
            'password', 'token', 'secret', 'card_number', 'credit_card',
            'birth_date', 'address', 'name', 'full_name'
        ];

        return array_map(function ($value) use ($sensitive_keys) {
            if (is_array($value)) {
                return self::redact($value);
            }

            if (!is_string($value)) {
                return $value;
            }

            // Verifica email
            if (self::isEmail($value)) {
                return self::redactEmail($value);
            }

            // Verifica telefone
            if (self::isPhone($value)) {
                return self::redactPhone($value);
            }

            // Verifica CPF
            if (self::isCPF($value)) {
                return self::redactCPF($value);
            }

            // Verifica CNPJ
            if (self::isCNPJ($value)) {
                return self::redactCNPJ($value);
            }

            return $value;
        }, $data);
    }

    /**
     * Mascara dados sensíveis em um array pela chave
     *
     * @param array $data
     * @param array $keys_to_redact
     * @return array
     */
    public static function redactByKeys(array $data, array $keys_to_redact = []): array
    {
        $default_keys = [
            'email', 'phone', 'cellphone', 'cpf', 'cnpj',
            'password', 'token', 'secret', 'card_number', 'credit_card',
            'birth_date', 'address', 'name', 'full_name'
        ];

        $sensitive_keys = array_merge($default_keys, $keys_to_redact);

        foreach ($data as $key => &$value) {
            if (self::isSensitiveKey($key, $sensitive_keys)) {
                if (is_string($value)) {
                    $value = self::maskByKey($key, $value);
                } elseif (is_array($value)) {
                    $value = self::redactByKeys($value, $keys_to_redact);
                }
            } elseif (is_array($value)) {
                $value = self::redactByKeys($value, $keys_to_redact);
            }
        }

        return $data;
    }

    /**
     * Verifica se a chave contém um padrão sensível
     */
    private static function isSensitiveKey(string $key, array $sensitive_keys): bool
    {
        $key_lower = strtolower($key);

        // Exact match against all sensitive keys
        foreach ($sensitive_keys as $sensitive) {
            if ($key_lower === strtolower($sensitive)) {
                return true;
            }
        }

        // Partial match only for clearly PII-specific patterns
        $partial_patterns = ['email', 'phone', 'cellphone', 'cpf', 'cnpj', 'password', 'token', 'secret', 'credit_card'];
        foreach ($partial_patterns as $pattern) {
            if (str_contains($key_lower, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mascara uma string genérica
     */
    private static function maskByKey(string $key, string $value): string
    {
        $key_lower = strtolower($key);

        if (str_contains($key_lower, 'email') && self::isEmail($value)) {
            return self::redactEmail($value);
        }

        if ((str_contains($key_lower, 'phone') || str_contains($key_lower, 'cellphone')) && self::isPhone($value)) {
            return self::redactPhone($value);
        }

        if ($key_lower === 'cpf' && self::isCPF($value)) {
            return self::redactCPF($value);
        }

        if ($key_lower === 'cnpj' && self::isCNPJ($value)) {
            return self::redactCNPJ($value);
        }

        return self::maskString($value);
    }

    private static function maskString(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (strlen($value) <= 4) {
            return '***';
        }

        return substr($value, 0, 2) . str_repeat('*', strlen($value) - 4) . substr($value, -2);
    }

    /**
     * Verifica se é email
     */
    private static function isEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Mascara email: usuario@em**il.com
     */
    private static function redactEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);
        $local_masked = substr($local, 0, 2) . str_repeat('*', max(0, strlen($local) - 4)) . substr($local, -2);
        return $local_masked . '@' . substr($domain, 0, 2) . str_repeat('*', strlen($domain) - 4) . substr($domain, -2);
    }

    /**
     * Verifica se é telefone (10-11 dígitos)
     */
    private static function isPhone(string $value): bool
    {
        $cleaned = preg_replace('/\D/', '', $value);
        return strlen($cleaned) >= 10 && strlen($cleaned) <= 11;
    }

    /**
     * Mascara telefone: 119****5678
     */
    private static function redactPhone(string $phone): string
    {
        $cleaned = preg_replace('/\D/', '', $phone);
        if (strlen($cleaned) < 4) {
            return '****';
        }
        return substr($cleaned, 0, 2) . str_repeat('*', strlen($cleaned) - 4) . substr($cleaned, -4);
    }

    /**
     * Verifica se é CPF (formato: XXX.XXX.XXX-XX)
     */
    private static function isCPF(string $value): bool
    {
        return preg_match('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/', $value) === 1;
    }

    /**
     * Mascara CPF: XXX.XXX.***-**
     */
    private static function redactCPF(string $cpf): string
    {
        return substr($cpf, 0, 8) . '***-**';
    }

    /**
     * Verifica se é CNPJ (formato: XX.XXX.XXX/XXXX-XX)
     */
    private static function isCNPJ(string $value): bool
    {
        return preg_match('/^\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}$/', $value) === 1;
    }

    /**
     * Mascara CNPJ: XX.XXX.XXX/****-**
     */
    private static function redactCNPJ(string $cnpj): string
    {
        return substr($cnpj, 0, 12) . '****' . substr($cnpj, 16);
    }
}
