<?php

namespace App\Repositories;

use App\Interfaces\Repositories\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;

abstract class BaseRepository implements BaseRepositoryInterface
{
    /**
     * Get the model class name
     */
    abstract protected function model(): string;

    /**
     * Get a new query instance
     */
    protected function getQuery(): Builder
    {
        $modelClass = $this->model();
        return $modelClass::query();
    }

    /**
     * Get all records with pagination
     */
    public function paginate(int $perPage = 15, int $page = 1, array $conditions = []): Paginator
    {
        $query = $this->applyConditions($this->getQuery(), $conditions);
        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get all records
     */
    public function all(array $conditions = []): array
    {
        return $this->applyConditions($this->getQuery(), $conditions)->get()->toArray();
    }

    /**
     * Find a single record by ID
     */
    public function find(int|string $id): ?Model
    {
        return $this->getQuery()->find($id);
    }

    /**
     * Find a record or fail
     */
    public function findOrFail(int|string $id): Model
    {
        return $this->getQuery()->findOrFail($id);
    }

    /**
     * Find by a specific field
     */
    public function findBy(string $field, string|int $value): ?Model
    {
        return $this->getQuery()->where($field, $value)->first();
    }

    /**
     * Create a new record
     */
    public function create(array $data): Model
    {
        $modelClass = $this->model();
        return $modelClass::create($data);
    }

    /**
     * Update a record
     */
    public function update(int|string $id, array $data): bool
    {
        $model = $this->find($id);
        if (!$model) {
            return false;
        }
        return $model->update($data);
    }

    /**
     * Delete a record (soft delete if available)
     */
    public function delete(int|string $id): bool
    {
        $model = $this->find($id);
        if (!$model) {
            return false;
        }

        // Check if model uses SoftDeletes trait
        if (method_exists($model, 'delete')) {
            return $model->delete();
        }

        return false;
    }

    /**
     * Check if a record exists
     */
    public function exists(int|string $id): bool
    {
        return $this->find($id) !== null;
    }

    /**
     * Apply conditions to query
     */
    protected function applyConditions(Builder $query, array $conditions): Builder
    {
        foreach ($conditions as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }
        return $query;
    }
}
