<?php

namespace Tests\Unit\Services;

use App\Interfaces\Repositories\HotelRepositoryInterface;
use App\Models\Hotel;
use App\Services\HotelService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class HotelServiceTest extends TestCase
{
    private HotelRepositoryInterface $repository;
    private HotelService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = Mockery::mock(HotelRepositoryInterface::class);
        $this->service = new HotelService($this->repository);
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
            ->with(15, 1, true, 'Grand')
            ->andReturn($paginator);

        $result = $this->service->list(15, 1, ['status' => true, 'search' => 'Grand']);

        $this->assertSame($paginator, $result);
    }

    public function test_list_handles_null_filters(): void
    {
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $this->repository
            ->shouldReceive('filterWithPagination')
            ->once()
            ->with(10, 2, null, null)
            ->andReturn($paginator);

        $result = $this->service->list(10, 2);

        $this->assertSame($paginator, $result);
    }

    public function test_find_returns_model(): void
    {
        $hotel = new Hotel(['name' => 'Test Hotel']);

        $this->repository
            ->shouldReceive('find')
            ->once()
            ->with(1)
            ->andReturn($hotel);

        $result = $this->service->find(1);

        $this->assertSame($hotel, $result);
    }

    public function test_find_returns_null_when_not_found(): void
    {
        $this->repository
            ->shouldReceive('find')
            ->once()
            ->with(999)
            ->andReturn(null);

        $result = $this->service->find(999);

        $this->assertNull($result);
    }

    public function test_create_delegates_to_repository(): void
    {
        $data = ['name' => 'New Hotel', 'is_active' => true];
        $hotel = new Hotel($data);

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->with($data)
            ->andReturn($hotel);

        $result = $this->service->create($data);

        $this->assertSame($hotel, $result);
    }

    public function test_update_delegates_to_repository(): void
    {
        $data = ['name' => 'Updated Hotel'];
        $hotel = new Hotel($data);

        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with(1, $data)
            ->andReturn(true);

        $this->repository
            ->shouldReceive('findOrFail')
            ->once()
            ->with(1)
            ->andReturn($hotel);

        $result = $this->service->update(1, $data);

        $this->assertSame($hotel, $result);
    }

    public function test_soft_delete_sets_is_active_to_false(): void
    {
        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with(1, ['is_active' => false])
            ->andReturn(true);

        $result = $this->service->softDelete(1);

        $this->assertTrue($result);
    }
}
