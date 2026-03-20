<?php

namespace App\Interfaces\Repositories;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;

interface BaseRepositoryInterface
{
    public function paginate(int $perPage = 15, int $page = 1, array $conditions = []): Paginator;

    public function all(array $conditions = []): array;

    public function find(int|string $id): ?Model;

    public function findOrFail(int|string $id): Model;

    public function findBy(string $field, string|int $value): ?Model;

    public function create(array $data): Model;

    public function update(int|string $id, array $data): bool;

    public function delete(int|string $id): bool;

    public function exists(int|string $id): bool;
}
