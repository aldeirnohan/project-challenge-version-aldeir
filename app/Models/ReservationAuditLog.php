<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationAuditLog',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', example: 1),
        new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
        new OA\Property(property: 'reservation_id', type: 'integer', example: 1),
        new OA\Property(property: 'action', type: 'string', example: 'status_changed'),
        new OA\Property(property: 'old_values', type: 'object', nullable: true),
        new OA\Property(property: 'new_values', type: 'object', nullable: true),
        new OA\Property(property: 'ip_address', type: 'string', example: '127.0.0.1'),
        new OA\Property(property: 'user_agent', type: 'string', example: 'Mozilla/5.0'),
        new OA\Property(property: 'correlation_id', type: 'string', format: 'uuid', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00.000000Z'),
    ]
)]
class ReservationAuditLog extends Model
{
    use HasFactory;

    protected $table = 'reservation_audit_logs';

    protected $fillable = [
        'user_id',
        'hotel_id',
        'reservation_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'correlation_id',
    ];

    protected $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'hotel_id' => 'int',
        'reservation_id' => 'int',
        'old_values' => 'json',
        'new_values' => 'json',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relacionamento com usuário que fez a ação
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relacionamento com hotel
     */
    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    /**
     * Relacionamento com reserva auditada
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Scope para filtrar por correlation_id
     */
    public function scopeByCorrelationId($query, string $correlationId)
    {
        return $query->where('correlation_id', $correlationId);
    }

    /**
     * Scope para filtrar por ação
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope para filtrar por reserva
     */
    public function scopeByReservation($query, int $reservationId)
    {
        return $query->where('reservation_id', $reservationId);
    }

    /**
     * Scope para filtrar por usuário
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope para filtrar por hotel
     */
    public function scopeByHotel($query, int $hotelId)
    {
        return $query->where('hotel_id', $hotelId);
    }

    /**
     * Obtém um resumo formatado da mudança (para logs legíveis)
     */
    public function getChangesSummary(): string
    {
        if ($this->action === 'created') {
            return sprintf('Reservation created with code: %s', $this->new_values['code'] ?? 'N/A');
        }

        if ($this->action === 'deleted') {
            return sprintf('Reservation deleted. Previous status: %s', $this->old_values['status'] ?? 'N/A');
        }

        if ($this->action === 'status_changed') {
            return sprintf('Status changed from "%s" to "%s"',
                $this->old_values['status'] ?? 'N/A',
                $this->new_values['status'] ?? 'N/A'
            );
        }

        // Para updates genéricos, lista campos que mudaram
        $changed_fields = [];
        foreach ($this->new_values as $key => $value) {
            if ($this->old_values[$key] ?? null !== $value) {
                $changed_fields[] = $key;
            }
        }

        return sprintf('Updated fields: %s', implode(', ', $changed_fields));
    }
}
