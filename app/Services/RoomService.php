<?php

namespace App\Services;

use App\Interfaces\Repositories\RoomRepositoryInterface;
use App\Interfaces\Services\RoomServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RoomService extends BaseService implements RoomServiceInterface
{
    private RoomRepositoryInterface $roomRepository;

    public function __construct(RoomRepositoryInterface $repository)
    {
        parent::__construct($repository);
        $this->roomRepository = $repository;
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

        return $this->roomRepository->filterWithPagination($perPage, $page, $status, $hotelId, $search);
    }

    public function byHotel(int $hotelId, ?bool $status): Collection
    {
        return $this->roomRepository->byHotel($hotelId, $status);
    }
}
