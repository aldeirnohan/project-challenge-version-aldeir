<?php

namespace App\Interfaces\Services;

use App\Models\User;

interface AuthServiceInterface
{
    public function register(array $data): array;

    public function login(array $credentials): array|false;

    public function me(User $user): array;

    public function logout(User $user): void;
}
