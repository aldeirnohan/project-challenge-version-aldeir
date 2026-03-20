<?php

namespace App\Interfaces\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface RateRepositoryInterface extends BaseRepositoryInterface
{
    public function filterWithPagination(int $perPage, int $page, ?bool $status, ?int $hotelId, ?string $search): LengthAwarePaginator;

    public function byHotel(int $hotelId, ?bool $status): Collection;
}
