<?php

namespace App\Listeners;

use App\Events\ReservationCreated;
use App\Services\ReservationAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogReservationCreated implements ShouldQueue
{
    public function __construct(private ReservationAuditService $auditService) {}

    public function handle(ReservationCreated $event): void
    {
        $this->auditService->logCreate($event->reservation, $event->newValues);
    }
}
