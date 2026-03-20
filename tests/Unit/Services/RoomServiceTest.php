<?php

namespace Tests\Unit\Services;

use App\Interfaces\Repositories\RoomRepositoryInterface;
use App\Models\Room;
use App\Services\RoomService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class RoomServiceTest extends TestCase
{
    private RoomRepositoryInterface $repository;
    private RoomService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = Mockery::mock(RoomRepositoryInterface::class);
        $this->service = new RoomService($this->repository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_list_delegates_to_repository_filter_with_pagination(): void
    {
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $this->repository
            ->shouldReceive('filterWithPagination')
            ->once()
            ->with(15, 1, true, 1, 'Suite')
            ->andReturn($paginator);

        $result = $this->service->list(15, 1, ['status' => true, 'hotel_id' => 1, 'search' => 'Suite']);

        $this->assertSame($paginator, $result);
    }

    public function test_find_returns_model(): void
    {
        $room = new Room(['name' => 'Test Room']);

        $this->repository
            ->shouldReceive('find')
            ->once()
            ->with(1)
            ->andReturn($room);

        $result = $this->service->find(1);

        $this->assertSame($room, $result);
    }

    public function test_create_delegates_to_repository(): void
    {
        $data = ['hotel_id' => 1, 'name' => 'New Room', 'inventory_count' => 5, 'active' => true];
        $room = new Room($data);

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->with($data)
            ->andReturn($room);

        $result = $this->service->create($data);

        $this->assertSame($room, $result);
    }

    public function test_update_delegates_to_repository(): void
    {
        $data = ['name' => 'Updated Room'];
        $room = new Room($data);

        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with(1, $data)
            ->andReturn(true);

        $this->repository
            ->shouldReceive('findOrFail')
            ->once()
            ->with(1)
            ->andReturn($room);

        $result = $this->service->update(1, $data);

        $this->assertSame($room, $result);
    }

    public function test_soft_delete_sets_active_to_false(): void
    {
        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with(1, ['active' => false])
            ->andReturn(true);

        $result = $this->service->softDelete(1);

        $this->assertTrue($result);
    }

    public function test_by_hotel_delegates_to_repository(): void
    {
        $rooms = new Collection([new Room(['name' => 'Room 1']), new Room(['name' => 'Room 2'])]);

        $this->repository
            ->shouldReceive('byHotel')
            ->once()
            ->with(1, true)
            ->andReturn($rooms);

        $result = $this->service->byHotel(1, true);

        $this->assertSame($rooms, $result);
    }

    public function test_by_hotel_with_null_status(): void
    {
        $rooms = new Collection();

        $this->repository
            ->shouldReceive('byHotel')
            ->once()
            ->with(1, null)
            ->andReturn($rooms);

        $result = $this->service->byHotel(1, null);

        $this->assertSame($rooms, $result);
    }
}
