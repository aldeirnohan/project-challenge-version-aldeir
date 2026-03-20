<?php

namespace App\Listeners;

use App\Events\ReservationUpdated;
use App\Services\ReservationAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogReservationUpdated implements ShouldQueue
{
    public function __construct(private ReservationAuditService $auditService) {}

    public function handle(ReservationUpdated $event): void
    {
        $this->auditService->logUpdate($event->reservation, $event->oldValues, $event->newValues);
    }
}
