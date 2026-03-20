<?php

namespace App\Services\Import;

use App\Enums\ImportTypeEnum;
use App\Enums\ReservationStatusEnum;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Models\Rate;
use App\Models\Reservation;
use App\Models\ReservationPrice;
use App\Models\Room;
use App\Models\RoomGuest;
use App\Models\RoomReservation;
use App\Traits\HasChunkedProcessing;
use App\Traits\HasPIIHandling;
use App\Traits\HasXMLParsing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReservationImportService
{
    use HasXMLParsing, HasChunkedProcessing, HasPIIHandling;

    /**
     * Import reservations from XML content.
     */
    public function import(string $xmlContent, ImportLog $importLog): array
    {
        $xml = $this->parseXMLContent($xmlContent, ImportTypeEnum::RESERVATIONS);
        $children = $this->extractXMLChildren($xml, ImportTypeEnum::RESERVATIONS);

        $importLog->update(['total_records' => count($children)]);

        Log::info('Starting reservation import', [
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
     * Process reservation records using chunked processing.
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
                    $result = $this->processReservation($element, $importLog->correlation_id);

                    if ($result === 'created') {
                        $imported++;
                        $importLog->incrementImported();
                    } elseif ($result === 'updated') {
                        $updated++;
                        $importLog->incrementUpdated();
                    }
                } catch (\Throwable $e) {
                    $id = $this->xmlChild($element, 'id', 'unknown');
                    $errorMsg = "Reservation ID {$id}: {$e->getMessage()}";
                    $errors[] = $errorMsg;
                    $importLog->addError($errorMsg);

                    Log::warning('Failed to import reservation', [
                        'correlation_id' => $importLog->correlation_id,
                        'reservation_id' => $id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return compact('imported', 'updated', 'skipped', 'errors');
        });
    }

    /**
     * Process a single reservation XML element.
     *
     * @return string 'created' or 'updated'
     */
    private function processReservation(\SimpleXMLElement $element, string $correlationId): string
    {
        $reservationId = $this->xmlChild($element, 'id');
        $hotelId = $this->xmlChild($element, 'hotel_id');

        if (!$reservationId || !$hotelId) {
            throw new \RuntimeException('Campos obrigatórios ausentes: id e/ou hotel_id');
        }

        $reservationId = (int) $reservationId;
        $hotelId = (int) $hotelId;

        // Auto-create hotel if needed
        $this->ensureHotelExists($hotelId);

        // Process customer
        $customer = $this->processCustomer($element);

        $this->logWithPIIRedaction('Processing reservation', [
            'reservation_id' => $reservationId,
            'hotel_id' => $hotelId,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'correlation_id' => $correlationId,
        ]);

        // Get currency from room element
        $currency = isset($element->room)
            ? $this->xmlChild($element->room, 'currencycode', 'BRL')
            : 'BRL';

        // Upsert reservation
        $existing = Reservation::find($reservationId);

        if ($existing) {
            $existing->update([
                'hotel_id' => $hotelId,
                'customer_id' => $customer->id,
                'currency' => $currency,
            ]);
            $reservation = $existing;
            $action = 'updated';
        } else {
            $reservation = Reservation::forceCreate([
                'id' => $reservationId,
                'hotel_id' => $hotelId,
                'customer_id' => $customer->id,
                'currency' => $currency,
                'status' => ReservationStatusEnum::PENDING,
            ]);
            $action = 'created';
        }

        // Process room data (room_reservation, prices, guests)
        if (isset($element->room)) {
            $this->processRoomData($element->room, $reservation);
        }

        return $action;
    }

    /**
     * Process customer data from reservation XML.
     */
    private function processCustomer(\SimpleXMLElement $element): Customer
    {
        $firstName = '';
        $lastName = '';

        if (isset($element->customer)) {
            $firstName = $this->xmlChild($element->customer, 'first_name', '');
            $lastName = $this->xmlChild($element->customer, 'last_name', '');
        }

        if (empty($firstName) && empty($lastName)) {
            throw new \RuntimeException('Dados do cliente são obrigatórios (first_name ou last_name)');
        }

        return Customer::firstOrCreate(
            ['first_name' => $firstName, 'last_name' => $lastName]
        );
    }

    /**
     * Process room data: room_reservation, prices, and guests.
     */
    private function processRoomData(\SimpleXMLElement $roomElement, Reservation $reservation): void
    {
        $roomId = (int) $this->xmlChild($roomElement, 'id');
        if (!$roomId) {
            throw new \RuntimeException('room.id é obrigatório');
        }

        // Auto-create room if needed
        $this->ensureRoomExists($roomId, $reservation->hotel_id);

        $arrivalDate = $this->xmlChild($roomElement, 'arrival_date');
        $departureDate = $this->xmlChild($roomElement, 'departure_date');
        $mealPlan = $this->xmlChild($roomElement, 'meal_plan', '');
        $totalPrice = (float) ($this->xmlChild($roomElement, 'totalprice') ?? 0);
        $roomReservationXmlId = $this->xmlChild($roomElement, 'roomreservation_id');

        // Upsert room_reservation
        $roomReservation = RoomReservation::updateOrCreate(
            [
                'reservation_id' => $reservation->id,
                'room_id' => $roomId,
            ],
            [
                'arrival_date' => $arrivalDate,
                'departure_date' => $departureDate,
                'meal_plan' => $mealPlan,
                'totalprice' => $totalPrice,
            ]
        );

        // Process guest counts
        $this->processGuestCounts($roomElement, $roomReservation);

        // Process prices
        $this->processPrices($roomElement, $roomReservation);
    }

    /**
     * Process guest counts from room element.
     */
    private function processGuestCounts(\SimpleXMLElement $roomElement, RoomReservation $roomReservation): void
    {
        if (!isset($roomElement->guest_counts)) {
            return;
        }

        // Remove existing guests and re-create (since XML is authoritative)
        $roomReservation->roomGuests()->forceDelete();

        foreach ($roomElement->guest_counts->guest_count as $guestCount) {
            $count = (int) $this->xmlAttribute($guestCount, 'count', 0);
            $type = $this->xmlAttribute($guestCount, 'type', 'adult');

            if ($count > 0) {
                RoomGuest::create([
                    'room_reservation_id' => $roomReservation->id,
                    'guest_type' => $type,
                    'guest_count' => $count,
                ]);
            }
        }
    }

    /**
     * Process price entries from room element.
     */
    private function processPrices(\SimpleXMLElement $roomElement, RoomReservation $roomReservation): void
    {
        // Remove existing prices and re-create
        $roomReservation->reservationPrices()->forceDelete();

        foreach ($roomElement->price as $priceElement) {
            $date = $this->xmlAttribute($priceElement, 'date');
            $rateId = (int) $this->xmlAttribute($priceElement, 'rate_id');
            $price = (float) $this->xmlText($priceElement);

            if (!$date || !$rateId) {
                continue;
            }

            // Auto-create rate if needed
            $this->ensureRateExists($rateId, $roomReservation->reservation->hotel_id);

            ReservationPrice::create([
                'room_reservation_id' => $roomReservation->id,
                'rate_id' => $rateId,
                'date' => $date,
                'price' => $price,
            ]);
        }
    }

    /**
     * Ensure hotel exists, auto-create if not.
     */
    private function ensureHotelExists(int $hotelId): void
    {
        if (Hotel::where('id', $hotelId)->exists()) {
            return;
        }

        Hotel::forceCreate([
            'id' => $hotelId,
            'name' => "Hotel #{$hotelId}",
            'is_active' => true,
        ]);

        Log::info('Auto-created hotel during reservation import', ['hotel_id' => $hotelId]);
    }

    /**
     * Ensure room exists, auto-create if not.
     */
    private function ensureRoomExists(int $roomId, int $hotelId): void
    {
        if (Room::where('id', $roomId)->exists()) {
            return;
        }

        Room::forceCreate([
            'id' => $roomId,
            'hotel_id' => $hotelId,
            'name' => "Room #{$roomId}",
            'inventory_count' => 1,
            'active' => true,
        ]);

        Log::info('Auto-created room during reservation import', [
            'room_id' => $roomId,
            'hotel_id' => $hotelId,
        ]);
    }

    /**
     * Ensure rate exists, auto-create if not.
     */
    private function ensureRateExists(int $rateId, int $hotelId): void
    {
        if (Rate::where('id', $rateId)->exists()) {
            return;
        }

        Rate::forceCreate([
            'id' => $rateId,
            'hotel_id' => $hotelId,
            'name' => "Rate #{$rateId}",
            'price' => 0,
            'active' => true,
        ]);

        Log::info('Auto-created rate during reservation import', [
            'rate_id' => $rateId,
            'hotel_id' => $hotelId,
        ]);
    }
}
