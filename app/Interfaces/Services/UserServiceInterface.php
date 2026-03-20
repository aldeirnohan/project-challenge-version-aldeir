<?php

namespace App\Interfaces\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserServiceInterface
{
    public function listAll(): Collection;

    public function profile(User $user): array;
}
