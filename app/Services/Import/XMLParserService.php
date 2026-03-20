<?php

namespace App\Services\Import;

use App\Enums\ImportTypeEnum;
use App\Models\ImportLog;
use Illuminate\Support\Facades\Log;

class XMLParserService
{
    public function __construct(
        private HotelImportService $hotelImportService,
        private RoomImportService $roomImportService,
        private RateImportService $rateImportService,
        private ReservationImportService $reservationImportService,
        private ImportBackupService $backupService,
    ) {}

    /**
     * Process an XML import based on type.
     *
     * @return array Import result summary
     */
    public function process(string $xmlContent, ImportTypeEnum $type, ImportLog $importLog): array
    {
        $importLog->markAsProcessing();

        // Create backup before processing
        $backupPath = $this->backupService->backup(
            $xmlContent,
            $importLog->correlation_id,
            $type->value
        );

        if ($backupPath) {
            $importLog->update(['backup_path' => $backupPath]);
        }

        Log::info('Starting XML import processing', [
            'correlation_id' => $importLog->correlation_id,
            'type' => $type->value,
            'backup_path' => $backupPath,
        ]);

        try {
            $result = $this->getService($type)->import($xmlContent, $importLog);

            $summary = [
                'type' => $type->value,
                'type_label' => $type->label(),
                'imported' => $result['imported'] ?? 0,
                'updated' => $result['updated'] ?? 0,
                'skipped' => $result['skipped'] ?? 0,
                'errors_count' => count($result['errors'] ?? []),
                'total_processed' => $result['total_processed'] ?? 0,
            ];

            $importLog->markAsCompleted($summary);

            // Cleanup backup after successful processing
            if ($backupPath) {
                $this->backupService->cleanup($backupPath);
                $importLog->update(['backup_path' => null]);
            }

            Log::info('XML import completed', [
                'correlation_id' => $importLog->correlation_id,
                'summary' => $summary,
            ]);

            return $summary;
        } catch (\Throwable $e) {
            Log::error('XML import failed', [
                'correlation_id' => $importLog->correlation_id,
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            $importLog->markAsFailed([
                'fatal_error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Get the appropriate import service for the given type.
     */
    private function getService(ImportTypeEnum $type): HotelImportService|RoomImportService|RateImportService|ReservationImportService
    {
        return match ($type) {
            ImportTypeEnum::HOTELS => $this->hotelImportService,
            ImportTypeEnum::ROOMS => $this->roomImportService,
            ImportTypeEnum::RATES => $this->rateImportService,
            ImportTypeEnum::RESERVATIONS => $this->reservationImportService,
        };
    }
}
