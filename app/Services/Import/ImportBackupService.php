<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportBackupService
{
    /**
     * Create a backup of the uploaded XML content before processing.
     *
     * @return string|null The backup path or null on failure
     */
    public function backup(string $content, string $correlationId, string $type): ?string
    {
        $directory = 'import-backups/' . date('Y/m/d');
        $filename = "{$type}_{$correlationId}.xml";
        $path = "{$directory}/{$filename}";

        try {
            Storage::disk('local')->put($path, $content);

            Log::info('Import backup created', [
                'correlation_id' => $correlationId,
                'type' => $type,
                'path' => $path,
            ]);

            return $path;
        } catch (\Throwable $e) {
            Log::error('Failed to create import backup', [
                'correlation_id' => $correlationId,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Retrieve a backup file content.
     */
    public function retrieve(string $backupPath): ?string
    {
        if (!Storage::disk('local')->exists($backupPath)) {
            return null;
        }

        return Storage::disk('local')->get($backupPath);
    }

    /**
     * Delete a backup file after processing.
     */
    public function cleanup(string $backupPath): bool
    {
        if (!Storage::disk('local')->exists($backupPath)) {
            return false;
        }

        return Storage::disk('local')->delete($backupPath);
    }
}
