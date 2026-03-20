<?php

namespace App\Interfaces\Repositories;

use App\Models\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

interface ReservationRepositoryInterface extends BaseRepositoryInterface
{
    public function activePaginate(int $perPage = 15, int $page = 1, array $filters = []): LengthAwarePaginator;

    public function byHotel(int $hotelId): Builder;

    public function findActiveWithRelations(int $id): ?Reservation;

    public function codeExists(string $code, ?int $excludeId = null): bool;
}
