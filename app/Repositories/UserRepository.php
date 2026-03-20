<?php

namespace App\Repositories;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    protected function model(): string
    {
        return User::class;
    }

    public function findByEmail(string $email): ?Model
    {
        return $this->getQuery()->with('hotel')->where('email', $email)->first();
    }

    public function allWithHotel(): Collection
    {
        return $this->getQuery()->with('hotel')->get();
    }
}
