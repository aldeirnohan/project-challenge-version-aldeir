<?php

namespace App\Interfaces\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface HotelRepositoryInterface extends BaseRepositoryInterface
{
    public function filterWithPagination(int $perPage, int $page, ?bool $status, ?string $search): LengthAwarePaginator;
}
