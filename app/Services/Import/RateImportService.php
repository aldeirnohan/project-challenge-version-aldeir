<?php

namespace App\Services\Import;

use App\Enums\ImportTypeEnum;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Models\Rate;
use App\Traits\HasChunkedProcessing;
use App\Traits\HasXMLParsing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RateImportService
{
    use HasXMLParsing, HasChunkedProcessing;

    /**
     * Import rates from XML content.
     */
    public function import(string $xmlContent, ImportLog $importLog): array
    {
        $xml = $this->parseXMLContent($xmlContent, ImportTypeEnum::RATES);
        $children = $this->extractXMLChildren($xml, ImportTypeEnum::RATES);

        $importLog->update(['total_records' => count($children)]);

        Log::info('Starting rate import', [
            'correlation_id' => $importLog->correlation_id,
            'total_records' => count($children),
        ]);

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
     * Process rate records using chunked processing.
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
                    $result = $this->processRate($element);

                    if ($result === 'created') {
                        $imported++;
                        $importLog->incrementImported();
                    } elseif ($result === 'updated') {
                        $updated++;
                        $importLog->incrementUpdated();
                    }
                } catch (\Throwable $e) {
                    $id = $this->xmlAttribute($element, 'id', 'unknown');
                    $errorMsg = "Rate ID {$id}: {$e->getMessage()}";
                    $errors[] = $errorMsg;
                    $importLog->addError($errorMsg);

                    Log::warning('Failed to import rate', [
                        'correlation_id' => $importLog->correlation_id,
                        'rate_id' => $id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return compact('imported', 'updated', 'skipped', 'errors');
        });
    }

    /**
     * Process a single rate XML element.
     *
     * @return string 'created' or 'updated'
     */
    private function processRate(\SimpleXMLElement $element): string
    {
        $missingAttrs = $this->validateXMLAttributes($element, ['id', 'hotel_id']);
        if (!empty($missingAttrs)) {
            throw new \RuntimeException('Atributos obrigatórios ausentes: ' . implode(', ', $missingAttrs));
        }

        $xmlId = (int) $this->xmlAttribute($element, 'id');
        $hotelId = (int) $this->xmlAttribute($element, 'hotel_id');
        $active = (bool) ($this->xmlAttribute($element, 'active') ?? 1);
        $price = (float) ($this->xmlAttribute($element, 'price') ?? 0);
        $name = $this->xmlText($element);

        if (empty($name)) {
            throw new \RuntimeException('Nome da tarifa é obrigatório');
        }

        // Auto-create hotel if it doesn't exist
        $this->ensureHotelExists($hotelId, $this->xmlAttribute($element, 'hotel_name'));

        $rate = Rate::find($xmlId);

        if ($rate) {
            $rate->update([
                'hotel_id' => $hotelId,
                'name' => $name,
                'price' => $price,
                'active' => $active,
            ]);
            return 'updated';
        }

        Rate::forceCreate([
            'id' => $xmlId,
            'hotel_id' => $hotelId,
            'name' => $name,
            'price' => $price,
            'active' => $active,
        ]);

        return 'created';
    }

    /**
     * Ensure the referenced hotel exists, create if not.
     */
    private function ensureHotelExists(int $hotelId, ?string $hotelName): void
    {
        if (Hotel::where('id', $hotelId)->exists()) {
            return;
        }

        Hotel::forceCreate([
            'id' => $hotelId,
            'name' => $hotelName ?? "Hotel #{$hotelId}",
            'is_active' => true,
        ]);

        Log::info('Auto-created hotel during rate import', ['hotel_id' => $hotelId]);
    }
}
