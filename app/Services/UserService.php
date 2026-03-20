<?php

namespace App\Services;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Interfaces\Services\UserServiceInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserService implements UserServiceInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {}

    public function listAll(): Collection
    {
        return $this->userRepository->allWithHotel();
    }

    public function profile(User $user): array
    {
        return [
            'user' => array_merge($user->toArray(), [
                'role' => $user->role,
                'hotel_id' => $user->hotel_id,
                'permissions' => $user->getPermissions(),
                'hotel' => $user->hotel,
            ]),
        ];
    }
}
