<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ImportStatusEnum',
    type: 'string',
    enum: ['pending', 'processing', 'completed', 'completed_with_errors', 'failed'],
    description: 'Import status values'
)]
enum ImportStatusEnum: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case COMPLETED_WITH_ERRORS = 'completed_with_errors';
    case FAILED = 'failed';

    /**
     * Get all available status values
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get readable label for the status
     */
    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendente',
            self::PROCESSING => 'Processando',
            self::COMPLETED => 'Concluída',
            self::COMPLETED_WITH_ERRORS => 'Concluída com erros',
            self::FAILED => 'Falhou',
        };
    }

    /**
     * Check if terminal state (no further transitions)
     */
    public function isTerminal(): bool
    {
        return in_array($this, [self::COMPLETED, self::COMPLETED_WITH_ERRORS, self::FAILED]);
    }
}
