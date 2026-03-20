<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RoomGuest',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'guest_type', type: 'string', example: 'adult'),
        new OA\Property(property: 'guest_count', type: 'integer', example: 2),
    ]
)]
class RoomGuest extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'room_reservation_id',
        'guest_type',
        'guest_count',
    ];

    protected $casts = [
        'guest_count' => 'integer',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the room reservation that owns this guest.
     */
    public function roomReservation(): BelongsTo
    {
        return $this->belongsTo(RoomReservation::class);
    }
}
