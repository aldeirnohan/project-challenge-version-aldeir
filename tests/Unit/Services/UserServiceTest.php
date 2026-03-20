<?php

namespace Tests\Unit\Services;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\Hotel;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    private UserRepositoryInterface $userRepository;
    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->service = new UserService($this->userRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_list_all_delegates_to_repository(): void
    {
        $users = new Collection([
            new User(['name' => 'User 1']),
            new User(['name' => 'User 2']),
        ]);

        $this->userRepository
            ->shouldReceive('allWithHotel')
            ->once()
            ->andReturn($users);

        $result = $this->service->listAll();

        $this->assertSame($users, $result);
        $this->assertCount(2, $result);
    }

    public function test_profile_returns_user_data_with_permissions(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->role = 'user';
        $user->hotel_id = null;
        $user->hotel = null;

        $user->shouldReceive('toArray')
            ->once()
            ->andReturn([
                'id' => 1,
                'name' => 'John Doe',
                'email' => 'john@example.com',
            ]);

        $user->shouldReceive('getPermissions')
            ->once()
            ->andReturn(['view_public_hotels', 'view_own_reservations', 'create_reservations']);

        $result = $this->service->profile($user);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('permissions', $result['user']);
        $this->assertEquals('user', $result['user']['role']);
        $this->assertNull($result['user']['hotel_id']);
    }

    public function test_profile_includes_hotel_for_hotel_manager(): void
    {
        $hotel = new Hotel(['name' => 'Grand Hotel']);
        $hotel->id = 1;

        $user = Mockery::mock(User::class)->makePartial();
        $user->role = 'hotel_manager';
        $user->hotel_id = 1;
        $user->hotel = $hotel;

        $user->shouldReceive('toArray')
            ->once()
            ->andReturn([
                'id' => 2,
                'name' => 'Manager',
                'email' => 'manager@example.com',
            ]);

        $user->shouldReceive('getPermissions')
            ->once()
            ->andReturn(['view_own_hotel', 'manage_own_hotel']);

        $result = $this->service->profile($user);

        $this->assertArrayHasKey('hotel', $result['user']);
        $this->assertNotNull($result['user']['hotel']);
        $this->assertEquals(1, $result['user']['hotel_id']);
    }
}
