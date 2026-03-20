<?php

namespace App\Listeners;

use App\Events\ReservationDeleted;
use App\Services\ReservationAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogReservationDeleted implements ShouldQueue
{
    public function __construct(private ReservationAuditService $auditService) {}

    public function handle(ReservationDeleted $event): void
    {
        $this->auditService->logDelete($event->reservation);
    }
}
