<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationAuditLog;
use App\Support\LogContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class ReservationAuditService
{
    /**
     * Log a reservation creation
     */
    public function logCreate(Reservation $reservation, ?array $newValues = null): ReservationAuditLog
    {
        $userId = Auth::id();
        $hotelId = $reservation->hotel_id;

        return $this->createAuditLog(
            user_id: $userId,
            hotel_id: $hotelId,
            reservation_id: $reservation->id,
            action: 'created',
            old_values: null,
            new_values: $newValues ?? $reservation->toArray()
        );
    }

    /**
     * Log a reservation update
     */
    public function logUpdate(Reservation $reservation, array $oldValues, array $newValues): ReservationAuditLog
    {
        $userId = Auth::id();
        $hotelId = $reservation->hotel_id;

        // Filtra apenas os valores que mudaram
        $changes = array_diff_assoc($newValues, $oldValues);

        if (empty($changes)) {
            Log::channel('reservation')->debug('No changes detected for audit log', array_merge([
                'reservation_id' => $reservation->id,
            ], LogContext::toArray()));

            // Retorna um registro dummy (não salva)
            return new ReservationAuditLog();
        }

        return $this->createAuditLog(
            user_id: $userId,
            hotel_id: $hotelId,
            reservation_id: $reservation->id,
            action: 'updated',
            old_values: $oldValues,
            new_values: $newValues
        );
    }

    /**
     * Log a status change (specific type of update)
     */
    public function logStatusChange(Reservation $reservation, string $previousStatus, string $newStatus): ReservationAuditLog
    {
        $userId = Auth::id();
        $hotelId = $reservation->hotel_id;

        return $this->createAuditLog(
            user_id: $userId,
            hotel_id: $hotelId,
            reservation_id: $reservation->id,
            action: 'status_changed',
            old_values: ['status' => $previousStatus],
            new_values: ['status' => $newStatus]
        );
    }

    /**
     * Log a reservation soft delete
     */
    public function logDelete(Reservation $reservation): ReservationAuditLog
    {
        $userId = Auth::id();
        $hotelId = $reservation->hotel_id;

        return $this->createAuditLog(
            user_id: $userId,
            hotel_id: $hotelId,
            reservation_id: $reservation->id,
            action: 'deleted',
            old_values: $reservation->toArray(),
            new_values: null
        );
    }

    /**
     * Create audit log entry
     */
    private function createAuditLog(
        ?int $user_id,
        ?int $hotel_id,
        ?int $reservation_id,
        string $action,
        ?array $old_values,
        ?array $new_values
    ): ReservationAuditLog {
        $auditLog = ReservationAuditLog::create([
            'user_id' => $user_id,
            'hotel_id' => $hotel_id,
            'reservation_id' => $reservation_id,
            'action' => $action,
            'old_values' => $old_values,
            'new_values' => $new_values,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'correlation_id' => LogContext::getCorrelationId(),
        ]);

        Log::channel('reservation')->info('Audit log created', array_merge([
            'audit_log_id' => $auditLog->id,
            'action' => $action,
            'reservation_id' => $reservation_id,
        ], LogContext::toArray()));

        return $auditLog;
    }

    /**
     * Get audit trail for a reservation
     */
    public function getAuditTrail(int $reservationId, int $limit = 50)
    {
        Log::channel('reservation')->debug('Fetching audit trail', array_merge([
            'reservation_id' => $reservationId,
            'limit' => $limit,
        ], LogContext::toArray()));

        return ReservationAuditLog::where('reservation_id', $reservationId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get audit logs by correlation ID (rastrear uma requisição completa)
     */
    public function getByCorrelationId(string $correlationId)
    {
        Log::channel('reservation')->debug('Fetching audit logs by correlation_id', array_merge([
            'correlation_id' => $correlationId,
        ], LogContext::toArray()));

        return ReservationAuditLog::where('correlation_id', $correlationId)
            ->orderBy('created_at')
            ->get();
    }
}
