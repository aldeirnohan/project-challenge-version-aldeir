<?php

namespace App\Services;

use App\Interfaces\Repositories\RateRepositoryInterface;
use App\Interfaces\Services\RateServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RateService extends BaseService implements RateServiceInterface
{
    private RateRepositoryInterface $rateRepository;

    public function __construct(RateRepositoryInterface $repository)
    {
        parent::__construct($repository);
        $this->rateRepository = $repository;
    }

    protected function softDeleteField(): string
    {
        return 'active';
    }

    public function list(int $perPage, int $page, array $filters = []): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $hotelId = $filters['hotel_id'] ?? null;
        $search = $filters['search'] ?? null;

        return $this->rateRepository->filterWithPagination($perPage, $page, $status, $hotelId, $search);
    }

    public function byHotel(int $hotelId, ?bool $status): Collection
    {
        return $this->rateRepository->byHotel($hotelId, $status);
    }
}
