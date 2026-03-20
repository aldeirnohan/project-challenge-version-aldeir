<?php

namespace App\Providers;

use App\Events\ReservationCreated;
use App\Events\ReservationDeleted;
use App\Events\ReservationStatusChanged;
use App\Events\ReservationUpdated;
use App\Listeners\LogReservationCreated;
use App\Listeners\LogReservationDeleted;
use App\Listeners\LogReservationStatusChanged;
use App\Listeners\LogReservationUpdated;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        ReservationCreated::class => [
            LogReservationCreated::class,
        ],
        ReservationUpdated::class => [
            LogReservationUpdated::class,
        ],
        ReservationDeleted::class => [
            LogReservationDeleted::class,
        ],
        ReservationStatusChanged::class => [
            LogReservationStatusChanged::class,
        ],
    ];

    /**
     * Enable automatic event discovery.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
