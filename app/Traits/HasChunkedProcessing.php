<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait HasChunkedProcessing
{
    /**
     * Default chunk size for batch processing
     */
    protected int $chunkSize = 100;

    /**
     * Process an array in chunks, calling $callback for each chunk
     *
     * @param array $items Items to process
     * @param callable $callback fn(array $chunk, int $chunkIndex): array Returns [imported, updated, skipped, errors[]]
     * @return array Aggregated results
     */
    protected function processInChunks(array $items, callable $callback): array
    {
        $chunks = array_chunk($items, $this->chunkSize);
        $totalImported = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $allErrors = [];

        foreach ($chunks as $index => $chunk) {
            Log::info('Processing chunk', [
                'chunk_index' => $index + 1,
                'chunk_size' => count($chunk),
                'total_chunks' => count($chunks),
            ]);

            $result = $callback($chunk, $index);

            $totalImported += $result['imported'] ?? 0;
            $totalUpdated += $result['updated'] ?? 0;
            $totalSkipped += $result['skipped'] ?? 0;

            if (!empty($result['errors'])) {
                $allErrors = array_merge($allErrors, $result['errors']);
            }
        }

        return [
            'imported' => $totalImported,
            'updated' => $totalUpdated,
            'skipped' => $totalSkipped,
            'errors' => $allErrors,
            'total_processed' => $totalImported + $totalUpdated + $totalSkipped + count($allErrors),
        ];
    }

    /**
     * Set chunk size for processing
     */
    protected function setChunkSize(int $size): void
    {
        $this->chunkSize = max(1, $size);
    }
}
