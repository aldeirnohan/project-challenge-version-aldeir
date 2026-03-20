<?php

namespace App\Services;

use App\Interfaces\Repositories\BaseRepositoryInterface;
use App\Interfaces\Services\BaseServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

abstract class BaseService implements BaseServiceInterface
{
    public function __construct(
        protected BaseRepositoryInterface $repository,
    ) {}

    abstract protected function softDeleteField(): string;

    public function list(int $perPage, int $page, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $page, $filters);
    }

    public function find(int $id): ?Model
    {
        return $this->repository->find($id);
    }

    public function create(array $data): Model
    {
        return $this->repository->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $this->repository->update($id, $data);

        return $this->repository->findOrFail($id);
    }

    public function softDelete(int $id): bool
    {
        return $this->repository->update($id, [$this->softDeleteField() => false]);
    }
}
