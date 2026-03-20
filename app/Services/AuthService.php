<?php

namespace App\Services;

use App\Exceptions\AuthorizationException;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Interfaces\Services\AuthServiceInterface;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService implements AuthServiceInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {}

    public function register(array $data): array
    {
        $requestedRole = $data['role'] ?? 'user';
        $hotelId = $data['hotel_id'] ?? null;

        $this->validateUserCanRegister($requestedRole);
        $this->validateHotelAccess($hotelId);

        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $requestedRole,
        ];

        if ($hotelId) {
            $userData['hotel_id'] = $hotelId;
        }

        return $this->createUserWithToken($userData);
    }

    public function login(array $credentials): array|false
    {
        $user = $this->maybeLogInUser($credentials);

        if (!$user) {
            return false;
        }

        $this->validateUserStatus($user);
        $this->validateHotelStatus($user);

        return $this->buildUserWithToken($user);
    }

    public function me(User $user): array
    {
        $userArray = $user->toApiArray();
        $userArray['permissions'] = $user->getPermissions();

        if ($user->hotel) {
            $userArray['hotel'] = [
                'id' => (int) $user->hotel->id,
                'name' => (string) $user->hotel->name,
                'is_active' => (bool) $user->hotel->is_active,
            ];
        } else {
            $userArray['hotel'] = null;
        }

        $response = ['user' => $userArray];

        return json_decode(json_encode($response), true);
    }

    public function logout(User $user): void
    {
        $user->tokens()->delete();
    }

    private function maybeLogInUser(array $userData): User|false
    {
        $user = $this->userRepository->findByEmail($userData['email']);

        $password = $user?->password ?? config('app.wrong_user_password');

        $validPaswd = Hash::check($userData['password'], $password);

        if (!$user || !$validPaswd) {
            return false;
        }

        return $user;
    }

    private function createUserWithToken(array $userData): array
    {
        $user = $this->userRepository->create([
            'name' => $userData['name'],
            'email' => $userData['email'],
            'password' => Hash::make($userData['password']),
            'role' => $userData['role'] ?? 'user',
            'hotel_id' => $userData['hotel_id'] ?? null,
            'is_active' => true,
        ]);

        $user = $user->fresh(['hotel']);

        return $this->buildUserWithToken($user);
    }

    private function buildUserWithToken(User $user): array
    {
        try {
            $token = $this->createUserToken($user);

            $userArray = $user->toApiArray();
            $userArray['permissions'] = $user->getPermissions();

            if ($user->hotel) {
                $userArray['hotel'] = [
                    'id' => (int) $user->hotel->id,
                    'name' => (string) $user->hotel->name,
                    'is_active' => (bool) $user->hotel->is_active,
                ];
            } else {
                $userArray['hotel'] = null;
            }

            $response = [
                'user' => $userArray,
                'token' => $token,
            ];

            return json_decode(json_encode($response), true);
        } catch (\Exception $e) {
            \Log::error('Error building user response: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'error' => $e,
            ]);
            throw $e;
        }
    }

    private function createUserToken(User $user): string
    {
        return $user->createToken($user->name . '-AuthToken')->plainTextToken;
    }

    private function validateUserCanRegister(string $requestedRole): void
    {
        $authenticatedUser = auth()->user();

        if ($requestedRole === 'user' && !$authenticatedUser) {
            return;
        }

        if (!$authenticatedUser && $requestedRole !== 'user') {
            $this->throwAuthorizationException(
                'Apenas usuários autenticados podem registrar hotel_manager ou admin'
            );
        }

        if ($authenticatedUser) {
            if ($requestedRole === 'admin' && !$authenticatedUser->isAdmin()) {
                $this->throwAuthorizationException(
                    'Apenas administradores podem criar novas contas de admin'
                );
            }

            if ($requestedRole === 'hotel_manager' &&
                !$authenticatedUser->isAdmin() &&
                !$authenticatedUser->isHotelManager()) {
                $this->throwAuthorizationException(
                    'Apenas administradores e gerenciadores de hotel podem criar gerenciadores de hotel'
                );
            }
        }
    }

    private function validateHotelAccess(?int $hotelId): void
    {
        if ($hotelId === null) {
            return;
        }

        $hotel = Hotel::find($hotelId);

        if (!$hotel) {
            $this->throwAuthorizationException('Hotel não encontrado');
        }

        if (!$hotel->is_active) {
            $this->throwAuthorizationException('Hotel inativo ou não disponível');
        }

        $authenticatedUser = auth()->user();

        if (!$authenticatedUser || !$authenticatedUser->isAdmin()) {
            $this->throwAuthorizationException(
                'Apenas administradores podem atribuir hotel_id durante o registro'
            );
        }
    }

    private function validateUserStatus(User $user): void
    {
        if (!$user->is_active) {
            $this->throwAuthorizationException(
                'Sua conta está inativa. Contate o administrador.'
            );
        }
    }

    private function validateHotelStatus(User $user): void
    {
        if (!$user->isHotelManager()) {
            return;
        }

        if ($user->hotel_id && !$user->hotel) {
            $this->throwAuthorizationException('Hotel não encontrado');
        }

        if ($user->hotel && !$user->hotel->is_active) {
            $this->throwAuthorizationException(
                'O hotel associado à sua conta está inativo. Contate o administrador.'
            );
        }
    }

    private function throwAuthorizationException(string $message): never
    {
        throw new AuthorizationException($message, 403);
    }
}
