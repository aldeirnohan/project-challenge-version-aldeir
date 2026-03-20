<?php

namespace App\Services;

use App\Enums\ReservationStatusEnum;
use App\Events\ReservationCreated;
use App\Events\ReservationStatusChanged;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Models\ReservationPrice;
use App\Models\Room;
use App\Models\RoomGuest;
use App\Models\RoomReservation;
use App\Repositories\ReservationRepository;
use App\Support\LogContext;
use App\Validators\ReservationValidator;
use Carbon\Carbon;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;

class ReservationService
{
    public function __construct(
        private ReservationRepository $repository,
        private ReservationValidator $validator,
        private DatabaseManager $db,
    ) {}

    /**
     * Create a complete reservation with room reservations and prices in a single transaction
     */
    public function createWithDetails(array $data): Reservation
    {
        try {
            // Log de início
            Log::channel('reservation')->debug('Starting reservation creation', array_merge([
                'hotel_id' => $data['hotel_id'] ?? null,
                'customer_name' => ($data['customer']['first_name'] ?? '') . ' ' . ($data['customer']['last_name'] ?? ''),
                'room_count' => count($data['room_reservations'] ?? []),
            ], LogContext::toArray()));

            return $this->db->transaction(function () use ($data) {
                // 1. Validate hotel exists and user has access
                $hotel = Hotel::findOrFail($data['hotel_id']);
                Log::channel('reservation')->debug('Hotel found', array_merge([
                    'hotel_id' => $hotel->id,
                    'hotel_name' => $hotel->name,
                ], LogContext::toArray()));
                LogContext::setHotelId($hotel->id);

                // 2. Find or create customer by name
                $customer = Customer::firstOrCreate(
                    [
                        'first_name' => $data['customer']['first_name'],
                        'last_name' => $data['customer']['last_name'],
                    ]
                );
                Log::channel('reservation')->debug('Customer ensured', array_merge([
                    'customer_id' => $customer->id,
                    'created' => $customer->wasRecentlyCreated,
                ], LogContext::toArray()));

                // 3. Create main reservation
                $reservationData = [
                    'hotel_id' => $hotel->id,
                    'customer_id' => $customer->id,
                    'currency' => $data['currency'] ?? 'BRL',
                    'status' => ReservationStatusEnum::PENDING->value,
                ];

                $reservation = Reservation::create($reservationData);
                LogContext::setReservationId($reservation->id);
                Log::channel('reservation')->info('Reservation created', array_merge([
                    'reservation_id' => $reservation->id,
                    'status' => $reservation->status,
                ], LogContext::toArray()));

                // 4. Create room reservations with nested data
                $totalPrice = 0;

                foreach ($data['room_reservations'] as $index => $roomData) {
                    Log::channel('reservation')->debug('Processing room reservation', array_merge([
                        'room_index' => $index,
                        'room_id' => $roomData['room_id'],
                    ], LogContext::toArray()));

                    // Validate room exists and belongs to hotel
                    $room = Room::where('id', $roomData['room_id'])
                        ->where('hotel_id', $hotel->id)
                        ->firstOrFail();

                    // Parse dates
                    $arrivalDate = Carbon::parse($roomData['arrival_date']);
                    $departureDate = Carbon::parse($roomData['departure_date']);

                    // Validate dates
                    if ($arrivalDate->gte($departureDate)) {
                        throw new \InvalidArgumentException(
                            "Data de saída deve ser posterior à data de entrada para quarto {$room->name}"
                        );
                    }

                    Log::channel('reservation')->debug('Room dates validated', array_merge([
                        'room_id' => $room->id,
                        'arrival_date' => $arrivalDate->toDateString(),
                        'departure_date' => $departureDate->toDateString(),
                        'nights' => $arrivalDate->diffInDays($departureDate),
                    ], LogContext::toArray()));

                    // Check availability
                    try {
                        $this->validator->validateRoomAvailability(
                            $room->id,
                            $arrivalDate,
                            $departureDate
                        );
                        Log::channel('reservation')->debug('Room availability validated', array_merge([
                            'room_id' => $room->id,
                        ], LogContext::toArray()));
                    } catch (\InvalidArgumentException $e) {
                        Log::channel('reservation')->warning('Room availability conflict detected', array_merge([
                            'room_id' => $room->id,
                            'arrival_date' => $arrivalDate->toDateString(),
                            'departure_date' => $departureDate->toDateString(),
                            'reason' => $e->getMessage(),
                        ], LogContext::toArray()));
                        throw $e;
                    }

                    // Create room reservation
                    $roomReservation = RoomReservation::create([
                        'reservation_id' => $reservation->id,
                        'room_id' => $room->id,
                        'arrival_date' => $arrivalDate,
                        'departure_date' => $departureDate,
                        'meal_plan' => $roomData['meal_plan'] ?? 'none',
                        'totalprice' => 0, // Will be calculated
                    ]);
                    Log::channel('reservation')->debug('Room reservation created', array_merge([
                        'room_reservation_id' => $roomReservation->id,
                        'room_id' => $room->id,
                    ], LogContext::toArray()));

                    // 5. Create room guests
                    if (!empty($roomData['room_guests'])) {
                        $guestCount = 0;
                        foreach ($roomData['room_guests'] as $guestData) {
                            RoomGuest::create([
                                'room_reservation_id' => $roomReservation->id,
                                'guest_type' => $guestData['guest_type'],
                                'guest_count' => $guestData['guest_count'],
                            ]);
                            $guestCount += $guestData['guest_count'];
                        }
                        Log::channel('reservation')->debug('Room guests created', array_merge([
                            'room_reservation_id' => $roomReservation->id,
                            'total_guests' => $guestCount,
                        ], LogContext::toArray()));
                    }

                    // 6. Create reservation prices and calculate total
                    $roomReservationTotal = 0;

                    if (!empty($roomData['rates'])) {
                        $rateIds = $roomData['rates'];

                        // Validate rates belong to hotel
                        try {
                            $validRates = $this->validator->validateRates($rateIds, $hotel->id);
                            Log::channel('reservation')->debug('Rates validated', array_merge([
                                'room_reservation_id' => $roomReservation->id,
                                'rate_count' => count($validRates),
                            ], LogContext::toArray()));
                        } catch (\InvalidArgumentException $e) {
                            Log::channel('reservation')->warning('Invalid rates detected', array_merge([
                                'room_reservation_id' => $roomReservation->id,
                                'requested_rates' => $rateIds,
                                'reason' => $e->getMessage(),
                            ], LogContext::toArray()));
                            throw $e;
                        }

                        // Get number of nights
                        $nights = $arrivalDate->diffInDays($departureDate);

                        // Calculate price for each day
                        $currentDate = $arrivalDate->clone();
                        $priceEntriesCount = 0;
                        while ($currentDate < $departureDate) {
                            foreach ($rateIds as $rateId) {
                                if (in_array($rateId, $validRates)) {
                                    $rate = $validRates[$rateId];
                                    $price = $rate->price ?? 0;

                                    ReservationPrice::create([
                                        'room_reservation_id' => $roomReservation->id,
                                        'rate_id' => $rateId,
                                        'date' => $currentDate,
                                        'price' => $price,
                                    ]);

                                    $roomReservationTotal += $price;
                                    $priceEntriesCount++;
                                }
                            }
                            $currentDate->addDay();
                        }
                        Log::channel('reservation')->debug('Reservation prices calculated', array_merge([
                            'room_reservation_id' => $roomReservation->id,
                            'price_entries' => $priceEntriesCount,
                            'total_price' => $roomReservationTotal,
                        ], LogContext::toArray()));
                    }

                    // Update room reservation total
                    $roomReservation->update(['totalprice' => $roomReservationTotal]);
                    $totalPrice += $roomReservationTotal;
                    Log::channel('reservation')->debug('Room reservation totaled', array_merge([
                        'room_reservation_id' => $roomReservation->id,
                        'total_price' => $roomReservationTotal,
                    ], LogContext::toArray()));
                }

                // 7. Update reservation with total currency
                $reservation->update(['currency_total' => $totalPrice]);

                Log::channel('reservation')->info('Reservation creation completed successfully', array_merge([
                    'reservation_id' => $reservation->id,
                    'total_price' => $totalPrice,
                    'room_count' => count($data['room_reservations'] ?? []),
                ], LogContext::toArray()));

                // Return with all relations loaded
                $reservationWithRelations = $this->repository->findActiveWithRelations($reservation->id);

                // Dispatch event after transaction (will trigger audit logging)
                ReservationCreated::dispatch($reservationWithRelations);

                return $reservationWithRelations;
            });
        } catch (\Throwable $e) {
            Log::channel('reservation')->error('Reservation creation failed', array_merge([
                'error' => $e->getMessage(),
                'exception_type' => get_class($e),
            ], LogContext::toArray()));

            throw new HttpResponseException(
                response()->json([
                    'status' => 'fail',
                    'message' => $e->getMessage(),
                ], 422)
            );
        }
    }

    /**
     * Update reservation status with validation
     */
    public function updateStatus(int $reservationId, string $newStatus): Reservation
    {
        try {
            Log::channel('reservation')->debug('Starting status update', array_merge([
                'reservation_id' => $reservationId,
                'new_status' => $newStatus,
            ], LogContext::toArray()));

            return $this->db->transaction(function () use ($reservationId, $newStatus) {
                $reservation = Reservation::findOrFail($reservationId);
                LogContext::setReservationId($reservationId);
                LogContext::setHotelId($reservation->hotel_id);

                // Validate status enum
                try {
                    $newStatusEnum = ReservationStatusEnum::from($newStatus);
                } catch (\ValueError $e) {
                    Log::channel('reservation')->warning('Invalid status value provided', array_merge([
                        'reservation_id' => $reservationId,
                        'attempted_status' => $newStatus,
                    ], LogContext::toArray()));
                    throw new \InvalidArgumentException(
                        "Status inválido: {$newStatus}"
                    );
                }

                // Validate transition
                $currentStatus = $reservation->status instanceof ReservationStatusEnum
                    ? $reservation->status
                    : ReservationStatusEnum::from($reservation->status);
                if (!$currentStatus->canTransitionTo($newStatusEnum)) {
                    Log::channel('reservation')->warning('Invalid status transition', array_merge([
                        'reservation_id' => $reservationId,
                        'current_status' => $currentStatus->value,
                        'attempted_status' => $newStatusEnum->value,
                    ], LogContext::toArray()));
                    throw new \InvalidArgumentException(
                        "Transição inválida de {$currentStatus->label()} para {$newStatusEnum->label()}"
                    );
                }

                // Update status
                $reservation->update(['status' => $newStatus]);
                Log::channel('reservation')->info('Reservation status updated', array_merge([
                    'reservation_id' => $reservationId,
                    'previous_status' => $currentStatus->value,
                    'new_status' => $newStatusEnum->value,
                ], LogContext::toArray()));

                // Return with relations loaded
                $updatedReservation = $this->repository->findActiveWithRelations($reservationId);

                // Dispatch event after transaction (will trigger audit logging)
                ReservationStatusChanged::dispatch(
                    $updatedReservation,
                    $currentStatus->value,
                    $newStatusEnum->value
                );

                return $updatedReservation;
            });
        } catch (\Throwable $e) {
            Log::channel('reservation')->error('Status update failed', array_merge([
                'reservation_id' => $reservationId,
                'attempted_status' => $newStatus,
                'error' => $e->getMessage(),
            ], LogContext::toArray()));

            throw new HttpResponseException(
                response()->json([
                    'status' => 'fail',
                    'message' => $e->getMessage(),
                ], 422)
            );
        }
    }

    /**
     * Soft delete reservation and all related records
     */
    public function delete(int $reservationId): bool
    {
        try {
            return $this->db->transaction(function () use ($reservationId) {
                $reservation = Reservation::findOrFail($reservationId);

                // Soft delete all room reservations
                foreach ($reservation->roomReservations as $roomReservation) {
                    // Soft delete all reservation prices
                    $roomReservation->reservationPrices()->delete();

                    // Soft delete all room guests
                    $roomReservation->roomGuests()->delete();

                    // Soft delete room reservation
                    $roomReservation->delete();
                }

                // Soft delete the reservation itself
                $reservation->delete();

                return true;
            });
        } catch (\Throwable $e) {
            throw new HttpResponseException(
                response()->json([
                    'status' => 'fail',
                    'message' => $e->getMessage(),
                ], 422)
            );
        }
    }
}
