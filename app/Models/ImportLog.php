<?php

namespace App\Models;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ImportLog',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'correlation_id', type: 'string', format: 'uuid', example: 'a1b2c3d4-e5f6-7890-abcd-ef1234567890'),
        new OA\Property(property: 'type', type: 'string', enum: ['hotels', 'rooms', 'rates', 'reservations'], example: 'hotels'),
        new OA\Property(property: 'type_label', type: 'string', example: 'Hotéis'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'processing', 'completed', 'completed_with_errors', 'failed'], example: 'pending'),
        new OA\Property(property: 'status_label', type: 'string', example: 'Pendente'),
        new OA\Property(property: 'original_filename', type: 'string', example: 'hotels.xml'),
        new OA\Property(property: 'total_records', type: 'integer', nullable: true, example: 100),
        new OA\Property(property: 'imported_count', type: 'integer', example: 80),
        new OA\Property(property: 'updated_count', type: 'integer', example: 10),
        new OA\Property(property: 'skipped_count', type: 'integer', example: 5),
        new OA\Property(property: 'error_count', type: 'integer', example: 5),
        new OA\Property(property: 'errors', type: 'array', nullable: true, items: new OA\Items(type: 'string')),
        new OA\Property(property: 'summary', type: 'object', nullable: true),
        new OA\Property(property: 'started_at', type: 'string', format: 'date-time', nullable: true, example: '2026-03-18T10:00:00.000000Z'),
        new OA\Property(property: 'completed_at', type: 'string', format: 'date-time', nullable: true, example: '2026-03-18T10:05:00.000000Z'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-03-18T10:00:00.000000Z'),
    ]
)]
class ImportLog extends Model
{
    use HasFactory;

    protected $table = 'import_logs';

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'original_filename',
        'correlation_id',
        'total_records',
        'imported_count',
        'updated_count',
        'skipped_count',
        'error_count',
        'errors',
        'summary',
        'webhook_url',
        'backup_path',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'type' => ImportTypeEnum::class,
        'status' => ImportStatusEnum::class,
        'errors' => 'json',
        'summary' => 'json',
        'total_records' => 'integer',
        'imported_count' => 'integer',
        'updated_count' => 'integer',
        'skipped_count' => 'integer',
        'error_count' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // ── Relationships ──

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ──

    public function scopeByType($query, ImportTypeEnum $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByStatus($query, ImportStatusEnum $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByCorrelationId($query, string $correlationId)
    {
        return $query->where('correlation_id', $correlationId);
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ── Helpers ──

    public function markAsProcessing(): void
    {
        $this->update([
            'status' => ImportStatusEnum::PROCESSING,
            'started_at' => now(),
        ]);
    }

    public function markAsCompleted(array $summary = []): void
    {
        $status = $this->error_count > 0
            ? ImportStatusEnum::COMPLETED_WITH_ERRORS
            : ImportStatusEnum::COMPLETED;

        $this->update([
            'status' => $status,
            'summary' => $summary,
            'completed_at' => now(),
        ]);
    }

    public function markAsFailed(array $errors = []): void
    {
        $this->update([
            'status' => ImportStatusEnum::FAILED,
            'errors' => $errors,
            'completed_at' => now(),
        ]);
    }

    public function incrementImported(int $count = 1): void
    {
        $this->increment('imported_count', $count);
    }

    public function incrementUpdated(int $count = 1): void
    {
        $this->increment('updated_count', $count);
    }

    public function incrementSkipped(int $count = 1): void
    {
        $this->increment('skipped_count', $count);
    }

    public function addError(string $error): void
    {
        $errors = $this->errors ?? [];
        $errors[] = $error;
        $this->update([
            'errors' => $errors,
            'error_count' => count($errors),
        ]);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'correlation_id' => $this->correlation_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'original_filename' => $this->original_filename,
            'total_records' => $this->total_records,
            'imported_count' => $this->imported_count,
            'updated_count' => $this->updated_count,
            'skipped_count' => $this->skipped_count,
            'error_count' => $this->error_count,
            'errors' => $this->errors,
            'summary' => $this->summary,
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
