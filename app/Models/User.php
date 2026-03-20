<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'johndoe@example.com'),
        new OA\Property(property: 'role', type: 'string', enum: ['admin', 'user', 'hotel_manager'], example: 'user'),
        new OA\Property(property: 'hotel_id', type: 'integer', nullable: true, example: null),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00+00:00'),
    ]
)]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'hotel_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get role as enum
     */
    public function getRoleEnumAttribute()
    {
        if (! $this->role) {
            return UserRoleEnum::user;
        }

        return UserRoleEnum::fromValue($this->role);
    }

    /**
     * Relationship with Hotel
     */
    public function hotel()
    {
        return $this->belongsTo(Hotel::class);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->getRoleEnumAttribute() === UserRoleEnum::admin;
    }

    /**
     * Check if user is hotel manager
     */
    public function isHotelManager(): bool
    {
        return $this->role === 'hotel_manager' || $this->getRoleEnumAttribute() === UserRoleEnum::hotel_manager;
    }

    /**
     * Check if user is regular user
     */
    public function isUser(): bool
    {
        return $this->role === 'user' || $this->getRoleEnumAttribute() === UserRoleEnum::user;
    }

    /**
     * Check if user can manage a specific hotel
     */
    public function canManageHotel($hotelId): bool
    {
        return $this->isAdmin() || ($this->isHotelManager() && $this->hotel_id == $hotelId);
    }

    /**
     * Get user's permissions based on role
     */
    public function getPermissions(): array
    {
        $role = $this->role ?? 'user';

        switch ($role) {
            case 'admin':
            case UserRoleEnum::admin:
                return [
                    'view_all_hotels',
                    'manage_all_hotels',
                    'view_all_reservations',
                    'manage_all_reservations',
                    'view_all_rooms',
                    'manage_all_rooms',
                    'view_all_rates',
                    'manage_all_rates',
                    'manage_users',
                ];
            case 'hotel_manager':
            case UserRoleEnum::hotel_manager:
                return [
                    'view_own_hotel',
                    'manage_own_hotel',
                    'view_own_reservations',
                    'manage_own_reservations',
                    'view_own_rooms',
                    'manage_own_rooms',
                    'view_own_rates',
                    'manage_own_rates',
                ];
            case 'user':
            case UserRoleEnum::user:
            default:
                return [
                    'view_public_hotels',
                    'view_own_reservations',
                    'create_reservations',
                ];
        }
    }

    /**
     * Check if user has specific permission
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->getPermissions());
    }

    /**
     * Get user data formatted for API responses
     * Ensures role is always a string, not an enum object
     */
    public function toApiArray(): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'email' => (string) $this->email,
            'role' => (string) ($this->role ?? 'user'),
            'hotel_id' => $this->hotel_id ? (int) $this->hotel_id : null,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toIso8601String() : null,
        ];
    }
}
