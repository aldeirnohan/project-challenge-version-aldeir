<?php

namespace App\Repositories;

use App\Interfaces\Repositories\RateRepositoryInterface;
use App\Models\Rate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RateRepository extends BaseRepository implements RateRepositoryInterface
{
    protected function model(): string
    {
        return Rate::class;
    }

    public function filterWithPagination(int $perPage, int $page, ?bool $status, ?int $hotelId, ?string $search): LengthAwarePaginator
    {
        $query = $this->getQuery();

        if ($status !== null) {
            $query->where('active', $status);
        }

        if ($hotelId) {
            $query->where('hotel_id', $hotelId);
        }

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function byHotel(int $hotelId, ?bool $status): Collection
    {
        $query = $this->getQuery()->where('hotel_id', $hotelId);

        if ($status !== null) {
            $query->where('active', $status);
        }

        return $query->get();
    }
}
