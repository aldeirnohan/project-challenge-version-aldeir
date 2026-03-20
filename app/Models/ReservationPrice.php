<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationPrice',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'rate_id', type: 'integer', example: 1),
        new OA\Property(property: 'rate', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'High Season'),
            new OA\Property(property: 'price', type: 'number', format: 'float', example: 250.00),
        ]),
        new OA\Property(property: 'date', type: 'string', format: 'date', example: '2026-03-20'),
        new OA\Property(property: 'price', type: 'number', format: 'float', example: 250.00),
    ]
)]
class ReservationPrice extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'room_reservation_id',
        'rate_id',
        'date',
        'price',
    ];

    protected $casts = [
        'date' => 'date',
        'price' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the room reservation that owns this price.
     */
    public function roomReservation(): BelongsTo
    {
        return $this->belongsTo(RoomReservation::class);
    }

    /**
     * Get the rate that owns this price.
     */
    public function rate(): BelongsTo
    {
        return $this->belongsTo(Rate::class);
    }
}
