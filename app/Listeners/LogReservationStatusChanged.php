<?php

namespace App\Listeners;

use App\Events\ReservationStatusChanged;
use App\Services\ReservationAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogReservationStatusChanged implements ShouldQueue
{
    public function __construct(private ReservationAuditService $auditService) {}

    public function handle(ReservationStatusChanged $event): void
    {
        $this->auditService->logStatusChange(
            $event->reservation,
            $event->previousStatus,
            $event->newStatus
        );
    }
}
