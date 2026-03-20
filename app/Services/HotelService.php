<?php

namespace App\Services;

use App\Interfaces\Repositories\HotelRepositoryInterface;
use App\Interfaces\Services\HotelServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class HotelService extends BaseService implements HotelServiceInterface
{
    private HotelRepositoryInterface $hotelRepository;

    public function __construct(HotelRepositoryInterface $repository)
    {
        parent::__construct($repository);
        $this->hotelRepository = $repository;
    }

    protected function softDeleteField(): string
    {
        return 'is_active';
    }

    public function list(int $perPage, int $page, array $filters = []): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $search = $filters['search'] ?? null;

        return $this->hotelRepository->filterWithPagination($perPage, $page, $status, $search);
    }
}
