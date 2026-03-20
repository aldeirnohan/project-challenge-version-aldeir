<?php

namespace App\Repositories;

use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Models\Reservation;
use App\Support\LogContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class ReservationRepository extends BaseRepository implements ReservationRepositoryInterface
{
    /**
     * Get the model class name
     */
    protected function model(): string
    {
        return Reservation::class;
    }

    /**
     * Get all active reservations with pagination
     */
    public function activePaginate(int $perPage = 15, int $page = 1, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        Log::channel('reservation')->debug('Fetching active reservations', array_merge([
            'filters' => $filters,
            'per_page' => $perPage,
            'page' => $page,
        ], LogContext::toArray()));

        $query = $this->getQuery()->whereNull('deleted_at');

        if (!empty($filters['hotel_id'])) {
            $query->where('hotel_id', $filters['hotel_id']);
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('customer', function (Builder $q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $result = $query->with([
            'hotel',
            'customer',
            'roomReservations.room',
            'roomReservations.roomGuests',
            'roomReservations.reservationPrices.rate',
        ])->paginate($perPage, ['*'], 'page', $page);

        Log::channel('reservation')->debug('Active reservations fetched', array_merge([
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
        ], LogContext::toArray()));

        return $result;
    }

    /**
     * Get reservations by hotel
     */
    public function byHotel(int $hotelId): Builder
    {
        return $this->getQuery()
            ->where('hotel_id', $hotelId)
            ->whereNull('deleted_at')
            ->with([
                'hotel',
                'customer',
                'roomReservations.room',
                'roomReservations.roomGuests',
                'roomReservations.reservationPrices.rate',
            ]);
    }

    /**
     * Get active reservation with all relations
     */
    public function findActiveWithRelations(int $id): ?Reservation
    {
        Log::channel('reservation')->debug('Fetching active reservation with relations', array_merge([
            'reservation_id' => $id,
        ], LogContext::toArray()));

        $result = $this->getQuery()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->with([
                'hotel',
                'customer',
                'roomReservations.room',
                'roomReservations.roomGuests',
                'roomReservations.reservationPrices.rate',
            ])
            ->first();

        if (!$result) {
            Log::channel('reservation')->warning('Active reservation not found', array_merge([
                'reservation_id' => $id,
            ], LogContext::toArray()));
        } else {
            Log::channel('reservation')->debug('Active reservation found', array_merge([
                'reservation_id' => $id,
                'room_count' => $result->roomReservations->count(),
            ], LogContext::toArray()));
        }

        return $result;
    }

    /**
     * Check if reservation code exists
     */
    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        Log::channel('reservation')->debug('Checking reservation code existence', array_merge([
            'code' => $code,
            'exclude_id' => $excludeId,
        ], LogContext::toArray()));

        $query = $this->getQuery()->where('id', $code)->whereNull('deleted_at');

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
