<?php
namespace App\Enums;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UserRoleEnum',
    type: 'string',
    enum: ['admin', 'user', 'hotel_manager'],
    description: 'User role values'
)]
enum UserRoleEnum implements JsonSerializable
{
    case admin;
    case user;
    case hotel_manager;

    public function jsonSerialize(): string
    {
        return $this->name;
    }

    /**
     * Convert string to enum case
     */
    public static function fromValue(string $value): self
    {
        return match ($value) {
            'admin' => self::admin,
            'hotel_manager' => self::hotel_manager,
            'user' => self::user,
            default => self::user,
        };
    }
}

