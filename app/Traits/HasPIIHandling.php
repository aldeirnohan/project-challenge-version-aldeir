<?php

namespace App\Traits;

use App\Utils\PIIRedactor;
use Illuminate\Support\Facades\Log;

trait HasPIIHandling
{
    /**
     * Keys that contain PII data and should be redacted in logs
     */
    protected array $piiKeys = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'cpf',
        'cnpj',
        'address',
    ];

    /**
     * Redact PII from data array for safe logging
     */
    protected function redactForLogging(array $data): array
    {
        return PIIRedactor::redactByKeys($data, $this->piiKeys);
    }

    /**
     * Log data with PII redacted
     */
    protected function logWithPIIRedaction(string $message, array $data, string $level = 'info'): void
    {
        $safeData = $this->redactForLogging($data);

        Log::{$level}($message, $safeData);
    }

    /**
     * Set custom PII keys for redaction
     */
    protected function setPIIKeys(array $keys): void
    {
        $this->piiKeys = $keys;
    }

    /**
     * Add additional PII keys to the default list
     */
    protected function addPIIKeys(array $keys): void
    {
        $this->piiKeys = array_unique(array_merge($this->piiKeys, $keys));
    }
}
