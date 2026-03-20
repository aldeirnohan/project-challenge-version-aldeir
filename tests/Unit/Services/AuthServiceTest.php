<?php

namespace Tests\Unit\Services;

use App\Exceptions\AuthorizationException;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\Hotel;
use App\Models\User;
use App\Services\AuthService;
use Mockery;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    private $userRepository;
    private AuthService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->service = new AuthService($this->userRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_register_throws_when_unauthenticated_requests_admin_role(): void
    {
        $data = [
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ];

        $this->expectException(AuthorizationException::class);

        $this->service->register($data);
    }

    public function test_register_throws_when_unauthenticated_requests_hotel_manager_role(): void
    {
        $data = [
            'name' => 'Manager',
            'email' => 'manager@example.com',
            'password' => 'password123',
            'role' => 'hotel_manager',
        ];

        $this->expectException(AuthorizationException::class);

        $this->service->register($data);
    }

    public function test_login_returns_false_for_nonexistent_user(): void
    {
        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('nonexistent@example.com')
            ->andReturn(null);

        $result = $this->service->login([
            'email' => 'nonexistent@example.com',
            'password' => 'wrongpassword',
        ]);

        $this->assertFalse($result);
    }

    public function test_login_returns_false_for_wrong_password(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->password = bcrypt('correct-password');

        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('john@example.com')
            ->andReturn($user);

        $result = $this->service->login([
            'email' => 'john@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertFalse($result);
    }

    public function test_me_returns_user_data_with_permissions(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->hotel = null;

        $user->shouldReceive('toApiArray')
            ->once()
            ->andReturn([
                'id' => 1,
                'name' => 'John',
                'email' => 'john@example.com',
                'role' => 'user',
                'hotel_id' => null,
                'is_active' => true,
            ]);

        $user->shouldReceive('getPermissions')
            ->once()
            ->andReturn(['view_public_hotels']);

        $result = $this->service->me($user);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('permissions', $result['user']);
        $this->assertNull($result['user']['hotel']);
    }

    public function test_me_returns_hotel_data_when_user_has_hotel(): void
    {
        $hotel = new Hotel(['id' => 1, 'name' => 'Grand Hotel', 'is_active' => true]);
        $hotel->id = 1;

        $user = Mockery::mock(User::class)->makePartial();
        $user->hotel = $hotel;

        $user->shouldReceive('toApiArray')
            ->once()
            ->andReturn([
                'id' => 1,
                'name' => 'Manager',
                'email' => 'manager@example.com',
                'role' => 'hotel_manager',
                'hotel_id' => 1,
                'is_active' => true,
            ]);

        $user->shouldReceive('getPermissions')
            ->once()
            ->andReturn(['view_own_hotel']);

        $result = $this->service->me($user);

        $this->assertNotNull($result['user']['hotel']);
        $this->assertEquals(1, $result['user']['hotel']['id']);
    }

    public function test_logout_deletes_user_tokens(): void
    {
        $tokensQuery = Mockery::mock();
        $tokensQuery->shouldReceive('delete')->once();

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('tokens')->once()->andReturn($tokensQuery);

        $this->service->logout($user);

        $this->assertTrue(true);
    }
}
