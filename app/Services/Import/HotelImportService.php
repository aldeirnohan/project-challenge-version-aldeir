<?php

namespace App\Services\Import;

use App\Enums\ImportTypeEnum;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Traits\HasChunkedProcessing;
use App\Traits\HasXMLParsing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HotelImportService
{
    use HasXMLParsing, HasChunkedProcessing;

    /**
     * Import hotels from XML content.
     */
    public function import(string $xmlContent, ImportLog $importLog): array
    {
        $xml = $this->parseXMLContent($xmlContent, ImportTypeEnum::HOTELS);
        $children = $this->extractXMLChildren($xml, ImportTypeEnum::HOTELS);

        $importLog->update(['total_records' => count($children)]);

        Log::info('Starting hotel import', [
            'correlation_id' => $importLog->correlation_id,
            'total_records' => count($children),
        ]);

        // Try hybrid transaction: full file first, fallback per-record
        try {
            return DB::transaction(function () use ($children, $importLog) {
                return $this->processRecords($children, $importLog);
            });
        } catch (\Throwable $e) {
            Log::warning('Batch transaction failed, falling back to per-record processing', [
                'correlation_id' => $importLog->correlation_id,
                'error' => $e->getMessage(),
            ]);

            return $this->processRecords($children, $importLog);
        }
    }

    /**
     * Process hotel records using chunked processing.
     */
    private function processRecords(array $children, ImportLog $importLog): array
    {
        return $this->processInChunks($children, function (array $chunk) use ($importLog) {
            $imported = 0;
            $updated = 0;
            $skipped = 0;
            $errors = [];

            foreach ($chunk as $element) {
                try {
                    $result = $this->processHotel($element);

                    if ($result === 'created') {
                        $imported++;
                        $importLog->incrementImported();
                    } elseif ($result === 'updated') {
                        $updated++;
                        $importLog->incrementUpdated();
                    }
                } catch (\Throwable $e) {
                    $id = $this->xmlAttribute($element, 'id', 'unknown');
                    $errorMsg = "Hotel ID {$id}: {$e->getMessage()}";
                    $errors[] = $errorMsg;
                    $importLog->addError($errorMsg);

                    Log::warning('Failed to import hotel', [
                        'correlation_id' => $importLog->correlation_id,
                        'hotel_id' => $id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return compact('imported', 'updated', 'skipped', 'errors');
        });
    }

    /**
     * Process a single hotel XML element.
     *
     * @return string 'created' or 'updated'
     */
    private function processHotel(\SimpleXMLElement $element): string
    {
        $missingAttrs = $this->validateXMLAttributes($element, ['id']);
        if (!empty($missingAttrs)) {
            throw new \RuntimeException('Atributos obrigatórios ausentes: ' . implode(', ', $missingAttrs));
        }

        $xmlId = (int) $this->xmlAttribute($element, 'id');
        $name = $this->xmlChild($element, 'name');

        if (empty($name)) {
            throw new \RuntimeException('Nome do hotel é obrigatório');
        }

        $hotel = Hotel::find($xmlId);

        if ($hotel) {
            $hotel->update(['name' => $name]);
            return 'updated';
        }

        Hotel::forceCreate([
            'id' => $xmlId,
            'name' => $name,
            'is_active' => true,
        ]);

        return 'created';
    }
}
