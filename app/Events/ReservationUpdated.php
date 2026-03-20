<?php

namespace App\Events;

use App\Models\Reservation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReservationUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public array $oldValues,
        public array $newValues
    ) {}
}
