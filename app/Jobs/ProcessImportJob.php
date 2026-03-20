<?php

namespace App\Jobs;

use App\Models\ImportLog;
use App\Services\Import\WebhookNotifierService;
use App\Services\Import\XMLParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Backoff between retries (seconds): 10s, 30s, 60s.
     *
     * @var array<int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * Maximum seconds a job can run before timing out.
     */
    public int $timeout = 300;

    public function __construct(
        private int $importLogId,
        private string $xmlContent,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(XMLParserService $parserService, WebhookNotifierService $webhookService): void
    {
        $importLog = ImportLog::findOrFail($this->importLogId);

        Log::info('ProcessImportJob started', [
            'correlation_id' => $importLog->correlation_id,
            'type' => $importLog->type->value,
            'attempt' => $this->attempts(),
        ]);

        try {
            $parserService->process($this->xmlContent, $importLog->type, $importLog);

            // Notify webhook on completion
            $webhookService->notify($importLog->fresh());

            Log::info('ProcessImportJob completed', [
                'correlation_id' => $importLog->correlation_id,
            ]);
        } catch (\Throwable $e) {
            Log::error('ProcessImportJob failed', [
                'correlation_id' => $importLog->correlation_id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
            ]);

            // On final attempt, notify webhook about failure
            if ($this->attempts() >= $this->tries) {
                $importLog->refresh();
                $webhookService->notify($importLog);
            }

            throw $e;
        }
    }

    /**
     * Handle a job failure (after all retries exhausted).
     */
    public function failed(?\Throwable $exception): void
    {
        $importLog = ImportLog::find($this->importLogId);

        if ($importLog && !$importLog->status->isTerminal()) {
            $importLog->markAsFailed([
                'fatal_error' => $exception?->getMessage() ?? 'Unknown error',
            ]);
        }

        Log::error('ProcessImportJob permanently failed', [
            'import_log_id' => $this->importLogId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
