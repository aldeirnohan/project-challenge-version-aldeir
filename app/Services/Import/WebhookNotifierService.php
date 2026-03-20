<?php

namespace App\Services\Import;

use App\Models\ImportLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookNotifierService
{
    /**
     * Notify the webhook URL about the import result.
     */
    public function notify(ImportLog $importLog): void
    {
        if (empty($importLog->webhook_url)) {
            return;
        }

        $payload = [
            'event' => 'import.completed',
            'correlation_id' => $importLog->correlation_id,
            'type' => $importLog->type->value,
            'status' => $importLog->status->value,
            'total_records' => $importLog->total_records,
            'imported_count' => $importLog->imported_count,
            'updated_count' => $importLog->updated_count,
            'skipped_count' => $importLog->skipped_count,
            'error_count' => $importLog->error_count,
            'summary' => $importLog->summary,
            'started_at' => $importLog->started_at?->toISOString(),
            'completed_at' => $importLog->completed_at?->toISOString(),
        ];

        try {
            $response = Http::timeout(10)
                ->retry(2, 1000)
                ->post($importLog->webhook_url, $payload);

            Log::info('Webhook notification sent', [
                'correlation_id' => $importLog->correlation_id,
                'webhook_url' => $importLog->webhook_url,
                'http_status' => $response->status(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Webhook notification failed', [
                'correlation_id' => $importLog->correlation_id,
                'webhook_url' => $importLog->webhook_url,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
