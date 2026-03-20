<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RoomReservation',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'room_id', type: 'integer', example: 1),
        new OA\Property(property: 'room', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'Suite Room'),
            new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
        ]),
        new OA\Property(property: 'arrival_date', type: 'string', format: 'date', example: '2026-03-20'),
        new OA\Property(property: 'departure_date', type: 'string', format: 'date', example: '2026-03-25'),
        new OA\Property(property: 'meal_plan', type: 'string', example: 'full_board'),
        new OA\Property(property: 'totalprice', type: 'number', format: 'float', example: 1500.00),
        new OA\Property(
            property: 'room_guests',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/RoomGuest')
        ),
        new OA\Property(
            property: 'reservation_prices',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/ReservationPrice')
        ),
    ]
)]
class RoomReservation extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'reservation_id',
        'room_id',
        'arrival_date',
        'departure_date',
        'meal_plan',
        'totalprice',
    ];

    protected $casts = [
        'arrival_date' => 'date',
        'departure_date' => 'date',
        'totalprice' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the reservation that owns this room reservation.
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Get the room that owns this room reservation.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get the reservation prices for this room reservation.
     */
    public function reservationPrices(): HasMany
    {
        return $this->hasMany(ReservationPrice::class);
    }

    /**
     * Get the room guests for this room reservation.
     */
    public function roomGuests(): HasMany
    {
        return $this->hasMany(RoomGuest::class);
    }
}
