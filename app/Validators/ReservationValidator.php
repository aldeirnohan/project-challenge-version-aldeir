<?php

namespace App\Validators;

use App\Models\Rate;
use App\Models\RoomReservation;
use App\Support\LogContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReservationValidator
{
    /**
     * Validate room availability for the given dates
     *
     * @throws \InvalidArgumentException
     */
    public function validateRoomAvailability(int $roomId, Carbon $arrivalDate, Carbon $departureDate, ?int $excludeReservationId = null): void
    {
        Log::channel('reservation')->debug('Validating room availability', array_merge([
            'room_id' => $roomId,
            'arrival_date' => $arrivalDate->toDateString(),
            'departure_date' => $departureDate->toDateString(),
            'exclude_reservation_id' => $excludeReservationId,
        ], LogContext::toArray()));

        $query = RoomReservation::where('room_id', $roomId)
            ->whereNull('deleted_at')
            ->where(function ($q) use ($arrivalDate, $departureDate) {
                // Check for overlap: new reservation overlaps if it starts before existing ends AND ends after existing starts
                $q->whereBetween('arrival_date', [$arrivalDate, $departureDate->subDay()])
                    ->orWhereBetween('departure_date', [$arrivalDate->addDay(), $departureDate])
                    ->orWhere(function ($q2) use ($arrivalDate, $departureDate) {
                        $q2->where('arrival_date', '<=', $arrivalDate)
                            ->where('departure_date', '>=', $departureDate);
                    });
            });

        if ($excludeReservationId) {
            $query->whereNot('reservation_id', $excludeReservationId);
        }

        if ($query->exists()) {
            Log::channel('reservation')->warning('Room availability conflict detected', array_merge([
                'room_id' => $roomId,
                'arrival_date' => $arrivalDate->toDateString(),
                'departure_date' => $departureDate->toDateString(),
                'conflicting_reservations' => $query->count(),
            ], LogContext::toArray()));

            throw new \InvalidArgumentException(
                'Este quarto já possui uma reserva ativa para o período solicitado.'
            );
        }
    }

    /**
     * Validate rates belong to the hotel
     *
     * @param array $rateIds
     * @param int $hotelId
     * @return array Associative array of rate IDs to rate objects
     * @throws \InvalidArgumentException
     */
    public function validateRates(array $rateIds, int $hotelId): array
    {
        Log::channel('reservation')->debug('Validating rates', array_merge([
            'hotel_id' => $hotelId,
            'rate_count' => count($rateIds),
            'rate_ids' => $rateIds,
        ], LogContext::toArray()));

        if (empty($rateIds)) {
            Log::channel('reservation')->warning('No rates provided for validation', array_merge([
                'hotel_id' => $hotelId,
            ], LogContext::toArray()));

            throw new \InvalidArgumentException('Pelo menos uma tarifa deve ser informada.');
        }

        $rates = Rate::where('hotel_id', $hotelId)
            ->whereIn('id', $rateIds)
            ->get();

        if ($rates->count() !== count($rateIds)) {
            Log::channel('reservation')->warning('Rate validation failed - missing or invalid rates', array_merge([
                'hotel_id' => $hotelId,
                'requested_rate_count' => count($rateIds),
                'found_rate_count' => $rates->count(),
                'missing_rate_ids' => array_diff($rateIds, $rates->pluck('id')->toArray()),
            ], LogContext::toArray()));

            throw new \InvalidArgumentException(
                'Uma ou mais tarifas não existem ou não pertencem ao hotel.'
            );
        }

        Log::channel('reservation')->debug('Rates validated successfully', array_merge([
            'hotel_id' => $hotelId,
            'valid_rate_count' => $rates->count(),
        ], LogContext::toArray()));

        return $rates->keyBy('id')->toArray();
    }

    /**
     * Calculate total reservation price
     *
     * @param array $roomReservationData
     * @return float
     */
    public function calculateTotalPrice(array $roomReservationData): float
    {
        Log::channel('reservation')->debug('Calculating total price', array_merge([
            'room_count' => count($roomReservationData),
        ], LogContext::toArray()));
        $total = 0;

        foreach ($roomReservationData as $roomData) {
            $arrivalDate = Carbon::parse($roomData['arrival_date']);
            $departureDate = Carbon::parse($roomData['departure_date']);

            $nights = $arrivalDate->diffInDays($departureDate);
            $rateIds = $roomData['rates'] ?? [];

            // This is simplified; actual calculation done in service
            $total += $nights * count($rateIds);
        }

        return $total;
    }
}
