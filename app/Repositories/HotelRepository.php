<?php

namespace App\Repositories;

use App\Interfaces\Repositories\HotelRepositoryInterface;
use App\Models\Hotel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class HotelRepository extends BaseRepository implements HotelRepositoryInterface
{
    protected function model(): string
    {
        return Hotel::class;
    }

    public function filterWithPagination(int $perPage, int $page, ?bool $status, ?string $search): LengthAwarePaginator
    {
        $query = $this->getQuery();

        if ($status !== null) {
            $query->where('is_active', $status);
        }

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
