<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ImportTypeEnum',
    type: 'string',
    enum: ['hotels', 'rooms', 'rates', 'reservations'],
    description: 'Import type values'
)]
enum ImportTypeEnum: string
{
    case HOTELS = 'hotels';
    case ROOMS = 'rooms';
    case RATES = 'rates';
    case RESERVATIONS = 'reservations';

    /**
     * Get all available import type values
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get readable label for the type
     */
    public function label(): string
    {
        return match ($this) {
            self::HOTELS => 'Hotéis',
            self::ROOMS => 'Quartos',
            self::RATES => 'Tarifas',
            self::RESERVATIONS => 'Reservas',
        };
    }

    /**
     * Get the expected XML root element for this type
     */
    public function xmlRootElement(): string
    {
        return match ($this) {
            self::HOTELS => 'hotels',
            self::ROOMS => 'rooms',
            self::RATES => 'rates',
            self::RESERVATIONS => 'reservations',
        };
    }

    /**
     * Get the expected XML child element for this type
     */
    public function xmlChildElement(): string
    {
        return match ($this) {
            self::HOTELS => 'hotel',
            self::ROOMS => 'room',
            self::RATES => 'rate',
            self::RESERVATIONS => 'reservation',
        };
    }

    /**
     * Get the import order (dependencies first)
     */
    public function importOrder(): int
    {
        return match ($this) {
            self::HOTELS => 1,
            self::ROOMS => 2,
            self::RATES => 3,
            self::RESERVATIONS => 4,
        };
    }
}
