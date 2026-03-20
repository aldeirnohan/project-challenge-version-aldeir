<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationStatusEnum',
    type: 'string',
    enum: ['pending', 'confirmed', 'cancelled', 'completed'],
    description: 'Reservation status values'
)]
enum ReservationStatusEnum: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';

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
            self::CONFIRMED => 'Confirmada',
            self::CANCELLED => 'Cancelada',
            self::COMPLETED => 'Completa',
        };
    }

    /**
     * Check if transition is valid
     */
    public function canTransitionTo(self $newStatus): bool
    {
        // Any status can transition to cancelled
        if ($newStatus === self::CANCELLED) {
            return true;
        }

        // Pending can transition to confirmed
        if ($this === self::PENDING && $newStatus === self::CONFIRMED) {
            return true;
        }

        // Confirmed can transition to completed or pending
        if ($this === self::CONFIRMED && in_array($newStatus, [self::COMPLETED, self::PENDING])) {
            return true;
        }

        // Can't transition from cancelled or completed
        if (in_array($this, [self::CANCELLED, self::COMPLETED])) {
            return false;
        }

        return false;
    }
}
