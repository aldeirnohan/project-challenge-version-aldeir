<?php

namespace App\Models;

use App\Enums\ReservationStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Reservation',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
        new OA\Property(property: 'hotel', ref: '#/components/schemas/Hotel', nullable: true),
        new OA\Property(property: 'customer_id', type: 'integer', example: 1),
        new OA\Property(property: 'customer', ref: '#/components/schemas/Customer', nullable: true),
        new OA\Property(property: 'currency', type: 'string', example: 'BRL'),
        new OA\Property(property: 'currency_total', type: 'number', format: 'float', example: 1500.00),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'confirmed', 'cancelled', 'completed'], example: 'pending'),
        new OA\Property(
            property: 'room_reservations',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/RoomReservation')
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00+00:00'),
        new OA\Property(property: 'deleted_at', type: 'string', format: 'date-time', nullable: true, example: null),
    ]
)]
class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'hotel_id',
        'customer_id',
        'currency',
        'status',
    ];

    protected $casts = [
        'id' => 'int',
        'hotel_id' => 'int',
        'customer_id' => 'int',
        'status' => ReservationStatusEnum::class,
        'currency_total' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    /**
     * Scope to get only active (not deleted) reservations
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Scope to filter by hotel
     */
    public function scopeByHotel(Builder $query, int $hotelId): Builder
    {
        return $query->where('hotel_id', $hotelId)->active();
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus(Builder $query, ReservationStatusEnum|string $status): Builder
    {
        $statusValue = $status instanceof ReservationStatusEnum ? $status->value : $status;
        return $query->where('status', $statusValue);
    }

    /**
     * Scope to filter by customer
     */
    public function scopeByCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId)->active();
    }

    /**
     * Get the hotel that owns the reservation.
     */
    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    /**
     * Get the customer that owns the reservation.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the room reservations for the reservation.
     */
    public function roomReservations(): HasMany
    {
        return $this->hasMany(RoomReservation::class);
    }

    /**
     * Convert model to API response array
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'hotel_id' => $this->hotel_id,
            'hotel' => $this->hotel ? [
                'id' => $this->hotel->id,
                'name' => $this->hotel->name,
                'is_active' => $this->hotel->is_active,
            ] : null,
            'customer_id' => $this->customer_id,
            'customer' => $this->customer ? [
                'id' => $this->customer->id,
                'first_name' => $this->customer->first_name,
                'last_name' => $this->customer->last_name,
            ] : null,
            'currency' => $this->currency,
            'currency_total' => (float) $this->currency_total,
            'status' => $this->status?->value,
            'room_reservations' => $this->roomReservations->map(function ($roomReservation) {
                return [
                    'id' => $roomReservation->id,
                    'room_id' => $roomReservation->room_id,
                    'room' => $roomReservation->room ? [
                        'id' => $roomReservation->room->id,
                        'name' => $roomReservation->room->name,
                        'hotel_id' => $roomReservation->room->hotel_id,
                    ] : null,
                    'arrival_date' => $roomReservation->arrival_date?->format('Y-m-d'),
                    'departure_date' => $roomReservation->departure_date?->format('Y-m-d'),
                    'meal_plan' => $roomReservation->meal_plan,
                    'totalprice' => (float) $roomReservation->totalprice,
                    'room_guests' => $roomReservation->roomGuests->map(function ($guest) {
                        return [
                            'id' => $guest->id,
                            'guest_type' => $guest->guest_type,
                            'guest_count' => $guest->guest_count,
                        ];
                    })->toArray(),
                    'reservation_prices' => $roomReservation->reservationPrices->map(function ($price) {
                        return [
                            'id' => $price->id,
                            'rate_id' => $price->rate_id,
                            'rate' => $price->rate ? [
                                'id' => $price->rate->id,
                                'name' => $price->rate->name,
                                'price' => (float) $price->rate->price,
                            ] : null,
                            'date' => $price->date?->format('Y-m-d'),
                            'price' => (float) $price->price,
                        ];
                    })->toArray(),
                ];
            })->toArray(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
